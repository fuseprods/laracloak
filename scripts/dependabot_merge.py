"""Scheduled main-only coordinator. Never check out a PR or execute its scripts."""
from datetime import datetime, timedelta, timezone
import os
import re
import subprocess
from urllib.error import URLError

from dependabot_policy import REPO, RULES, audit, eligible, release_deadline
from dependency_audit import classify
from workflow import GitHub, WorkflowError, current_checks, git, is_dependabot

API = "repos/" + REPO
VERIFY = "Verify Laracloak and deploy documentation"


def successful(checks):
    required = set(RULES["required_checks"]) | {
        "Check release dates", "Audit locked dependencies",
        "Browser / chromium", "Browser / firefox", "Browser / webkit", "Browser / touch",
    }
    seen = set()
    for check in checks:
        if check["name"] in required:
            expected = "Work traceability" if check["name"] == "Work traceability" else VERIFY
            if check["workflow"] != expected or check["state"] != "SUCCESS" or check["name"] in seen:
                return False
            seen.add(check["name"])
        elif check["state"] not in ("SUCCESS", "SKIPPED"):
            return False
    return seen == required


def refresh_authorization(hub, check, sha):
    # The check URL must identify a real, completed PR run of this workflow at this SHA.
    match = re.fullmatch(rf"https://github.com/{REPO}/actions/runs/(\d+)/job/(\d+)", check["link"])
    if not match or check["workflow"] != VERIFY:
        return
    path = f"{API}/actions/runs/{match[1]}"
    run = hub.api(path)
    if (run["head_sha"] != sha or run["event"] != "pull_request"
            or run["path"] != ".github/workflows/deploy.yml" or run["conclusion"] != "success"):
        return
    if datetime.now(timezone.utc) >= datetime.fromisoformat(run["created_at"]) + timedelta(days=30):
        print(f"::warning::Run {match[1]} expired. A fresh Dependabot commit or rebase is required.")
        return
    jobs = hub.pages(path + "/jobs?filter=latest&per_page=100")
    if not any(j["name"] == "Merge authorization" and j["id"] == int(match[2])
               and j["conclusion"] == "success" for j in jobs):
        return
    hub.api(path + "/rerun", method="POST")


def process(hub, number, base):
    path = f"{API}/pulls/{number}"
    pr = hub.api(path)
    if (not is_dependabot(pr, RULES) or pr["state"] != "open" or pr["draft"]
            or pr["base"]["sha"] != base or pr["mergeable_state"] != "clean"):
        return False
    sha = pr["head"]["sha"]
    checks = current_checks(hub, number, REPO)
    if not successful(checks) or not eligible(pr, hub):
        return False
    now = datetime.now(timezone.utc)
    deadline = release_deadline(base, sha, now)
    if deadline and now < deadline:
        return False
    decision = classify(audit(sha), base, sha, scan=audit)
    if decision != "clean":
        print(f"PR #{number} cannot merge automatically. Audit: {decision}.")
        if decision in ("inherited", "blocked"):
            # A previously clean PR needs a new review or a fix. Never rerun failed tests.
            refresh_authorization(hub, next(c for c in checks if c["name"] == "Merge authorization"), sha)
        return False
    # Refresh the PR after network calls. GitHub enforces strict branch protection atomically.
    current = hub.api(path)
    if (current["head"]["sha"] != sha or current["base"]["sha"] != base
            or current["mergeable_state"] != "clean" or not eligible(current, hub)
            or not successful(current_checks(hub, number, REPO))):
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
    for run in deliveries:
        if run["status"] != "completed":
            return False
        jobs = hub.pages(f"{API}/actions/runs/{run['id']}/jobs?filter=latest&per_page=100")
        if run["event"] == "workflow_dispatch" and any(j["name"] == "Candidate baseline capture" for j in jobs):
            continue
        passed = {j["name"] for j in jobs if j["conclusion"] == "success"}
        if run["conclusion"] == "success" and {"Quality gate", "Publish documentation"} <= passed:
            return True
        print(f"::warning::Automatic integration paused. Inspect main CI and Pages in run {run['id']}.")
        return False
    hub.api(path + "/dispatches", {"ref": "main"}, "POST")
    return False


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
        except WorkflowError as error:
            print(f"::warning::PR #{pr['number']} cannot be processed. {error}")
        except (URLError, TimeoutError, subprocess.TimeoutExpired):
            print(f"::warning::Registry unavailable for #{pr['number']}. Will retry.")


if __name__ == "__main__":
    main()
