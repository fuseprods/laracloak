"""Issue-to-delivery helper. Python 3.11+, Git and an authenticated GitHub CLI.

No shell interpolation, third-party Python packages, stored tokens or database access.
Remote writes and Git changes are previewed unless --apply is explicitly supplied.
Local validation executes only the argument arrays explicitly supplied by the caller.
"""
import argparse
from datetime import datetime, timedelta, timezone
import json
import os
from pathlib import Path
import re
import subprocess
import sys
import time

ROOT = Path(__file__).resolve().parents[1]
CONFIG = ROOT / ".github/laracloak-workflow.json"
MARKER = re.compile(r"<!-- laracloak-workflow\s*\n(.*?)\n-->", re.S)
BOT_SECTION = "<!-- laracloak-dependabot-review -->"
COOLDOWN = timedelta(days=7)


class WorkflowError(RuntimeError):
    pass


def run(argv, cwd=ROOT, stdin=None):
    result = subprocess.run(argv, cwd=cwd, input=stdin, text=True, encoding="utf-8",
                            capture_output=True)
    if result.returncode:
        # Do not echo raw command output: API and Git errors may contain private data.
        diagnostic = (result.stderr or "").lower()
        if "rejected by user" in diagnostic or "user rejected" in diagnostic:
            reason = "User rejected the operation; stop and do not retry through another route."
        elif re.search(r"\b(?:http(?:/[0-9.]+)?|status(?: code)?)\s*[:=]?\s*(?:401|403)\b|resource not accessible|authentication failed", diagnostic):
            reason = "Authorization failed; inspect account permissions without printing credentials."
        elif re.search(r"socket|dial tcp|resolve host|resolution|network|connection refused|timed out", diagnostic):
            reason = "Network or sandbox access failed; this does not prove invalid credentials."
        else:
            reason = "Inspect the operation locally; raw output was withheld to protect private data."
        raise WorkflowError(f"{Path(str(argv[0])).name} failed ({result.returncode}). {reason}")
    return result.stdout.strip()


def git(*args):
    return run(["git", *args])


class GitHub:
    def __init__(self, config, apply=False):
        self.config = config
        self.apply = apply
        self.cli = os.environ.get("LARACLOAK_GH", "gh")

    def gh(self, *args, data=None, raw=False):
        output = run([self.cli, *args], stdin=json.dumps(data) if data is not None else None)
        return output if raw else (json.loads(output) if output else None)

    def api(self, path, data=None, method="GET"):
        args = ["api", path, "--method", method]
        if data is not None:
            args += ["--input", "-"]
        return self.gh(*args, data=data)

    def pages(self, path):
        pages = self.gh("api", path, "--paginate", "--slurp")
        # REST issue/PR endpoints return arrays; Actions jobs wraps its array.
        return [item for page in pages for item in (page["jobs"] if isinstance(page, dict) and "jobs" in page else page)]

    def graphql(self, query, variables):
        result = self.api("graphql", {"query": query, "variables": variables}, "POST")
        if result.get("errors"):
            raise WorkflowError("GitHub GraphQL rejected the request; inspect authorization or schema.")
        return result["data"]

    def write(self, description, callback):
        print(("APPLY: " if self.apply else "PREVIEW: ") + description)
        return callback() if self.apply else None

    def issue(self, number):
        issue = self.api(f"repos/{self.config['repository']}/issues/{number}")
        if "pull_request" in issue:
            raise WorkflowError("The primary work item must be an issue, not a pull request.")
        return issue

    def project(self):
        p = self.config["project"]
        return self.gh("project", "view", str(p["number"]), "--owner", p["owner"], "--format", "json")

    def fields(self):
        p = self.config["project"]
        return self.gh("project", "field-list", str(p["number"]), "--owner", p["owner"],
                       "--limit", "100", "--format", "json")["fields"]

    def item(self, issue):
        # Cursor pagination avoids gh project's default 30/100 item truncation.
        query = """query($id:ID!,$cursor:String) { node(id:$id) { ... on ProjectV2 {
          items(first:100,after:$cursor) { nodes { id content { ... on Issue { url } }
            fieldValues(first:30) { nodes { ... on ProjectV2ItemFieldSingleSelectValue {
              name field { ... on ProjectV2SingleSelectField { name } } } } } }
            pageInfo { hasNextPage endCursor } } } } }"""
        project_id = self.project()["id"]
        cursor = None
        while True:
            page = self.graphql(query, {"id": project_id, "cursor": cursor})["node"]["items"]
            for item in page["nodes"]:
                if (item.get("content") or {}).get("url") == issue["html_url"]:
                    return item
            if not page["pageInfo"]["hasNextPage"]:
                return None
            cursor = page["pageInfo"]["endCursor"]

    def set_field(self, item_id, field_name, value):
        field = next((f for f in self.fields() if f["name"] == field_name), None)
        option = next((o for o in (field or {}).get("options", []) if o["name"] == value), None)
        if not option:
            raise WorkflowError(f"Project option missing: {field_name} / {value}.")
        return self.write(f"Project {field_name} -> {value}", lambda: self.gh(
            "project", "item-edit", "--id", item_id, "--project-id", self.project()["id"],
            "--field-id", field["id"], "--single-select-option-id", option["id"]))

    def require_item(self, issue):
        item = self.item(issue)
        if not item:
            raise WorkflowError("Register the issue in the configured Project before changing files.")
        values = {v["field"]["name"]: v["name"] for v in item["fieldValues"]["nodes"] if "name" in v}
        for field, options in (("Status", self.config["statuses"]), ("Priority", self.config["priorities"]),
                               ("Area", self.config["areas"])):
            if values.get(field) not in options:
                raise WorkflowError(f"Project {field} must be classified before work starts.")
        return item


