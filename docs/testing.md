# Testing and CI/CD

## Supported profiles

CI verifies PHP 8.4 and 8.5 with MySQL 8.4 LTS and MariaDB 11.8 LTS. SQLite is not part of this verification matrix. Install from `composer.lock` and `package-lock.json`; use the Node version in `.node-version`.

### Existing development database

Only run this profile when the database owner authorizes it. Stop concurrent writes and retain a backup:

```sh
php scripts/test-shared-mysql.php
```

The runner uses the existing `.env` without changing it. It checks every table is InnoDB, fingerprints the connection, disables migration/maintenance statements and permits writes only inside test transactions. `RefreshDatabase` rolls back fixture data. Before/after checksums must match. Auto-increment counters can advance despite rollback; interruption still disconnects and rolls back transactions. Concurrent application writes invalidate the checksum comparison.

### Disposable database

Provide a dedicated database and a user restricted to that schema through process environment variables. Do not copy production credentials into a committed configuration:

```sh
export APP_ENV=testing DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306
export DB_DATABASE=laracloak_test DB_USERNAME=laracloak_test DB_PASSWORD='local-test-password'
export LARACLOAK_TEST_MODE=isolated LARACLOAK_TEST_RESET=laracloak_test
php artisan test
```

Use `DB_CONNECTION=mariadb` for MariaDB. PowerShell uses `$env:NAME='value'` assignments. The actual configured database must end in `_test` and match `LARACLOAK_TEST_RESET` before `RefreshDatabase` can reset it. Running PHPUnit without selecting a profile fails before any schema change. Clear a configuration cache explicitly before testing. CI service databases disappear with the job.

## Browser checks

```sh
npm ci
npm run build
npx --no-install playwright install chromium firefox webkit
php scripts/test-browser-local.php --project=chromium --grep-invert @visual
```

The helper uses the development MySQL connection's privileges to provision **only** `laracloak_browser_test`, then starts Playwright with environment overrides. It leaves `.env` and the development schema unchanged. If that user cannot create/access the schema, an administrator must provision it and grant access first. Browser runs reset this dedicated schema and retain their fictional rows for inspection; the next run resets them again.

To run all browsers, omit `--project=chromium`. The touch project uses Chromium's mobile emulation. This is not a substitute for testing on physical phones. `npm run test:browser` expects the explicit isolated browser profile already configured, as in CI.

The router in `tests/Browser/` is outside `public/`. It requires `APP_ENV=browser-testing`, `LARACLOAK_BROWSER_TEST=1` and the isolated database guard. It uses real application routes, sessions, CSRF, login and policies. Only upstream HTTP and DNS are simulated. Fictional users `admin@example.test`, `editor@example.test` and `user@example.test` use the fixture-only password in `tests/Browser/prepare.php`.

Checks cover role-specific screens, published responses, bilingual empty states, dashboard schema assignment and grid proportions, form editor JSON and persistence, representative responsive themes and locales, asset failures and dialog interaction. Asset checks include HTTP errors and failed stylesheet, script, image and font requests; cancelled requests are excluded. Screenshots, traces and reports are ignored by Git. CI failure artifacts contain only isolated fixture traffic and expire after seven days.

### Visual baseline review

Ubuntu 24.04 with the pinned Playwright Chromium version owns `tests/Browser/snapshots/chromium/`. Windows captures must not replace Linux baselines.

1. Run the existing verification workflow manually on the working branch with `update_visual_baselines=true`.
2. Download `candidate-visual-baselines` and compare every image with the approved `mockups/interfaz/` composition and current intended changes.
3. Commit reviewed PNGs in the snapshot directory. Regenerate on browser/runner/font changes only after review.
4. Require the normal PR run to pass without `--update-snapshots`.

The capture run never commits screenshots or deploys documentation. Its summary check is named `Candidate baseline capture`, so it cannot satisfy the required `Quality gate`. Missing baselines fail normal CI; no automatic acceptance hides visual drift. The initial snapshots cover the Spanish landing, dark user portal and glass mobile portal. The complete historical 584-case review remains a manual reference; this suite is a maintained foundation for issue #6.

