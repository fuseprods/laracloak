# Quick start

Laracloak provides authenticated forms and dashboards connected to external automation services. The following steps describe a new installation using MySQL or MariaDB.

## Prerequisites

- PHP 8.4 (at least 8.4.1) or 8.5 with the extensions required by the locked Composer dependencies, including `curl` and `pdo_mysql`.
- An empty MySQL or MariaDB database and a database user with permissions on that database.

## Shared hosting

Use the prepared `laracloak.zip` **only for a new installation**. You need HTTPS that PHP can detect and a hosting file manager that extracts ZIP files, including hidden files. The package includes PHP dependencies and compiled assets. You can install it without shell access, Composer, Node.js or a PHP ZIP extension on the host.

::: warning Choose an empty directory
The file manager can overwrite existing files before the wizard can check anything. Never extract the ZIP over an installation. If the domain already serves another site, create an empty subfolder such as `laracloak/`. Keep other visitors out during setup. The temporary `installation/` directory contains executable PHP code even before you provide credentials.
:::

1. In your hosting panel, locate the directory served by the domain or subdomain. In the chosen destination, extract the ZIP and delete the uploaded archive. Check that `index.php`, `lc-install.php`, `.htaccess` and `installation/` are side by side.
2. Visit the destination over HTTPS, for example `https://example.com/laracloak/`. You can also open `lc-install.php` there. Choose English or Spanish. Within 30 minutes, create an empty file with the exact name shown by the wizard next to `lc-install.php` to prove you control that directory.
3. Check the diagnostics and confirm the private location. The wizard moves `installation/` outside the domain's document root and renames it to `laracloak-` followed by 32 random hexadecimal characters. Public files stay in place. If needed, create a private container alongside the document root in the file manager and enter its folder name. Check that no other domain serves that location.
4. Test the connection to the dedicated empty database. Confirm the full HTTPS URL, including any subfolder, and supply the first administrator's email and a unique password of 16–72 bytes.
5. After setup, sign in and check that the panel loads with its styles and scripts. Check that the installer is closed and remove any remaining `lc-install.php` and ZIP. Keep a restricted backup of the private directory, including `.env`, its `APP_KEY` and the installation record with the version, mode and paths.

Keep both `lc-site.php` and `.lc-installed` in the public directory and back them up with the private folder. The first file locates the application. The second keeps setup closed if the first goes missing. Restore missing files from the same backup. The wizard cannot detect a previous installation if all its local records are lost and you supply a different empty database.

### If the host restricts access

Ask the provider to allow PHP to access a private directory outside the web root. As a last resort, the wizard offers a protected directory inside the installation's public directory. This requires explicit consent and JavaScript. The browser must confirm that requests for the protected test files return HTTP 403. Stop if the checks fail. A random name alone cannot protect the files. A successful check covers only the tested site at that moment. Changes to server rules or other domains serving the same files can expose secrets.

### If setup stops

If the move stopped before configuration, reopen the wizard and verify control again to resume. Once `.env` exists or migrations have started, preserve all files, keys, installation markers and database contents. Have the administrator inspect the schema and the installation state before recovery. Never remove safeguards to force a second installation. Keep credentials and raw logs out of support requests.

### Building the installer locally

From a clean checkout of the intended revision, run `python scripts/package_installer.py` on the build machine with Git, PHP, Composer, Node.js (see `.node-version`) and npm. Use the resulting `dist/laracloak.zip`. GitHub's source ZIP does not include the prepared installer.

## Install from the command line

For a source installation, use Composer, Node.js 24 and npm. The pinned Node version is in `.node-version`. Serve only the project's `public/` directory. Laragon is an option on Windows. After installing dependencies, run `composer check-platform-reqs` to verify the PHP environment.

1. For a **new local installation**, clone the repository and run the first-time setup.

   ```sh
   git clone https://github.com/fuseprods/laracloak.git laracloak
   cd laracloak
   composer setup
   ```

   Composer checks the environment, installs the locked PHP dependencies and creates `.env` from `.env.example` only if the destination is still absent. It then runs `php artisan key:generate`, installs the locked npm dependencies and builds the frontend. It does not check the database, run migrations or create an administrator.

   Do not edit or replace `.env` during setup. If another tool restores an existing file between creation and key generation, Artisan could overwrite its key.

2. In `.env`, configure a dedicated **empty** MySQL or MariaDB database using [Configuration](./configuration.md). Check the server and database name before continuing. Keep a restricted backup of the generated key.

3. Set `INITIAL_ADMIN_EMAIL` and a unique `INITIAL_ADMIN_PASSWORD` of 16–72 bytes in `.env`. Once you have confirmed the target is empty, run the migrations and seed the initial data.

   ```sh
   php artisan migrate --seed
   ```

   The seeder preserves an existing administrator; rerunning it does not reset that account's password. Protect `.env` and avoid sharing its contents.

4. For local development, start `php artisan serve` and open the URL it reports. Sign in with the initial administrator email and password. For a live deployment, configure HTTPS and the production settings in [Configuration](./configuration.md).


![Login screen](./assets/screenshots/login-en.png)

## Existing installations and interrupted setup

These instructions apply to installations from source. For the ZIP installer, see [If setup stops](#if-setup-stops).

`composer setup` is for local use only. It stops before installing dependencies if it finds `.env` (even empty), `.env.local`, an installation marker, a web installer token, cached configuration or external settings for the application key, configuration cache or database connection. Never delete these safeguards to retry. If the original environment is missing, restore it and its key from backup before using existing data.

If PHP dependencies failed to install on a fresh checkout and no `.env` was created, fix the cause and retry `composer setup`.

If setup stopped after creating `.env`, check `APP_KEY`. Keep any existing key. Only if this is a new installation with no existing data or external key and `.env` is a complete copy of `.env.example` with an empty `APP_KEY`, run `php artisan key:generate` once.

For routine dependency installation or to finish an interrupted build, keep `.env` and run the following from the project root. Use `npm.cmd` in PowerShell.

```sh
composer install
npm ci
npm run build
```

These steps do not migrate the database. For an interrupted first installation, resume at step 2 after checking the environment. If migrations already started, inspect the schema before proceeding.

## Optional web installer

For a new installation **from source**, use only the three dependency and build commands above. Skip `composer setup` so the web installer can create its own `.env`. Prepare an empty MySQL or MariaDB schema. The web server must serve `public/` over HTTPS, and PHP must detect the request as HTTPS. There must be no existing `.env`, `storage/installed.lock` or cached configuration file.

Generate 32 random bytes as 64 lowercase hexadecimal characters on the server and save them in `storage/app/private/install.key`. Restrict access to the operator and PHP process. Open `/lc-install.php` and enter the token within 30 minutes. Test the connection and provide the public HTTPS URL and first administrator details. The installer creates the environment file, runs the project's migrations and seeder and closes after success. If a failure leaves an environment file or tables behind, preserve them and inspect the installation before recovery.

## Next steps

1. Configure [upstream connections and credentials](./upstream_proxy.md).
2. [Create a page](./creating_pages.md) for a form or dashboard.
3. Review [users, groups and permissions](./user_roles.md).