def ensure_remote(config):
    remote = git("remote", "get-url", "origin")
    repo = re.escape(config["repository"])
    if not re.fullmatch(rf"(?:https://github\.com/|git@github\.com:){repo}(?:\.git)?", remote):
        raise WorkflowError("origin does not match the configured GitHub repository.")


def clean():
    if git("status", "--porcelain"):
        raise WorkflowError("Preserve pending work: use a clean checkout or a separate worktree.")


def metadata(body):
    blocks = MARKER.findall(body or "")
    if len(blocks) != 1:
        raise WorkflowError("PR must contain exactly one laracloak-workflow JSON metadata block.")
    try:
        value = json.loads(blocks[0])
        if not isinstance(value, dict):
            raise WorkflowError("Workflow metadata must be a JSON object.")
        return value
    except json.JSONDecodeError as error:
        raise WorkflowError("Invalid workflow JSON metadata.") from error


def primary_issue(body):
    number = metadata(body).get("issue")
    if type(number) is not int or number < 1:
        raise WorkflowError("Primary issue must be a positive issue number.")
    return number


def task_branch(config, branch, number, login):
    types = "|".join(map(re.escape, config["branch_types"]))
    return bool(re.fullmatch(rf"(?:{types})/{number}-[a-z0-9]+(?:-[a-z0-9]+)*", branch)
                or (branch.startswith("dependabot/") and login == "dependabot[bot]"))


def is_dependabot(pr, config):
    head = pr["head"]
    return (pr["user"]["login"] == "dependabot[bot]" and head["ref"].startswith("dependabot/")
            and (head.get("repo") or {}).get("full_name") == config["repository"]
            and pr["base"]["ref"] == config["base_branch"])


def release_set(path, content):
    """Include transitive packages, including nested copies of npm packages."""
    if path == "composer.lock":
        lock = json.loads(content)
        return {p["name"] + "@" + p["version"] for p in lock["packages"] + lock.get("packages-dev", [])}
    if path == "package-lock.json":
        return {(p.get("name") or key.split("node_modules/")[-1]) + "@" + p["version"]
                for key, p in json.loads(content)["packages"].items() if key and not p.get("link")}
    return set(re.findall(r"(?m)^\s*(?:-\s*)?uses:\s*['\"]?([\w./-]+@[0-9a-f]{40})\b", content))


def changed_releases(config, sha):
    base = git("merge-base", "origin/" + config["base_branch"], sha)
    paths = git("diff", "--no-renames", "--diff-filter=AM", "--name-only", base, sha, "--",
                "composer.lock", "package-lock.json", ".github/workflows").splitlines()
    releases = {}
    for path in paths:
        before = git("ls-tree", "--name-only", base, "--", path)
        old = release_set(path, git("show", base + ":" + path)) if before else set()
        content = git("show", sha + ":" + path)
        published = composer_publications(content) if path == "composer.lock" else {}
        for name in release_set(path, content) - old:
            releases[name] = published.get(name)
    return releases


def composer_publications(content):
    lock = json.loads(content)
    return {p["name"] + "@" + p["version"]: p["published-time"]
            for p in lock["packages"] + lock.get("packages-dev", []) if "published-time" in p}


