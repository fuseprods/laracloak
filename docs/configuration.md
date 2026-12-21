# Configuration

Laracloak reads installation settings from the root `.env` file. Keep this file private and out of version control; `.env.example` contains non-secret starting values.

## Environment

- `APP_NAME` and `APP_URL` identify the installation and its public URL.
- `APP_ENV=production` and `APP_DEBUG=false` are appropriate for a live deployment. Serve it over HTTPS and set `SESSION_SECURE_COOKIE=true`.
- For a new local installation, `composer setup` calls Artisan's `key:generate` to set `APP_KEY`. The web installer handles its own key. Keep a restricted backup of the key to decrypt saved destinations and credentials. Do not regenerate it on an existing installation without a migration plan for encrypted data.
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

In **My Profile**, select **Dark**, **Light** or **Glass**, preview the result and choose **Save Theme**. This changes only your own theme.

## Updating your account

In **My Profile**, you can change your name or language and select **Save Account** without entering a password. To change your email or password, enter your **Current Password** first. For a password change, also enter the new password twice.

If confirmation fails, none of the changes are saved. Enter the passwords again before retrying. After five failed attempts, wait one minute. You can still update your name or language if you leave your email unchanged and the password fields empty.

Administrators must also confirm their current password when changing their own email or password under **Users**. They can still reset another user's password without knowing it.

## Sessions after a password change

When you change your password in **My Profile**, only your current session stays signed in. Previous **Remember me** selections expire. If an administrator resets your password, sign in again on every device.

After an upgrade, older sessions that cannot be verified may also require a fresh sign-in.

## Upstream connections

Saved destination URLs and credential values are encrypted with the application key. See the [upstream proxy guide](./upstream_proxy.md) for connection security and private-network configuration.

After changing cached environment settings, clear the configuration cache with `php artisan config:clear` and rebuild it according to your deployment process. Clear application cache only when necessary: `php artisan cache:clear` uses the configured cache store.