## Continuous verification and delivery

PRs run configuration/translation checks, four PHP/database combinations, application and documentation builds, full-tree Composer/npm audits, and Chromium browser/visual checks. The daily schedule and `full_browsers=true` add Firefox, WebKit and touch. `Quality gate` fails if any dependency job fails, is cancelled or is skipped. Protect `main` with this stable check after its first successful run. Merge is manual.

Only successful trusted `main` pushes or manual runs publish `docs/.vitepress/dist` to Pages, after the gate. PRs and scheduled runs cannot deploy. Laravel remains local. Build jobs have read-only repository access; only the Pages deployment receives `pages:write` and `id-token:write`.

Actions use full commit SHAs and database images use explicit versions and digests. npm direct dependencies are exact and checked against the lockfile. Dependabot waits seven days for ordinary Composer/npm/Actions updates; GitHub security updates bypass this cooldown. Record security exceptions, upstream advisories and validation evidence in the PR before accepting a younger release. The offline pin validator checks configuration consistency; it does not independently query release dates or certify absence of vulnerabilities.

## Pins reviewed on 8 December 2026

Playwright 1.65.1 was published on 13 November; `actions/upload-artifact` 7.0.2 on 7 October. Existing application dependency versions were retained and made exact. Full-tree audits reported no known advisories after installation.

The MySQL image tag `8.4.13` is pinned to a digest whose CI startup log confirms the full server identity **8.4.13.1**. Oracle identifies that update as a [critical security patch](https://dev.mysql.com/doc/relnotes/mysql/8.4/en/news-8-4-13-1.html). Its image was rebuilt on 8 December. MariaDB [11.8.10](https://mariadb.com/docs/release-notes/community-server/11.8/11.8.10) was released on 16 November with security corrections; its image was rebuilt on 2 December. These recent image rebuilds are accepted security exceptions to the image cooldown. The server releases themselves are older than seven days. These pins apply to ephemeral CI services and do not upgrade a local database server.

## Dependency maintenance

### Dependency PR review on 8 December 2026

PR #14 updates concurrently to exactly 10.0.7 (published 7 November). Its Node >=22 requirement is covered by the pinned Node 24 runtime. The development command uses the supported CLI, including named/colorized processes and `--kill-others`; the removed JavaScript API option is not used. All changed npm packages exceed the seven-day cooldown.

PR #13 selects PHPUnit 13.4.8 (19 November), compatible with PHP >=8.4.1, Laravel 13.45 and Collision 8.9.6. Its coverage dependency is locked to 14.5.2 (9 November). The initially selected 14.6.1 was published on 8 December and contains ordinary coverage fixes, so it remains outside this update under the cooldown policy. The shared runner now uses `--do-not-record-test-run-history`. Both local PHP runtimes passed 67 tests / 335 assertions, with matching checksums for all 18 development tables. Composer 2.11.3 validated the lockfile and reported no known advisories.

## Translation maintenance

Run `python scripts/validate_translations.py` and `python -m unittest discover -s scripts/tests`. Update EN/ES catalogs and the editor translation bridge together. Literal `__()` / `trans_choice()` calls are checked in active templates, controllers, services and JavaScript. Dynamic catalog keys still need render/browser review. Structured `errors.*` PHP catalogs are exercised by feature tests. Technical identifiers and user data must not be translated. The validator does not infer that every literal string is interface copy.

## UI entry points retained for follow-up

`layouts/base` loads the Vite interface bundle, which imports `panel-base.css` and `interface-icons.css`. `panel/layout` adds Tom Select on relevant management routes. Form/dashboard editors add `page-builder.css` and `page-editor.js`; published pages load `front.js`, with ECharts imported lazily.

Historical `panel/pages/create` and `edit` are not routed, but their `partials/permissions` and translation bridge still have active callers. `AssetController` retains public base/theme endpoints and authenticated builder endpoints for compatibility. Their base styles and source modules are not independent built Vite bundles. Do not remove these files or routes without a caller inventory and browser baselines. Consolidating the CSS cascade and auditing legacy entry points remain issue #9; complete keyboard, contrast, screen-reader and physical-touch auditing remains issue #10.
