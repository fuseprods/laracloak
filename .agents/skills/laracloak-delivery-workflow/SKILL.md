---
name: laracloak-delivery-workflow
description: Coordinate repository-changing Laracloak work from a tracked issue through a validated PR and user-approved delivery.
---

The scheduled GitHub job alone may squash eligible signed Dependabot patch/minor PRs under docs/contributing.md. That path uses the PR and full CI as its record, with all three required checks, seven full days, clean audits and a fresh head check. All coordinator operations below retain manual review and approval.

Read `docs/contributing.md` and `.github/laracloak-workflow.json`. Apply this lifecycle before changing repository files; read-only consultations need no issue.

1. Reuse an issue only when its scope matches, or register a new one with objective, acceptance criteria, documentation impact and validation plan. Verify membership and classification in Project #4 before implementation. If GitHub is unavailable, investigate and wait; do not start untracked edits.
2. Use `laracloak-github-workflow` to start/resume an issue branch from current main. Preserve unrelated work, using a separate worktree when needed. Never implement on main.
3. Implement within scope, updating affected current documentation in English and Spanish through `laracloak-documentation-workflow`. Record decisions and delivery history on the issue/PR rather than accumulating dated histories in guides.
4. Use `laracloak-validation`. Finish participating edits and commit before recording relevant local checks against the final SHA. GitHub checks must also pass; document blocked checks and obtain the user's explicit exception before changing the agreed validation requirement.
5. Prepare a PR, resolve specialist findings, then move to In review only when mandatory checks pass. Ask the user to approve the concrete PR URL and head SHA with test results and limitations. A new SHA invalidates that approval. A generic request to work on a task does not authorize merge.
6. Only after explicit approval, squash merge without bypassing protection. Verify main CI and Pages, close/confirm the issue and Project, synchronize main and delete only proven-integrated task branches. Reopen failed deliveries and fix through a new branch/PR.

The main agent coordinates and exclusively owns Git, GitHub writes and shared dependency installation. Delegate conditionally: use `laracloak-work-tracker` for ambiguous scope or several deliverables; `laracloak-documentation-maintainer` for substantial documentation work; `laracloak-quality-review` for features, refactors, UI and workflow changes; and the dependency/proxy reviewer whenever their specialist scope applies. Small tasks need not spawn agents. Give each delegate its role file, raw evidence, explicit file ownership and side-effect limits. Do not have concurrent agents edit the same files or mutate shared Git/dependencies.

Agent profiles inherit models and permissions. Read-only reviewer instructions are behavioral boundaries in Codex, not a separate sandbox. Do not change global configuration, credentials or permission policy to make a task proceed.
