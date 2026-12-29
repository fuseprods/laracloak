---
name: laracloak-github-workflow
description: Register Laracloak issues in the Project, manage task branches and PR states, and verify approved delivery cleanup.
---

The scheduled GitHub job alone may squash eligible signed Dependabot patch/minor PRs under docs/contributing.md. That path uses the PR and full CI as its record, with all three required checks, seven full days, clean audits and a fresh head check. All coordinator operations below retain manual review and approval.

Use within `laracloak-delivery-workflow`. Read `docs/contributing.md` for helper commands and the repository workflow JSON for identity and conventions.

Prefer the connected GitHub tools when sufficient. When a capability is unavailable, use an already-authorized GitHub CLI with repository/Project access. A network/sandbox failure does not prove invalid credentials; diagnose connectivity separately from a real 401/403. Do not retry through another tool after a user rejection. Do not print tokens or request personal credentials for CI.

Use `python scripts/workflow.py inspect` first. The helper previews remote/Git mutations by default; review the target and use `--apply` only within the task's authorization. `register` requires a stable key and checks existing issues before creating or adding Project items. After an interrupted request, read back before retrying. Do not reset existing Project states on resume. Set work type, area and priority (default P2); split large features into verifiable issues.

Branches use `<type>/<issue>-<slug>`; types and statuses are configured. Preserve authentic Dependabot branches. Mark technical blockers with `blocked` and record cause/next action. Do not label unfinished work Done. Create draft PRs with a primary closing issue, current local evidence and a justified documentation declaration. Verify Project membership with coordinator authorization; CI intentionally has no account-level Project credential.

`review` verifies checks and moves to In review. Only a Dependabot PR may enter review with Merge authorization still pending. All three checks must pass before merge. `merge --approved-sha` is available only AFTER the user approves that exact validated SHA; the argument itself is not approval. Never use an admin bypass. `finish` verifies the main deployment run, reopens failed work, and cleans only task refs still matching the merged PR. Preserve unrelated branches and commits. Leave main synchronized and report any pending delivery verification.
