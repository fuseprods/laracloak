# Configuration

Laracloak reads installation settings from the root `.env` file. Keep this file private and out of version control; `.env.example` contains non-secret starting values.

## Environment

- `APP_NAME` and `APP_URL` identify the installation and its public URL.
- `APP_ENV=production` and `APP_DEBUG=false` are appropriate for a live deployment. Serve it over HTTPS and set `SESSION_SECURE_COOKIE=true`.
- `APP_KEY` is generated with `php artisan key:generate`. Keep a restricted backup: it is needed to decrypt saved destinations and credentials. Do not regenerate it on an existing installation without a migration plan for encrypted data.
- `APP_LOCALE` and `APP_FALLBACK_LOCALE` set application defaults. Authenticated users can save their own language in **My Profile**.

## Database

The supplied `.env.example` uses the MySQL driver. The verified application test profiles use MySQL and MariaDB; see [Testing and CI/CD](./testing.md) for the matrix and isolated test-database safeguards.

Create a database and an account with permissions on that database, then set the connection values in your private `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laracloak
DB_USERNAME=your_database_user
DB_PASSWORD=your_database_password
```

The default session, cache and queue drivers use the database. Run migrations after configuring the connection; otherwise features such as login may fail before the application can load. See [Quick Start](./getting_started.md) for first-time setup.

![Profile appearance](./assets/screenshots/profile-en.png)

## User appearance

Each authenticated user can open **My Profile**, select **Dark**, **Light** or **Glass**, preview the result and choose **Save Theme**. The choice is saved for that user, not as a global administrative setting. The same profile lets the user update their language.

## Sessions after a password change

When you change your password in **My Profile**, only your current session stays signed in. Previous **Remember me** selections expire. If an administrator resets your password, sign in again on every device.

After an upgrade, older sessions that cannot be verified may also require a fresh sign-in.

## Upstream connections

Saved destination URLs and credential values are encrypted with the application key. See the [upstream proxy guide](./upstream_proxy.md) for connection security and private-network configuration.

After changing cached environment settings, clear the configuration cache with `php artisan config:clear` and rebuild it according to your deployment process. Clear application cache only when necessary: `php artisan cache:clear` uses the configured cache store.
