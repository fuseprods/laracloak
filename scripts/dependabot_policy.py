"""Read-only Dependabot classification, registry checks and lock-only audits."""
from datetime import datetime, timezone
import json
import os
from pathlib import Path
import re
import math
import time
import sys
from urllib.parse import quote
from urllib.error import URLError
from urllib.request import urlopen

from workflow import CONFIG, COOLDOWN, GitHub, WorkflowError, git, is_dependabot, release_set, validate_evidence
from dependency_audit import audit, classify

RULES = json.loads(CONFIG.read_text(encoding="utf-8"))
REPO = RULES["repository"]
BOT = "dependabot[bot]"
LOCKS = ("composer.lock", "package-lock.json")


def compatible(old, new):
    def parts(value):
        if not re.fullmatch(r"v?\d+\.\d+\.\d+", value):
            return None
        return tuple(map(int, value.lstrip("v").split(".")))
    a, b = parts(old), parts(new)
    return bool(a and b and a < b and a[0] == b[0] and (a[0] or a[1] == b[1]))


def packages(lock, data):
    if lock == "composer.lock":
        return {p["name"]: p for p in data["packages"] + data["packages-dev"]}
    return {path: p for path, p in data["packages"].items() if path}


def changes(base, head):
    for lock in LOCKS:
        old = packages(lock, json.loads(git("show", base + ":" + lock)))
        new = packages(lock, json.loads(git("show", head + ":" + lock)))
        for key in old.keys() | new.keys():
            if old.get(key) != new.get(key):
                yield lock, key, old.get(key), new.get(key)


def npm_manifest_ok(old, new):
    for section in ("dependencies", "devDependencies"):
        left = old.pop(section, {})
        right = new.pop(section, {})
        if left.keys() != right.keys() or any(
                left[k] != right[k] and not compatible(left[k], right[k]) for k in left):
            return False
    return old == new


def verified_provenance(pr, hub):
    """Walk signed GitHub synchronizations back to the original bot commit."""
    base, head = pr["base"]["sha"], pr["head"]["sha"]
    for remaining in range(pr["commits"], 0, -1):
        commit = hub.api(f"repos/{REPO}/commits/{head}")
        if (commit["sha"] != head or (commit.get("committer") or {}).get("login") != "web-flow"
                or not commit["commit"]["verification"]["verified"]):
            return False
        parents = [p["sha"] for p in commit["parents"]]
        if remaining == 1:
            return ((commit.get("author") or {}).get("login") == BOT and len(parents) == 1
                    and git("merge-base", base, head) == parents[0])
        if len(parents) != 2:
            return False
        previous, upstream = parents
        # Each Update branch must advance along main, even if main has since moved.
        if (git("merge-base", base, upstream) != upstream
                or git("merge-base", previous, upstream) == upstream):
            return False
        # Conflicts make merge-tree exit nonzero. Even a signed merge cannot add edits.
        try:
            expected = git("merge-tree", "--write-tree", previous, upstream)
        except WorkflowError as error:
            raise WorkflowError("Cannot reproduce a clean merge from main. Check conflicts and Git history.") from error
        if expected != git("rev-parse", head + "^{tree}"):
            return False
        head, base = previous, upstream
    return False


def eligible(pr, hub):
    """Use the actual PR and its Git tree. Never interpret titles or labels as approval."""
    if (not is_dependabot(pr, RULES) or pr["state"] != "open" or pr["draft"]
            or any(label["name"] == "blocked" for label in pr.get("labels", []))
            or "laracloak-workflow" in (pr.get("body") or "")):
        return False
    if (pr["commits"] != 1 or not verified_provenance(pr, hub)
            or git("merge-base", pr["base"]["sha"], pr["head"]["sha"]) != pr["base"]["sha"]):
        return False
    head = pr["head"]["sha"]
    base = pr["base"]["sha"]
    files = set(git("diff", "--no-renames", "--name-only", base, head).splitlines())
    if files not in ({"composer.lock"}, {"package-lock.json"}, {"package-lock.json", "package.json"}):
        return False
    if "package.json" in files and not npm_manifest_ok(
            json.loads(git("show", base + ":package.json")), json.loads(git("show", head + ":package.json"))):
        return False
    updated = False
    for lock, key, old, new in sorted(changes(base, head)):
        if not old or not new or old.get("name") != new.get("name"):
            return False
        if new["version"] == old["version"]:
            if any(old.get(k) != new.get(k) for k in ("resolved", "integrity", "source", "dist", "link")):
                return False
        elif not compatible(old["version"], new["version"]):
            return False
        else:
            updated = True
    return updated


