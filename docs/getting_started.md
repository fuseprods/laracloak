# Quick start

Laracloak provides authenticated forms and dashboards connected to external automation services. The following steps describe a new installation using MySQL or MariaDB.

## Prerequisites

- PHP 8.4 or 8.5 with the extensions required by the locked Composer dependencies, including `curl` and `pdo_mysql`. Run `composer check-platform-reqs` after installation to check the actual platform.
- Composer, Node.js 24 and npm. The pinned Node version is in `.node-version`.
- An empty MySQL or MariaDB database and a database user with permissions on that database.
- A web server configured to serve the project's `public/` directory. Laragon is an option on Windows.

## Install from the command line

1. Clone the repository and install dependencies from the lockfiles:

   ```sh
   git clone https://github.com/fuseprods/laracloak.git laracloak
   cd laracloak
   composer install
   npm ci
   npm run build
   ```

2. Copy `.env.example` to `.env` (`cp .env.example .env` on Unix-like systems; `Copy-Item .env.example .env` in PowerShell). Configure the database values shown in [Configuration](./configuration.md). Generate the encryption key for this new installation:

   ```sh
   php artisan key:generate
   ```

3. Before the first seed, set `INITIAL_ADMIN_EMAIL` and a unique `INITIAL_ADMIN_PASSWORD` of 16–72 bytes in `.env`. Run the migrations and seed the initial data:

   ```sh
   php artisan migrate --seed
   ```

   The seeder preserves an existing administrator; rerunning it does not reset that account's password. Protect `.env` and avoid sharing its contents.

4. For local development, start `php artisan serve` and open the URL it reports. Sign in with the initial administrator email and password. For a live deployment, configure HTTPS and the production settings in [Configuration](./configuration.md).


![Login screen](./assets/screenshots/login-en.png)

## Optional web installer

For a new installation, prepare an empty MySQL or MariaDB schema, install the locked dependencies and build the frontend. The web server must serve `public/` over HTTPS, and PHP must detect the request as HTTPS. There must be no existing `.env`, `storage/installed.lock` or cached configuration file.

Generate 32 random bytes as 64 lowercase hexadecimal characters on the server and save them in `storage/app/private/install.key`. Restrict access to the operator and PHP process. Open `/lc-install.php` and enter the token within 30 minutes. Test the connection and provide the public HTTPS URL and first administrator details. The installer uses the project's migrations and seeder, creates the environment file and closes after success. If a failure leaves tables behind, inspect the schema before retrying with an empty one.

## Shared hosting

Point the domain or subdomain document root at the project's `public/` directory, for example `/home/user/laracloak/public`. If your host cannot configure this, consult its documentation about pointing a domain to that directory, including whether symbolic links are supported. Keep the rest of the project outside the publicly served directory.

## Next steps

1. Configure [upstream connections and credentials](./upstream_proxy.md).
2. [Create a page](./creating_pages.md) for a form or dashboard.
3. Review [users, groups and permissions](./user_roles.md).
