# Quick start

Laracloak provides authenticated forms and dashboards connected to external automation services. The following steps describe a new installation using MySQL or MariaDB.

## Prerequisites

- PHP 8.4 or 8.5 with the extensions required by the locked Composer dependencies, including `curl` and `pdo_mysql`. Run `composer check-platform-reqs` after installation to check the actual platform.
- Composer, Node.js 24 and npm. The pinned Node version is in `.node-version`.
- An empty MySQL or MariaDB database and a database user with permissions on that database.
- A web server configured to serve the project's `public/` directory. Laragon is an option on Windows.

## Install from the command line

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

For a new web installation, use only the three dependency and build commands above. Skip `composer setup` so the web installer can create its own `.env`. Prepare an empty MySQL or MariaDB schema. The web server must serve `public/` over HTTPS, and PHP must detect the request as HTTPS. There must be no existing `.env`, `storage/installed.lock` or cached configuration file.

Generate 32 random bytes as 64 lowercase hexadecimal characters on the server and save them in `storage/app/private/install.key`. Restrict access to the operator and PHP process. Open `/lc-install.php` and enter the token within 30 minutes. Test the connection and provide the public HTTPS URL and first administrator details. The installer uses the project's migrations and seeder, creates the environment file and closes after success. If a failure leaves tables behind, inspect the schema before retrying with an empty one.

## Shared hosting

Point the domain or subdomain document root at the project's `public/` directory, for example `/home/user/laracloak/public`. If your host cannot configure this, consult its documentation about pointing a domain to that directory, including whether symbolic links are supported. Keep the rest of the project outside the publicly served directory.

## Next steps

1. Configure [upstream connections and credentials](./upstream_proxy.md).
2. [Create a page](./creating_pages.md) for a form or dashboard.
3. Review [users, groups and permissions](./user_roles.md).
