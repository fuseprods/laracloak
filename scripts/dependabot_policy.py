"""Read-only Dependabot classification, registry checks and lock-only audits."""
from datetime import datetime, timezone
import json
import os
from pathlib import Path
import re
import subprocess
import sys
from urllib.parse import quote
from urllib.error import URLError
from urllib.request import urlopen

from workflow import CONFIG, COOLDOWN, GitHub, WorkflowError, git, is_dependabot, metadata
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


def eligible(pr, hub):
    """Use the actual PR and its Git tree. Never interpret titles or labels as approval."""
    if (not is_dependabot(pr, RULES) or pr["state"] != "open" or pr["draft"]
            or any(label["name"] == "blocked" for label in pr.get("labels", []))
            or "laracloak-workflow" in (pr.get("body") or "") or pr["commits"] != 1):
        return False
    head = pr["head"]["sha"]
    commit = hub.api(f"repos/{REPO}/commits/{head}")
    if (commit["sha"] != head or (commit.get("author") or {}).get("login") != BOT
            or (commit.get("committer") or {}).get("login") != "web-flow"
            or not commit["commit"]["verification"]["verified"] or len(commit["parents"]) != 1):
        return False
    base = git("merge-base", pr["base"]["sha"], head)
    if base != commit["parents"][0]["sha"]:
        return False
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
    with urlopen(url, timeout=20) as response:
        if response.geturl() != url:
            raise WorkflowError("Unexpected registry redirect.")
        return json.load(response)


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


def ready(base, head, now):
    for lock, key, old, new in changes(base, head):
        if not new or (old and old["version"] == new["version"]):
            continue
        deadline = publication(lock, key, new) + COOLDOWN
        if now < deadline:
            print(f"Waiting for seven full days, at least until {deadline.isoformat()}.")
            return False
    return True


def route(event, hub):
    original = event["pull_request"]
    if original["user"]["login"] != BOT:
        return "manual"
    pr = hub.api(f"repos/{REPO}/pulls/{original['number']}")
    if pr["head"]["sha"] != original["head"]["sha"]:
        raise WorkflowError("Stale Dependabot event.")
    if not is_dependabot(pr, RULES) or "laracloak-workflow" in (pr.get("body") or ""):
        return "manual"
    # Never leave previous evidence valid if a reviewer removes it on this SHA.
    if event["action"] == "edited" and "laracloak-workflow" in (
            event.get("changes", {}).get("body", {}).get("from") or ""):
        return "manual"
    return "automatic" if eligible(pr, hub) else "review"


def current_checks(hub, number):
    # gh also uses nonzero exit codes for failed and pending PRs.
    result = subprocess.run([hub.cli, "pr", "checks", str(number), "--repo", REPO,
                             "--json", "name,state,workflow,link"], capture_output=True, text=True)
    if result.returncode not in (0, 1, 8) or not result.stdout.strip():
        raise WorkflowError("Could not read the PR checks.")
    return json.loads(result.stdout)


def preflight(pr, scheduled=False, previous=None):
    bot = pr and is_dependabot(pr, RULES)
    try:
        if bot and not ready(pr["base"]["sha"], "HEAD", datetime.now(timezone.utc)):
            return "waiting"
    except (URLError, TimeoutError):
        print("::warning::Release registry unavailable. Installation paused.")
        return "waiting"

    report = audit("HEAD")
    if scheduled:
        with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as output:
            data = {"findings": sorted(report.findings), "unavailable": sorted(report.unavailable)}
            print("report=" + json.dumps(data), file=output)
    # A scheduled scan inventories main itself. Pushes compare the actual
    # previous tip, and a dispatched squash delivery compares its parent.
    base = pr["base"]["sha"] if pr else ("HEAD" if scheduled else previous or "HEAD^")
    decision = classify(report, base, "HEAD", scan=audit)
    if decision == "incomplete":
        print("::warning::Incomplete audit. Installation paused until both trees can be verified.")
        if scheduled or bot:
            return "waiting"
        raise WorkflowError("Retry after audit service recovery.")
    if decision == "blocked":
        raise WorkflowError("New or changed dependency finding. Review the affected packages.")
    if decision == "inherited":
        print("::warning::Outstanding advisories on unchanged packages. Automatic merge is disabled.")
        if bot:
            # Reruns keep the original event body. Read the current coordinator
            # evidence instead. Work traceability validates it independently.
            current = GitHub(RULES).api(f"repos/{REPO}/pulls/{pr['number']}")
            if current["head"]["sha"] != pr["head"]["sha"]:
                raise WorkflowError("Stale Dependabot event.")
            try:
                validation = metadata(current.get("body")).get("validation")
            except WorkflowError:
                return "review"
            if not isinstance(validation, dict) or validation.get("sha") != pr["head"]["sha"]:
                return "review"
    return "ready"


def protect_previous_gate(decision, pr):
    if pr and decision in ("waiting", "review"):
        checks = current_checks(GitHub(RULES), pr["number"])
        if any(c["name"] == "Quality gate" and c["state"] == "SUCCESS" for c in checks):
            return "invalidate" if decision == "waiting" else "revalidate"
    return decision


def main(action):
    event = json.loads(Path(os.environ["GITHUB_EVENT_PATH"]).read_text(encoding="utf-8"))
    if action == "route":
        decision = route(event, GitHub(RULES))
    elif action == "preflight":
        decision = preflight(event.get("pull_request"), os.environ["GITHUB_EVENT_NAME"] == "schedule",
                             event.get("before"))
        decision = protect_previous_gate(decision, event.get("pull_request"))
    else:
        raise WorkflowError("Unknown operation.")
    print("Dependency decision:", decision)
    with open(os.environ["GITHUB_OUTPUT"], "a", encoding="utf-8") as output:
        print("decision=" + decision, file=output)


if __name__ == "__main__":
    try:
        main(sys.argv[1])
    except WorkflowError as error:
        raise SystemExit(str(error)) from None