def check_releases(releases, review, sha, when):
    if not releases or not isinstance(review, dict) or set(review) != set(releases):
        raise WorkflowError("Supply the release review for exactly the changed packages and actions.")
    for name, locked in sorted(releases.items()):
        entry = review[name]
        try:
            published = datetime.fromisoformat(entry["published_at"])
            if locked and published < datetime.fromisoformat(locked):
                raise WorkflowError(f"{name} predates Composer published-time. Verify the registry publication.")
            if (not published.tzinfo or published > when or not isinstance(entry["source"], str)
                    or not re.fullmatch(r"https://[^/\s]+/\S+", entry["source"])):
                raise ValueError()
        except (KeyError, TypeError, ValueError) as error:
            raise WorkflowError(f"{name} requires a verified release timestamp and source URL.") from error
        deadline = published + COOLDOWN
        if when >= deadline:
            continue
        # Like local test evidence, the human approval record must be verified by the coordinator.
        exception = entry.get("exception")
        if (not isinstance(exception, dict) or exception.get("approved_sha") != sha
                or not all(isinstance(exception.get(key), str) and exception[key].strip()
                           for key in ("advisory", "affected", "urgency", "approval"))):
            raise WorkflowError(f"{name} is cooling down until {deadline.isoformat()}. Wait or request "
                                "explicit user confirmation for an urgent security fix before validation.")


def review_releases(config, sha, path):
    releases = changed_releases(config, sha)
    if not releases and not path:
        return None
    if not path:
        print(release_template(releases))
        raise WorkflowError("Complete the release review and provide --releases-file before proceeding.")
    review = json.loads(Path(path).read_text(encoding="utf-8"))
    check_releases(releases, review, sha, datetime.now(timezone.utc))
    return review


def release_template(releases):
    return json.dumps({key: {"published_at": date or "", "source": ""}
                       for key, date in sorted(releases.items())}, indent=2)


def check_traceability(config, pr, issue, files):
    """Pure validator: never executes PR text, commands, payloads or source code."""
    data = metadata(pr.get("body"))
    number = data.get("issue")
    if type(number) is not int or number < 1 or issue.get("number") != number or "pull_request" in issue:
        raise WorkflowError("Primary issue is missing or invalid.")
    if issue.get("repository_url") != f"https://api.github.com/repos/{config['repository']}":
        raise WorkflowError("Primary issue must belong to this repository.")
    if issue.get("state") != "open":
        raise WorkflowError("Primary issue must be open before merge.")
    if not re.search(rf"(?im)^Closes #{number}\s*$", pr.get("body", "")):
        raise WorkflowError("Add a standalone 'Closes #<primary issue>' line.")
    head = pr["head"]
    if pr["base"]["ref"] != config["base_branch"]:
        raise WorkflowError("PR must target the configured base branch.")
    if not task_branch(config, head["ref"], number, pr["user"]["login"]):
        raise WorkflowError("Branch must be <type>/<issue>-<slug>, or an authentic Dependabot branch.")
    if head["ref"].startswith("dependabot/") and not is_dependabot(pr, config):
        raise WorkflowError("Dependabot PR must originate in the configured repository.")
    evidence = data.get("validation", {})
    if not isinstance(evidence, dict):
        raise WorkflowError("Validation evidence must be an object.")
    if evidence.get("sha") != head["sha"] or not re.fullmatch(r"[0-9a-f]{40}", head["sha"]):
        raise WorkflowError("Local validation evidence is stale: it must match the PR head SHA.")
    try:
        when = datetime.fromisoformat(evidence["at"])
        if when.tzinfo is None or when > datetime.now(timezone.utc):
            raise ValueError()
    except (KeyError, ValueError, TypeError) as error:
        raise WorkflowError("Validation requires a real timestamp with timezone.") from error
    if is_dependabot(pr, config) or "releases" in evidence or any(
            f in ("package-lock.json", "composer.lock") or f.startswith(".github/workflows/") for f in files):
        releases = changed_releases(config, head["sha"])
        if releases or is_dependabot(pr, config) or "releases" in evidence:
            check_releases(releases, evidence.get("releases"), head["sha"], when)
    commands = evidence.get("commands")
    if not isinstance(commands, list) or not commands:
        raise WorkflowError("Record the relevant local validation commands.")
    for command in commands:
        if (not isinstance(command, dict) or type(command.get("exit_code")) is not int or command["exit_code"] != 0
                or not isinstance(command.get("argv"), list) or not command["argv"]
                or not all(isinstance(arg, str) and arg for arg in command["argv"])):
            raise WorkflowError("All declared local commands must have succeeded.")
    if not isinstance(evidence.get("tools"), dict) or not evidence["tools"]:
        raise WorkflowError("Record relevant local tool versions.")
    docs = data.get("documentation", {})
    if not isinstance(docs, dict):
        raise WorkflowError("Documentation declaration must be an object.")
    if len(str(docs.get("note", "")).strip()) < 20:
        raise WorkflowError("Explain the documentation impact (at least 20 characters).")
    changed = set(files)
    guide_changes = {f for f in changed if f.startswith("docs/") and f.endswith(".md")}
    if docs.get("impact") == "updated":
        if not guide_changes:
            raise WorkflowError("Documentation is declared updated but no guide changed.")
    elif docs.get("impact") == "none":
        if guide_changes:
            raise WorkflowError("Guide changes require documentation impact 'updated'.")
    else:
        raise WorkflowError("Documentation impact must be 'updated' or justified 'none'.")
    # Existing translated counterparts must travel together. New guide pairs are reviewed too.
    for path in guide_changes:
        other = "docs/" + path[8:] if path.startswith("docs/es/") else "docs/es/" + path[5:]
        if (ROOT / other).is_file() and other not in changed:
            raise WorkflowError(f"Update the translated guide too: {other}.")
    return data


