"""Scheduled main-only coordinator. Never check out a PR or execute its scripts."""
from datetime import datetime, timedelta, timezone
import os
import re
import subprocess
from urllib.error import URLError

from dependabot_policy import REPO, RULES, audit, eligible, ready, current_checks
from dependency_audit import classify
from workflow import GitHub, WorkflowError, git, is_dependabot

API = "repos/" + REPO
VERIFY = "Verify Laracloak and deploy documentation"
WAITING = "Dependabot waiting"


def successful(checks):
    required = set(RULES["required_checks"]) | {
        "Check release age and audit lockfiles", "Classify PR",
        "Browser / chromium", "Browser / firefox", "Browser / webkit", "Browser / touch",
    }
    seen = set()
    for check in checks:
        if check["name"] in required:
            expected = "Work traceability" if check["name"] in ("Classify PR", "Work traceability") else VERIFY
            if check["workflow"] != expected or check["state"] != "SUCCESS" or check["name"] in seen:
                return False
            seen.add(check["name"])
        elif check["state"] not in ("SUCCESS", "SKIPPED"):
            return False
    return seen == required


def retry(hub, check, sha, *, invalidate=False):
    # The check URL must identify a real, completed PR run of this workflow at this SHA.
    match = re.fullmatch(rf"https://github.com/{REPO}/actions/runs/(\d+)/job/\d+", check["link"])
    if not match or check["workflow"] != VERIFY:
        return
    path = f"{API}/actions/runs/{match[1]}"
    run = hub.api(path)
    if (run["head_sha"] != sha or run["event"] != "pull_request"
            or run["path"] != ".github/workflows/deploy.yml" or run["conclusion"] not in ("success", "failure")):
        return
    if datetime.now(timezone.utc) >= datetime.fromisoformat(run["created_at"]) + timedelta(days=30):
        print(f"::warning::Run {match[1]} expired. A fresh Dependabot commit or rebase is required.")
        return
    jobs = hub.pages(path + "/jobs?filter=latest&per_page=100")
    if run["conclusion"] == "success":
        expected = "Quality gate" if invalidate else WAITING
        if not any(j["name"] == expected and j["conclusion"] == "success" for j in jobs):
            return
    else:
        if invalidate:
            return
        # A previously green gate can be revoked while waiting. Never retry a test failure.
        failed = [j for j in jobs if j["conclusion"] == "failure"]
        if (len(failed) != 1 or failed[0]["name"] != "Quality gate"
                or not any(step["name"] == "Invalidate previous dependency approval"
                           and step["conclusion"] == "failure" for step in failed[0]["steps"])):
            return
    hub.api(path + "/rerun", method="POST")


def process(hub, number, base):
    path = f"{API}/pulls/{number}"
    pr = hub.api(path)
    if (not is_dependabot(pr, RULES) or pr["state"] != "open" or pr["draft"]
            or pr["base"]["sha"] != base):
        return False
    sha = pr["head"]["sha"]
    checks = current_checks(hub, number)
    waiting = next((c for c in checks if c["name"] == WAITING), None)
    gate = next((c for c in checks if c["name"] == "Quality gate"), None)
    if gate:
        waiting = gate if gate["state"] == "FAILURE" else None
        if waiting and any(c["state"] == "FAILURE" and c["name"] != "Quality gate" for c in checks):
            return False
    if not waiting and not successful(checks):
        return False
    if git("merge-base", base, sha) != base:
        return False  # Dependabot must rebase and CI must verify the new commit.
    if not eligible(pr, hub):
        if waiting:
            # The normal read-only workflow owns checks for manually reviewed updates.
            retry(hub, waiting, sha)
        return False
    if not waiting and pr["mergeable_state"] != "clean":
        return False
    decision = (classify(audit(sha), base, sha, scan=audit)
                if ready(base, sha, datetime.now(timezone.utc)) else "cooldown")
    if decision == "inherited":
        if gate and gate["state"] == "SUCCESS":
            retry(hub, gate, sha, invalidate=True)
        elif waiting and not gate:
            retry(hub, waiting, sha)
        print(f"PR #{number} needs manual approval for inherited advisories.")
        return False
    if decision != "clean":
        print(f"PR #{number} still waiting for the release window or a clean audit.")
        if gate and gate["state"] == "SUCCESS":
            retry(hub, gate, sha, invalidate=True)
        return False
    if waiting:
        retry(hub, waiting, sha)
        return False
    # Refresh the PR after network calls. GitHub enforces strict branch protection atomically.
    current = hub.api(path)
    if (current["head"]["sha"] != sha or current["base"]["sha"] != base
            or current["mergeable_state"] != "clean" or not eligible(current, hub)
            or not successful(current_checks(hub, number))):
        return False
    result = hub.api(path + "/merge", {"sha": sha, "merge_method": "squash"}, "PUT")
    if not result.get("merged"):
        raise WorkflowError("Protected squash merge was refused.")
    print(f"Merged #{number} as {result['sha']}. Dispatching main verification and Pages.")
    # A GITHUB_TOKEN merge does not trigger a push workflow.
    hub.api(f"{API}/actions/workflows/deploy.yml/dispatches", {"ref": "main"}, "POST")
    return True


def delivered(hub, base):
    prs = hub.api(f"{API}/commits/{base}/pulls")
    if not any(p["user"]["login"] == "dependabot[bot]" and p.get("merge_commit_sha") == base for p in prs):
        return True
    path = f"{API}/actions/workflows/deploy.yml"
    runs = hub.api(f"{path}/runs?head_sha={base}&branch=main&per_page=100")["workflow_runs"]
    deliveries = [r for r in runs if r["event"] in ("push", "workflow_dispatch")]
    if not deliveries:
        hub.api(path + "/dispatches", {"ref": "main"}, "POST")
        return False
    latest = deliveries[0]
    if latest["status"] != "completed":
        return False
    jobs = hub.pages(f"{API}/actions/runs/{latest['id']}/jobs?filter=latest&per_page=100")
    passed = {j["name"] for j in jobs if j["conclusion"] == "success"}
    if latest["conclusion"] != "success" or not {"Quality gate", "Publish documentation"} <= passed:
        raise WorkflowError("Previous Dependabot delivery needs attention. Inspect main CI and Pages.")
    return True


def main():
    if (os.environ["GITHUB_EVENT_NAME"] != "schedule" or os.environ["GITHUB_REPOSITORY"] != REPO
            or os.environ["GITHUB_REF"] != "refs/heads/main" or git("rev-parse", "HEAD") != os.environ["GITHUB_SHA"]):
        raise WorkflowError("Expected the scheduled run on trusted main.")
    hub = GitHub(RULES)
    if not delivered(hub, os.environ["GITHUB_SHA"]):
        return
    for pr in hub.pages(f"{API}/pulls?state=open&base=main&sort=created&direction=asc&per_page=100"):
        if not is_dependabot(pr, RULES):
            continue
        try:
            if process(hub, pr["number"], os.environ["GITHUB_SHA"]):
                break  # Other PRs need fresh validation against the new main.
        except (URLError, TimeoutError, subprocess.TimeoutExpired):
            print(f"::warning::Registry unavailable for #{pr['number']}. Will retry.")


if __name__ == "__main__":
    main()
