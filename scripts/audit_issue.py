"""Maintain one bot-owned incident from the scheduled, read-only audit of main."""
import json
import os

from dependabot_policy import REPO, RULES
from workflow import GitHub, WorkflowError

MARKER = "<!-- laracloak-main-audit -->"
TITLE = "[P1] Dependency audit on main needs attention"
API = f"repos/{REPO}"


def reconcile(hub, findings, unavailable):
    # Never edit a contributor's issue, even if its title or marker matches.
    issues = [i for i in hub.pages(f"{API}/issues?state=all&creator=github-actions%5Bbot%5D&per_page=100")
              if "pull_request" not in i and i["user"]["login"] == "github-actions[bot]"
              and (i.get("body") or "").startswith(MARKER)]
    if len(issues) > 1:
        raise WorkflowError("Duplicate audit incidents. Reconcile them manually.")
    issue = issues[0] if issues else None
    if not findings and not unavailable:
        if issue and issue["state"] == "open":
            hub.api(f"{API}/issues/{issue['number']}", {"state": "closed"}, "PATCH")
        return
    status = "Installation is paused." if unavailable else "Advisories remain open. Automatic merge requires clean audits."
    lines = [MARKER, "", status + " Review the [scheduled checks]"
             f"(https://github.com/{REPO}/actions/workflows/deploy.yml) and the affected dependency PRs."]
    if unavailable:
        lines.extend(["", "## Incomplete checks", "", *[f"- {s}" for s in sorted(unavailable)],
                      "", "The next daily run will retry. Earlier findings remain unresolved until verified."])
    if unavailable and issue and issue["state"] == "open":
        old = issue["body"].replace("\r\n", "\n").partition("## Findings\n\n")[2]
        findings = set(findings) | {line[3:-1] for line in old.splitlines() if line.startswith("- `")}
    if findings:
        lines.extend(["", "## Findings", ""])
        lines.extend(f"- `{item}`" for item in sorted(findings))
    body = "\n".join(lines).strip()
    if not issue:
        hub.api(f"{API}/issues", {"title": TITLE, "body": body}, "POST")
    elif issue["state"] != "open" or issue["body"] != body:
        hub.api(f"{API}/issues/{issue['number']}", {"state": "open", "body": body}, "PATCH")


if __name__ == "__main__":
    if (os.environ["GITHUB_EVENT_NAME"] != "schedule" or os.environ["GITHUB_REPOSITORY"] != REPO
            or os.environ["GITHUB_REF"] != "refs/heads/main"):
        raise WorkflowError("Audit issues are maintained only by the scheduled main workflow.")
    hub = GitHub(RULES)
    if hub.api(f"{API}/commits/main")["sha"] == os.environ["GITHUB_SHA"]:
        report = json.loads(os.environ["AUDIT_REPORT"])
        reconcile(hub, report["findings"], report["unavailable"])
