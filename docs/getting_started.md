# Quick Start Guide

Welcome to **Laracloak**, the platform for building secure interfaces over external automation services.

## 📋 Prerequisites

Ensure you have the following components installed on your server or local environment:

- **PHP 8.4 or 8.5** (with extensions: bcmath, curl, openssl, mbstring, xml, zip, sqlite3)
- **Composer** (PHP dependency manager)
- **Node.js 24 LTS and npm** (To compile static assets)
- **Web Server**: Apache, Nginx, or Laragon (recommended on Windows)
- **Database**: MySQL/MariaDB (Recommended for production), or SQLite

## 🚀 Step-by-Step Installation

### 1. Clone the repository
```bash
git clone https://github.com/fuseprods/laracloak.git laracloak
cd laracloak
```

### 2. Install dependencies
Use Composer for the backend and NPM for the frontend:
```bash
composer install
npm ci
npm run build
```

### 3. Configure the environment
Copy the example file and generate the encryption key:
```bash
cp .env.example .env
php artisan key:generate
```

### 4. Prepare the Database

Set `INITIAL_ADMIN_EMAIL` and a unique `INITIAL_ADMIN_PASSWORD` of 16 to 72 bytes before first-run seeding. An existing administrator is preserved on subsequent runs.
> [!TIP]
> **Recommendation**: For production environments, we highly recommend using **MySQL 8.0+** or **MariaDB**. SQLite is excellent for testing or small local instances.

#### Option A: MySQL / MariaDB (Recommended)
1. Create a blank database (e.g., `laracloak`).
2. Update your `.env` file with your credentials:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=laracloak
   DB_USERNAME=your_username
   DB_PASSWORD=your_password
   ```
3. Run migrations and initial data (seeders):
   ```bash
   php artisan migrate --seed
   ```

#### Option B: SQLite
1. Ensure your `.env` is set to SQLite: `DB_CONNECTION=sqlite`.
2. Create the database file:
   - **Windows**: `type nul > database/database.sqlite`
   - **Linux/Mac**: `touch database/database.sqlite`
3. Run migrations: `php artisan migrate --seed`

### 5. Start the application
If you are using the built-in PHP server:
```bash
php artisan serve
```

Sign in with the email and password configured for the first administrator.

![Placeholder: Login screen screenshot](./assets/login_screen.png)

## Optional web installer

For a new installation, prepare an empty MySQL or MariaDB schema, install the locked dependencies and build the frontend. The web server must serve `public/` over HTTPS. On the server, generate 32 random bytes as 64 lowercase hexadecimal characters and save them in `storage/app/private/install.key`. Limit read access to the operator and PHP process.

Open `/lc-install.php` and enter the token in the form within 30 minutes. Test the connection and then enter the initial administrator details. The installer uses the project's migrations and seeder. Once setup completes, the token expires and the installer closes. If a failure leaves tables behind, inspect the schema before retrying with an empty one.

## 🌐 Shared Hosting Installation

If you are installing Laracloak on a shared hosting (cPanel, Plesk, etc.), it is essential to correctly configure the **Document Root**.

### 1. Configure Document Root
Most shared hostings point to a folder named `public_html`, `www`, or `httpdocs`. Laravel requires the web server to point to the `/public` folder of the project for security.

**Recommended Option:**
Change your domain or subdomain configuration in the control panel so that the **Document Root** is `public` (e.g., `/home/user/laracloak/public`).

### 2. Methods if you cannot change the Root
If your hosting does not allow changing the Document Root, you can use one of these methods (ordered from most to least recommended):

#### Option A: Symbolic Link (Symlink)
If you have SSH access, you can rename your `public_html` folder (after backing it up) and create a symbolic link pointing to Laracloak's `public` folder:

```bash
ln -s /home/user/laracloak/public /home/user/public_html
```

#### Option B: Rename `public` folder to `public_html`
You can physically rename the `public` folder to `public_html` and tell Laravel to use this new path. To do this, edit the `bootstrap/app.php` file as follows:

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(...)
    ->withMiddleware(...)
    ->withExceptions(...)
    // Add this line:
    ->usePublicPath(realpath(base_path('../public_html'))) 
    ->create();
```


---

## 🛠️ Next Steps
1.  [Configure Credentials](upstream_proxy.md) for your upstream services (n8n, APIs).
2.  [Create your first Page](creating_pages.md) (Form or Dashboard).
3.  Organize your users by [Groups and Categories](user_roles.md).
