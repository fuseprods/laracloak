# Laracloak contributor instructions

Laracloak renders forms and dashboards in Blade and proxies authenticated requests to configured automation services.

- Start at `routes/web.php` for staff and frontend routes. `PagePolicy` and polymorphic page and category permissions determine access. Forms and dashboards share the `Page` model.
- `UpstreamService` owns outbound HTTP and credentials. Keep upstream URLs, secrets, raw errors and payloads out of logs, fixtures and user-facing errors. Use deterministic DNS and HTTP fakes for tests.
- `resources/js/front.js` and `resources/js/dashboard-widgets.js` handle form responses and dashboard widgets. Treat upstream values as data and render text with DOM APIs. Exercise both frontend rendering and the normal Laravel routes when changing the response contract.
- Install from lockfiles with `composer install` and `npm ci`. Run the MySQL/MariaDB profile described in `docs/testing.md`, `npm run build` and `npm run docs:build`. Use `npm.cmd` in PowerShell. Database resets require an explicit isolated `*_test` target. Use `php scripts/test-shared-mysql.php` only when verification against the existing development database is authorized. Keep credentials, traces and database snapshots out of Git.
- Maintain parallel guides in `docs/` and `docs/es/` for changed user-facing behavior.

## Skills and review

- Use `laracloak-proxy-security` for proxy, credential and authorization changes.
- Use `laracloak-page-workflow` for forms, dashboards, editor and widget changes.
- Use `laracloak-dependency-maintenance` for upgrades, advisories and GitHub Actions.
- Canonical skills live in `.agents/skills/`. Keep the `.claude/skills/` adapters aligned when names or descriptions change. Review profiles in `.codex/agents/` and `.claude/agents/` are available on request. The main agent owns implementation and verification.