def registry(url):
    for attempt in range(2):
        try:
            with urlopen(url, timeout=20) as response:
                if response.geturl() != url:
                    raise WorkflowError("Unexpected registry redirect.")
                return json.load(response)
        except (URLError, TimeoutError):
            if attempt:
                raise
            time.sleep(2)


def publication(lock, key, package):
    version = package["version"]
    if lock == "composer.lock":
        name = package["name"]
        data = registry("https://repo.packagist.org/p2/" + quote(name) + ".json")
        release = next((p for p in data["packages"][name] if p["version"] == version), None)
        if (not release or not release.get("dist") or release["dist"] != package["dist"]
                or release.get("source") != package.get("source")):
            raise WorkflowError("Composer source or distribution differs from Packagist.")
        stamp = release["published-time"]
    else:
        name = package.get("name") or key.split("node_modules/")[-1]
        data = registry("https://registry.npmjs.org/" + quote(name, safe="@"))
        dist = data["versions"][version]["dist"]
        if (not dist["tarball"].startswith("https://registry.npmjs.org/")
                or package.get("resolved") != dist["tarball"] or not dist.get("integrity")
                or package.get("integrity") != dist["integrity"]):
            raise WorkflowError("npm tarball or integrity differs from the registry.")
        stamp = data["time"][version]
    return datetime.fromisoformat(stamp)


def action_publications(base, head, hub):
    """Match new workflow pins to published releases, including annotated tags."""
    for path in git("diff", "--diff-filter=AM", "--no-renames", "--name-only",
                    base, head, "--", ".github/workflows").splitlines():
        content = git("show", head + ":" + path)
        old = git("show", base + ":" + path) if git("ls-tree", "--name-only", base, "--", path) else ""
        for pin in sorted(release_set(path, content) - release_set(path, old)):
            repo, sha = pin.split("@")
            match = re.search(re.escape(pin) + r"[ \t]*['\"]?[ \t]*#[ \t]*(v?\d+\.\d+\.\d+)\b", content)
            if not match or not re.fullmatch(r"[\w.-]+/[\w.-]+", repo):
                raise WorkflowError("New Actions pins need an upstream release tag in a comment.")
            tag = match[1]
            api = f"repos/{repo}"
            release = hub.api(f"{api}/releases/tags/{tag}")
            if (release.get("draft") or release.get("prerelease") or release["tag_name"] != tag
                    or hub.api(f"{api}/commits/{tag}")["sha"] != sha):
                raise WorkflowError("Action pin differs from its upstream stable release.")
            yield pin, datetime.fromisoformat(release["published_at"])


def release_deadline(base, head, now, actions=()):
    """Use the last deadline across all changed packages, including transitive copies."""
    latest = None
    for _, stamp in actions:
        if stamp.tzinfo is None or stamp > now:
            raise WorkflowError("Invalid Action publication timestamp.")
        latest = max(latest or stamp, stamp)
    for lock, key, old, new in changes(base, head):
        if not new or (old and old["version"] == new["version"]):
            continue
        stamp = publication(lock, key, new)
        if stamp.tzinfo is None or stamp > now:
            raise WorkflowError("Invalid package publication timestamp.")
        latest = max(latest or stamp, stamp)
    return latest + COOLDOWN if latest else None


def current_pr(original, hub):
    pr = hub.api(f"repos/{REPO}/pulls/{original['number']}")
    if pr["state"] != "open" or pr["head"]["sha"] != original["head"]["sha"]:
        raise WorkflowError("This run no longer represents the open PR head.")
    return pr


def trace(pr, hub):
    """Provenance is independent of permission to integrate."""
    if not is_dependabot(pr, RULES) or "laracloak-workflow" in (pr.get("body") or ""):
        validate_evidence(pr, hub, RULES)
        return "Coordinator evidence verified for this SHA."
    if not verified_provenance(pr, hub):
        raise WorkflowError("Cannot verify the bot commit and clean main syncs. Attach coordinator evidence for this SHA.")
    if pr["commits"] > 1:
        return "Verified the signed Dependabot commit and clean main synchronizations. Manual approval required."
    return "Verified the signed Dependabot commit, repository, branch and base."