def evidence_path(sha):
    return Path(git("rev-parse", "--path-format=absolute", "--git-path", "laracloak")) / f"{sha}.json"


def register(args, hub, config, *, description=None):
    if not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+)*", args.key):
        raise WorkflowError("Use a stable lowercase task key (letters, digits and hyphens).")
    marker = f"<!-- laracloak-work: {args.key} -->"
    matches = [i for i in hub.pages(f"repos/{config['repository']}/issues?state=all&per_page=100")
               if "pull_request" not in i and marker in (i.get("body") or "")]
    if len(matches) > 1:
        raise WorkflowError("Duplicate task keys exist; reconcile them before proceeding.")
    if matches:
        issue = matches[0]
        if issue["state"] != "open":
            raise WorkflowError("This task key is already closed; use a new key for new scope.")
        print(f"Reuse {issue['html_url']}")
    else:
        body = description or Path(args.body_file).read_text(encoding="utf-8").strip()
        if not body:
            raise WorkflowError("Issue scope and acceptance criteria cannot be empty.")
        issue = hub.write(f"Create issue: {args.title}", lambda: hub.api(
            f"repos/{config['repository']}/issues", {"title": args.title,
            "body": body + f"\n\nWork type: {args.kind}\n\n" + marker}, "POST"))
        if not issue:
            print("PREVIEW: add to Project with Backlog, priority and area")
            return
    item = hub.item(issue)
    if not item:
        p = config["project"]
        added = hub.write("Add issue to Project", lambda: hub.gh(
            "project", "item-add", str(p["number"]), "--owner", p["owner"],
            "--url", issue["html_url"], "--format", "json"))
        item = {"id": added["id"]} if added else None
    if item:
        values = {v["field"]["name"]: v["name"] for v in item.get("fieldValues", {}).get("nodes", []) if "name" in v}
        for field, value in (("Status", "Backlog"), ("Priority", args.priority), ("Area", args.area)):
            if field not in values:  # Retry must not reset ongoing work to Backlog.
                hub.set_field(item["id"], field, value)
    print(issue["html_url"])


def dependabot(args, hub, config):
    """Run from the coordinator's trusted checkout after fetching origin."""
    ensure_remote(config)
    pr = hub.api(f"repos/{config['repository']}/pulls/{args.pr}")
    if pr["state"] != "open" or not is_dependabot(pr, config):
        raise WorkflowError("Expected an open Dependabot PR from this repository targeting main.")
    sha = pr["head"]["sha"]
    if git("rev-parse", "refs/remotes/origin/" + pr["head"]["ref"]) != sha:
        raise WorkflowError("Fetch origin and review the current Dependabot head first.")
    releases = changed_releases(config, sha)
    if not releases:
        raise WorkflowError("No supported release changes detected. Review this PR manually.")
    print(f"PR #{args.pr} at {sha}. Verify dates before installation. Release review template:")
    print(release_template(releases))
    if MARKER.search(pr.get("body") or ""):
        issue = hub.issue(primary_issue(pr["body"]))
        hub.require_item(issue)
        if issue["state"] != "open":
            raise WorkflowError("The linked issue is closed. Reconcile it before continuing.")
        print(f"Reuse {issue['html_url']}")
        return
    task = argparse.Namespace(key=f"dependabot-pr-{args.pr}", kind="task", priority=config["default_priority"],
                              area="Dependencies", title=f"[{config['default_priority']}] Review Dependabot PR #{args.pr}")
    register(task, hub, config, description=(
        f"Review #{args.pr} on its original branch. Check all release dates, including transitive dependencies. "
        "Wait seven days unless the user explicitly confirms an urgent advisory exception. "
        "Verify compatibility, locked installs, audits, tests, builds and documentation impact. "
        "Record local evidence for the current SHA and require both GitHub checks."))


