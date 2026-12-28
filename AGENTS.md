# Laracloak contributor instructions

Laracloak renders forms and dashboards in Blade and proxies authenticated requests to configured automation services.

- Prefer Laravel's native commands, APIs and conventions whenever they cover the task. Use a custom implementation only when Laravel cannot meet the requirement or the user explicitly requests a different approach. Explain the exception and verify compatibility with the locked framework version so upgrades and audits remain straightforward.
- Start at `routes/web.php` for staff and frontend routes. `PagePolicy` and polymorphic page and category permissions determine access. Forms and dashboards share the `Page` model.
- `UpstreamService` owns outbound HTTP and credentials. Keep upstream URLs, secrets, raw errors and payloads out of logs, fixtures and user-facing errors. Use deterministic DNS and HTTP fakes for tests.
- `resources/js/front.js` and `resources/js/dashboard-widgets.js` handle form responses and dashboard widgets. Treat upstream values as data and render text with DOM APIs. Exercise both frontend rendering and the normal Laravel routes when changing the response contract.
- Install from lockfiles with `composer install` and `npm ci`. Run the MySQL/MariaDB profile described in `docs/testing.md`, `npm run build` and `npm run docs:build`. Use `npm.cmd` in PowerShell. Database resets require an explicit isolated `*_test` target. Use `php scripts/test-shared-mysql.php` only when verification against the existing development database is authorized. Keep credentials, traces and database snapshots out of Git.
- Maintain parallel guides in `docs/` and `docs/es/` for changed user-facing behavior.

## Skills and review

The only automated delivery exception is the scheduled GitHub workflow for verified, signed Dependabot patch/minor updates described in `docs/contributing.md`. The PR and full CI replace the issue, Project, local evidence and per-SHA user approval only in that workflow. Both protected checks, seven full days, clean audits and a fresh SHA check remain mandatory. Agents and human coordinators follow the manual process below.

- For every repository-changing task, start with `laracloak-delivery-workflow`. Before implementation, create/reuse an issue and verify it is classified in the repository-linked Project. Read-only questions need no issue. If GitHub is unavailable, investigate and wait before editing.
- Use `laracloak-github-workflow` for tracking, branches, PRs and delivery; `laracloak-validation` for final-SHA local evidence and GitHub checks; `laracloak-documentation-workflow` for documentation impact and EN/ES parity. See `docs/contributing.md` and `.github/laracloak-workflow.json`.
- Use `laracloak-proxy-security` for proxy, credential and authorization changes.
- Use `laracloak-page-workflow` for forms, dashboards, editor and widget changes.
- Use `laracloak-dependency-maintenance` for upgrades, advisories and GitHub Actions.
- Canonical skills live in `.agents/skills/`, role instructions in `.agents/roles/`. Keep `.claude/skills/`, `.codex/agents/` and `.claude/agents/` adapters aligned. The coordinator exclusively owns Git, GitHub writes, shared dependency installation and integration. Profiles inherit the parent model and permissions; do not change global configuration or approval policy.
- Delegate conditionally: work-tracker for ambiguous scope or several deliverables; documentation-maintainer for substantial assigned documentation work; quality-review for features, refactors, UI and workflow changes; proxy-review for changed authorization, credentials or upstream boundaries; dependency-review for dependencies, runtimes or Actions. Small tasks can remain with the coordinator. Reviewers are read-only; the documentation agent may edit only assigned guides. Pass role instructions explicitly when the client cannot load native profiles. Do not have agents edit overlapping files or mutate shared Git/dependencies.
- Work on `<type>/<issue>-<slug>` branches (preserve authentic Dependabot branches). Require relevant local tests AND successful GitHub `Quality gate` and `Work traceability`. Request explicit user approval for the concrete PR and validated head SHA before squash merge; a changed SHA requires renewed approval. Never bypass branch protection. Verify main CI/Pages before final closure and proven-integrated branch cleanup; reopen failures and fix via a new branch/PR.