def preflight(pr, scheduled=False, previous=None):
    report = audit("HEAD")
    if scheduled:
        output("report", json.dumps({"findings": sorted(report.findings),
                                     "unavailable": sorted(report.unavailable)}))
    base = pr["base"]["sha"] if pr else ("HEAD" if scheduled else previous or "HEAD^")
    decision = classify(report, base, "HEAD", scan=audit)
    if decision == "incomplete":
        raise WorkflowError("Audit incomplete after retries. No installation. Retry after service recovery.")
    if decision == "blocked":
        raise WorkflowError("New or changed dependency finding. Review the affected packages.")
    if decision == "inherited":
        print("::warning::Outstanding advisories on unchanged packages. Automatic merge is disabled.")
    return decision


def authorization(pr, decision, hub):
    if decision not in ("clean", "inherited"):
        raise WorkflowError("Missing complete audit decision.")
    if not is_dependabot(pr, RULES):
        return "coordinator"
    if decision == "clean" and eligible(pr, hub):
        return "automatic"
    return "manual"


def authorize(pr, mode, hub):
    if mode == "coordinator" and not is_dependabot(pr, RULES):
        # Work traceability owns mutable contributor metadata.
        return "Coordinator merge only. Current evidence is checked by Work traceability."
    if mode == "automatic" and eligible(pr, hub):
        return "Eligible for a fresh scheduled audit before automatic integration."
    if mode != "manual" or not is_dependabot(pr, RULES):
        raise WorkflowError("PR classification changed. Re-run verification for the current PR.")
    # Missing environments can be auto-created unprotected. Require an actual
    # approval for this run as well as validated coordinator evidence.
    reviews = hub.api(f"repos/{REPO}/actions/runs/{os.environ['GITHUB_RUN_ID']}/approvals")
    if not any(review["state"] == "approved" and review["user"]["login"] == REPO.split("/")[0]
               and any(env["name"] == "laracloak-dependency-review" for env in review["environments"])
               for review in reviews):
        raise WorkflowError("No owner approval for this run. Check the dependency review environment.")
    validate_evidence(pr, hub, RULES)
    return "Manual approval and coordinator evidence verified for the current SHA."


def output(key, value):
    with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as file:
        print(f"{key}={value}", file=file)


def summary(message):
    print(message)
    with open(os.environ["GITHUB_STEP_SUMMARY"], "a", encoding="utf-8") as file:
        print(message, file=file)


def plan(pr, hub, *, dispatch_ref=None):
    now = datetime.now(timezone.utc)
    deadline = base = None
    if pr and is_dependabot(pr, RULES):
        base = pr["base"]["sha"]
    elif dispatch_ref and dispatch_ref != "refs/heads/main":
        # Branch dispatches (including screenshot capture) have no PR payload.
        base = git("merge-base", "origin/main", "HEAD")
    if base:
        deadline = release_deadline(base, "HEAD", now, action_publications(base, "HEAD", hub))
    seconds = (deadline - now).total_seconds() if deadline else 0
    days = max(0, math.ceil(seconds / 86400))
    output("days", days)
    output("deadline", math.ceil(deadline.timestamp()) if deadline else 0)
    if days:
        summary(f"### Release cooldown\nEarliest install: {deadline.isoformat()}. "
                f"GitHub will resume after the {days}-day timer. No runner remains occupied.")
    else:
        summary("Release age check passed.")


def main(action):
    event = json.loads(Path(os.environ["GITHUB_EVENT_PATH"]).read_text(encoding="utf-8"))
    original = event.get("pull_request")
    hub = GitHub(RULES)
    if action == "trace":
        summary(trace(current_pr(original, hub), hub))
    elif action == "authorize":
        summary(authorize(current_pr(original, hub), os.environ["MODE"], hub))
    elif action == "plan":
        dispatch = os.environ["GITHUB_EVENT_NAME"] == "workflow_dispatch"
        plan(original, hub, dispatch_ref=os.environ["GITHUB_REF"] if dispatch else None)
    elif action == "preflight":
        decision = preflight(original, os.environ["GITHUB_EVENT_NAME"] == "schedule", event.get("before"))
        if original:
            pr = current_pr(original, hub)
            mode = authorization(pr, decision, hub)
            output("authorization", mode)
            summary(f"### Audit: {decision}\nMerge authorization: **{mode}**.")
            if mode == "manual":
                summary("Attach coordinator evidence for this SHA before approving the dependency review. "
                        "A new commit requires new checks and approval.")
    else:
        raise WorkflowError("Unknown operation.")


if __name__ == "__main__":
    try:
        main(sys.argv[1])
    except (WorkflowError, URLError, TimeoutError) as error:
        raise SystemExit(str(error) if isinstance(error, WorkflowError) else "Release registry unavailable. Retry the run.") from None