def start(args, hub, config):
    clean()
    ensure_remote(config)
    issue = hub.issue(args.issue)
    if issue["state"] != "open":
        raise WorkflowError("Cannot start a closed issue.")
    item = hub.require_item(issue)
    if not re.fullmatch(r"[a-z0-9]+(?:-[a-z0-9]+)*", args.slug):
        raise WorkflowError("Use a lowercase hyphenated branch slug.")
    branch = f"{args.type}/{args.issue}-{args.slug}"
    def switch():
        git("fetch", "origin")
        local = git("branch", "--list", branch)
        remote = git("branch", "-r", "--list", "origin/" + branch)
        if local:
            git("switch", branch)
        elif remote:
            git("switch", "--track", "origin/" + branch)
        else:
            git("switch", "--no-track", "-c", branch, "origin/" + config["base_branch"])
    hub.write(f"Fetch and start/resume {branch}", switch)
    hub.set_field(item["id"], "Status", "In progress")


def validate(args, hub, config):
    clean()
    ensure_remote(config)
    sha = git("rev-parse", "HEAD")
    branch = git("branch", "--show-current")
    if not branch or branch == config["base_branch"]:
        raise WorkflowError("Validate a task branch, not main or detached HEAD.")
    path = evidence_path(sha)
    # A failed rerun must never leave the old successful evidence reusable.
    path.unlink(missing_ok=True)
    review = review_releases(config, sha, args.releases_file)
    commands = json.loads(Path(args.commands_file).read_text(encoding="utf-8"))
    if not isinstance(commands, list) or not commands or any(
            not isinstance(c, list) or not c or not all(isinstance(a, str) and a for a in c) for c in commands):
        raise WorkflowError("Commands file must be a nonempty JSON array of argument arrays.")
    versions = {"python": sys.version.split()[0], "git": git("--version")}
    for tool in args.tool_version:
        key, sep, version = tool.partition("=")
        if not sep or not key or not version:
            raise WorkflowError("Tool versions use name=version.")
        versions[key] = version
    results = []
    # No shell, no logs on disk; stdout/stderr stay on the user's local terminal.
    for command in commands:
        print("RUN: " + json.dumps(command), flush=True)
        started = time.monotonic()
        result = subprocess.run(command, cwd=ROOT)
        results.append({"argv": command, "exit_code": result.returncode,
                        "seconds": round(time.monotonic() - started, 2)})
        if result.returncode:
            raise WorkflowError("Local validation failed; evidence was not recorded.")
    clean()
    if git("rev-parse", "HEAD") != sha or git("branch", "--show-current") != branch:
        raise WorkflowError("Commit or branch changed during validation; rerun it.")
    path.parent.mkdir(parents=True, exist_ok=True)
    evidence = {"sha": sha, "at": datetime.now(timezone.utc).isoformat(), "tools": versions, "commands": results}
    if review:
        evidence["releases"] = review
    path.write_text(json.dumps(evidence, indent=2) + "\n", encoding="utf-8")
    print(f"Local evidence recorded for {sha}; review commands for secrets before publishing.")


def prepare_pr(args, hub, config):
    clean()
    ensure_remote(config)
    issue = hub.issue(args.issue)
    hub.require_item(issue)
    sha = git("rev-parse", "HEAD")
    branch = git("branch", "--show-current")
    path = evidence_path(sha)
    if not path.is_file():
        raise WorkflowError("Run validate against this final commit before preparing a PR.")
    evidence = json.loads(path.read_text(encoding="utf-8"))
    existing = hub.pages(f"repos/{config['repository']}/pulls?state=open&head={config['repository'].split('/')[0]}:{branch}&per_page=100")
    if len(existing) > 1:
        raise WorkflowError("Multiple PRs match the branch; reconcile them first.")
    body = Path(args.body_file).read_text(encoding="utf-8").strip()
    if MARKER.search(body):
        raise WorkflowError("Supply human PR prose without a preexisting workflow metadata block.")
    data = {"issue": args.issue, "documentation": {"impact": args.documentation,
            "note": args.documentation_note}, "validation": evidence}
    if branch.startswith("dependabot/"):
        if not existing or not is_dependabot(existing[0], config) or existing[0]["head"]["ref"] != branch:
            raise WorkflowError("Reuse the original Dependabot PR and branch.")
        current = existing[0]
        if current["head"]["sha"] != sha:
            raise WorkflowError("Dependabot changed the PR head. Fetch and validate the new version.")
        original = current.get("body") or ""
        if MARKER.search(original) and primary_issue(original) != args.issue:
            raise WorkflowError("Do not replace an existing primary issue.")
        notes = original.partition(BOT_SECTION)[0].rstrip()
        if MARKER.search(notes):
            raise WorkflowError("Reconcile existing workflow metadata before adding a review section.")
        body = f"{notes}\n\n{BOT_SECTION}\n{body}"
    body += f"\n\nCloses #{args.issue}\n\n<!-- laracloak-workflow\n{json.dumps(data, indent=2)}\n-->\n"
    pr = {"body": body, "head": {"ref": branch, "sha": sha, "repo": {"full_name": config["repository"]}},
          "base": {"ref": config["base_branch"]},
          "user": existing[0]["user"] if existing else {"login": "coordinator"}}
    files = git("diff", "--name-only", "origin/" + config["base_branch"] + "...HEAD").splitlines()
    check_traceability(config, pr, issue, files)
    if not existing:
        def publish():
            git("push", "--set-upstream", "origin", branch)
            return hub.api(f"repos/{config['repository']}/pulls", {"title": args.title,
                           "body": body, "head": branch, "base": config["base_branch"], "draft": True}, "POST")
        result = hub.write("Push task branch and create draft PR", publish)
    else:
        if existing[0]["head"]["sha"] != sha:
            raise WorkflowError("Push the validated commit before updating existing PR metadata.")
        patch = {"body": body}
        if not is_dependabot(pr, config):
            patch["title"] = args.title
        result = hub.write("Update existing PR metadata", lambda: hub.api(
            f"repos/{config['repository']}/pulls/{existing[0]['number']}", patch, "PATCH"))
    if result:
        print(result["html_url"])


def checked_pr(number, hub, config):
    pr = hub.api(f"repos/{config['repository']}/pulls/{number}")
    issue_number = primary_issue(pr.get("body"))
    issue = hub.issue(issue_number)
    item = hub.require_item(issue)
    files = hub.pages(f"repos/{config['repository']}/pulls/{number}/files?per_page=100")
    check_traceability(config, pr, issue, [f["filename"] for f in files])
    checks = hub.gh("pr", "checks", str(number), "--repo", config["repository"],
                    "--json", "name,bucket")
    for name in config["required_checks"]:
        matches = [c for c in checks if c["name"] == name]
        if not matches or any(c["bucket"] != "pass" for c in matches):
            raise WorkflowError(f"Mandatory check is not successful: {name}.")
    if any(c["bucket"] in ("fail", "pending", "cancel") for c in checks):
        raise WorkflowError("Resolve failing or pending GitHub checks before review.")
    return pr, issue, item


def review(args, hub, config):
    pr, _, item = checked_pr(args.pr, hub, config)
    if pr["draft"]:
        hub.write("Mark PR ready for review", lambda: hub.gh(
            "pr", "ready", str(args.pr), "--repo", config["repository"], raw=True))
    hub.set_field(item["id"], "Status", "In review")
    print(f"Request the user's approval for {pr['html_url']} at {pr['head']['sha']}.")


def merge(args, hub, config):
    pr, _, _ = checked_pr(args.pr, hub, config)
    if pr["head"]["sha"] != args.approved_sha:
        raise WorkflowError("Approved SHA differs from the current PR head; request approval again.")
    if pr["draft"] or pr["state"] != "open":
        raise WorkflowError("Merge requires an open PR ready for review.")
    hub.write("Squash merge the explicitly user-approved SHA (no admin bypass)", lambda: hub.gh(
        "pr", "merge", str(args.pr), "--repo", config["repository"], "--squash",
        "--match-head-commit", args.approved_sha, raw=True))
    print("Run finish after main CI and Pages have completed. --approved-sha records approval; it does not grant it.")


def finish(args, hub, config):
    pr = hub.api(f"repos/{config['repository']}/pulls/{args.pr}")
    if not pr.get("merged") or pr["base"]["ref"] != config["base_branch"]:
        raise WorkflowError("Only a merged task PR can be finished.")
    issue = hub.issue(primary_issue(pr.get("body")))
    item = hub.require_item(issue)
    sha = pr["merge_commit_sha"]
    runs = hub.api(f"repos/{config['repository']}/actions/workflows/{config['delivery_workflow']}/runs?head_sha={sha}&event=push&per_page=100")["workflow_runs"]
    if not runs or runs[0]["status"] != "completed":
        raise WorkflowError("Main delivery checks are pending or absent; keep the task branch.")
    successful = runs[0]["conclusion"] == "success"
    if successful:
        jobs = hub.pages(f"repos/{config['repository']}/actions/runs/{runs[0]['id']}/jobs?per_page=100")
        for required in ("Quality gate", "Publish documentation"):
            matches = [job for job in jobs if job["name"] == required]
            successful = successful and bool(matches) and all(job["conclusion"] == "success" for job in matches)
    if not successful:
        hub.write("Reopen issue after failed main delivery", lambda: hub.api(
            f"repos/{config['repository']}/issues/{issue['number']}", {"state": "open"}, "PATCH"))
        if "blocked" not in [label["name"] for label in issue.get("labels", [])]:
            hub.write("Mark delivery blocked", lambda: hub.api(
                f"repos/{config['repository']}/issues/{issue['number']}/labels", {"labels": ["blocked"]}, "POST"))
        hub.set_field(item["id"], "Status", "In progress")
        marker = f"<!-- laracloak-delivery-failure:{runs[0]['id']} -->"
        comments = hub.pages(f"repos/{config['repository']}/issues/{issue['number']}/comments?per_page=100")
        if not any(marker in c["body"] for c in comments):
            hub.write("Record delivery failure and next step", lambda: hub.api(
                f"repos/{config['repository']}/issues/{issue['number']}/comments",
                {"body": f"Main delivery failed: {runs[0]['html_url']}. Investigate and fix through a new branch/PR; do not rewrite main history.\n\n{marker}"}, "POST"))
        raise WorkflowError("Main delivery failed; reopen work and fix on a new branch.")
    clean()
    ensure_remote(config)
    branch = pr["head"]["ref"]
    if (not task_branch(config, branch, issue["number"], pr["user"]["login"])
            or pr["head"]["repo"]["full_name"] != config["repository"]):
        raise WorkflowError("Cleanup is limited to this repository's task branches.")
    for worktree in git("worktree", "list", "--porcelain").split("\n\n"):
        if f"branch refs/heads/{branch}" in worktree.splitlines():
            location = next(line[9:] for line in worktree.splitlines() if line.startswith("worktree "))
            if Path(location).resolve() != ROOT.resolve():
                raise WorkflowError("Task branch is active in another worktree; preserve it and finish manually.")
    local = git("for-each-ref", "--format=%(objectname)", "refs/heads/" + branch)
    if local and local != pr["head"]["sha"]:
        raise WorkflowError("Local branch contains additional work; preserve it and finish manually.")
    def cleanup():
        git("fetch", "origin")
        git("merge-base", "--is-ancestor", sha, "origin/" + config["base_branch"])
        local_main = git("for-each-ref", "--format=%(objectname)", "refs/heads/" + config["base_branch"])
        if local_main and git("rev-list", "--count", "origin/" + config["base_branch"] + ".." + config["base_branch"]) != "0":
            raise WorkflowError("Local main contains unpublished commits; preserve them and synchronize explicitly.")
        git("switch", config["base_branch"])
        git("merge", "--ff-only", "origin/" + config["base_branch"])
        if git("rev-parse", "HEAD") != git("rev-parse", "origin/" + config["base_branch"]):
            raise WorkflowError("Main is not synchronized; preserve task branches and reconcile explicitly.")
        remote = git("ls-remote", "--heads", "origin", "refs/heads/" + branch)
        if remote:
            if remote.split()[0] != pr["head"]["sha"]:
                raise WorkflowError("Remote task branch has new commits; preserve it.")
            git("push", f"--force-with-lease=refs/heads/{branch}:{pr['head']['sha']}", "origin", f":refs/heads/{branch}")
        if local:
            git("update-ref", "-d", "refs/heads/" + branch, local)
    hub.write("Verify integrated commits, synchronize main and delete only proven-integrated task refs", cleanup)
    if issue["state"] != "closed":
        hub.write("Close delivered issue", lambda: hub.api(
            f"repos/{config['repository']}/issues/{issue['number']}", {"state": "closed"}, "PATCH"))
    if "blocked" in [label["name"] for label in issue.get("labels", [])]:
        hub.write("Remove resolved blocker", lambda: hub.api(
            f"repos/{config['repository']}/issues/{issue['number']}/labels/blocked", method="DELETE"))
    hub.set_field(item["id"], "Status", "Done")


def main(argv=None):
    config = json.loads(CONFIG.read_text(encoding="utf-8"))
    parser = argparse.ArgumentParser(description=__doc__)
    sub = parser.add_subparsers(dest="action", required=True)
    inspect = sub.add_parser("inspect", help="Read local and remote task state")
    inspect.add_argument("--issue", type=int)
    bot = sub.add_parser("dependabot", help="Review release inventory and register or reuse a Dependabot issue")
    bot.add_argument("--pr", type=int, required=True)
    reg = sub.add_parser("register", help="Create/reuse issue and classify Project item")
    for name in ("key", "title", "body-file"):
        reg.add_argument("--" + name, required=True)
    reg.add_argument("--area", choices=config["areas"], required=True)
    reg.add_argument("--kind", choices=["bug", "feature", "task"], default="task")
    reg.add_argument("--priority", choices=config["priorities"], default=config["default_priority"])
    st = sub.add_parser("start", help="Start/resume an issue branch from current origin/main")
    st.add_argument("--issue", type=int, required=True)
    st.add_argument("--type", choices=config["branch_types"], required=True)
    st.add_argument("--slug", required=True)
    val = sub.add_parser("validate", help="Run explicit local commands and store untracked SHA evidence")
    release = sub.add_parser("check-releases", help="Check all changed release dates before installation")
    for command in (release, val):
        command.add_argument("--releases-file", help="Reviewed release dates and sources as JSON")
    val.add_argument("--commands-file", required=True)
    val.add_argument("--tool-version", action="append", default=[])
    pr = sub.add_parser("pr", help="Create/update a draft PR with current local evidence")
    pr.add_argument("--issue", type=int, required=True)
    for name in ("title", "body-file", "documentation-note"):
        pr.add_argument("--" + name, required=True)
    pr.add_argument("--documentation", choices=["updated", "none"], required=True)
    rev = sub.add_parser("review", help="Check GitHub validation and move to In review")
    mg = sub.add_parser("merge", help="Merge only after explicit user approval for a SHA")
    mg.add_argument("--approved-sha", required=True)
    fin = sub.add_parser("finish", help="Verify main delivery before closing and cleanup")
    for command in (rev, mg, fin):
        command.add_argument("--pr", type=int, required=True)
    for command in (bot, reg, st, pr, rev, mg, fin):
        command.add_argument("--apply", action="store_true", help="Execute the previewed mutations")
    ci = sub.add_parser("check-ci", help="Validate current PR metadata using repository read permission only")
    ci.add_argument("--event", required=True)
    args = parser.parse_args(argv)
    hub = GitHub(config, getattr(args, "apply", False))
    if args.action == "inspect":
        ensure_remote(config)
        print(json.dumps({"branch": git("branch", "--show-current"), "sha": git("rev-parse", "HEAD"),
                          "clean": not bool(git("status", "--porcelain")), "project": hub.project()}, indent=2))
        if args.issue:
            issue = hub.issue(args.issue)
            print(json.dumps({"url": issue["html_url"], "state": issue["state"], "item": hub.require_item(issue)}, indent=2))
    elif args.action == "check-releases":
        clean()
        ensure_remote(config)
        review_releases(config, git("rev-parse", "HEAD"), args.releases_file)
        print("Release check passed. Verify sources and any explicit approval before installation.")
    elif args.action == "check-ci":
        event = json.loads(Path(args.event).read_text(encoding="utf-8"))
        # Always fetch current metadata, so reruns cannot validate an outdated PR body.
        number = event["pull_request"]["number"]
        current = hub.api(f"repos/{config['repository']}/pulls/{number}")
        if current["head"]["sha"] != event["pull_request"]["head"]["sha"]:
            raise WorkflowError("PR head changed since this run was scheduled; use the new run.")
        if is_dependabot(current, config) and not MARKER.search(current.get("body") or ""):
            raise WorkflowError(f"Dependabot PR #{number} awaits coordinator review. Fetch origin, run "
                                f"'python scripts/workflow.py dependabot --pr {number}', check release dates "
                                "and attach local evidence for this SHA. See docs/contributing.md.")
        primary = primary_issue(current.get("body"))
        issue = hub.issue(primary)
        files = hub.pages(f"repos/{config['repository']}/pulls/{number}/files?per_page=100")
        check_traceability(config, current, issue, [f["filename"] for f in files])
        print("Work traceability passed. Project membership and semantic accuracy require coordinator review.")
    else:
        {"register": register, "dependabot": dependabot, "start": start, "validate": validate, "pr": prepare_pr,
         "review": review, "merge": merge, "finish": finish}[args.action](args, hub, config)


if __name__ == "__main__":
    try:
        main()
    except (WorkflowError, OSError, KeyError, TypeError, json.JSONDecodeError) as error:
        print(f"Workflow stopped: {error}", file=sys.stderr)
        sys.exit(1)
