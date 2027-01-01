# Laracloak

<p align="center">
  <img src="public/laracloak.png" width="120" alt="Laracloak Logo" onerror="this.src='https://via.placeholder.com/120?text=🛡️'">
</p>

<p align="center">
  <strong>Open Source Secure Proxy for Automations</strong>
</p>

<p align="center">
  <a href="https://opensource.org/licenses/MIT"><img src="https://img.shields.io/badge/License-MIT-green.svg" alt="MIT License"></a>
  <a href="#"><img src="https://img.shields.io/badge/PHP-8.4+-blue.svg" alt="PHP 8.4+"></a>
  <a href="#"><img src="https://img.shields.io/badge/Laravel-13-red.svg" alt="Laravel 13"></a>
</p>

---

## 🚀 Description

Laracloak is an **open source** platform built with **Laravel** that acts as a secure "front office" and an "opaque proxy" for external instances (n8n, Make, APIs, etc.). Its goal is to enable interaction with automation flows **without exposing upstream infrastructure** to end users. It has been developed with Google Antigravity and different models (Gemini, Claude...) so it’s possible that there are inconsistencies in the code and some critical security flaws. **This is a project under development and not recommended for production environments.**

### Key Features
- **Endpoint Opacity**: No endpoint details (URLs, headers, internal errors) are visible in the browser or network logs.
- **"Default Deny" Authorization**: Granular permission system at page, category, and group level.
- **Dynamic Rendering**: Interfaces generated from JSON configurations managed from the admin panel.
- **Response Sanitization**: Automatic filtering of sensitive keys in responses.
- **Visual Customization**: Built-in themes (Dark, Light, Glassmorphism) selectable by the user.

---

## 🏗️ Architecture and Data Flow

The system is based on a layered model to ensure maximum security:

1. **Presentation Layer (Blade)**: The user interacts with a pure Laravel interface.
2. **Proxy Layer (FrontController)**: Validates permissions and forwards requests to the upstream service.
3. **Integration Layer (UpstreamService)**: Manages secure communication with the endpoint using encrypted credentials.
4. **Upstream**: Executes the process logic and returns results that are sanitized before reaching the user.

---

## 👥 Roles and Features

### 🔐 Administrator
* **User Management**: Create, edit, and delete user accounts.
* **Permission Matrix**: Assign "View" or "Edit" access individually or via **Groups**.
* **Category Organization**: Group pages to simplify bulk permission management.
* **Credential Management**: Configure access tokens and credentials for upstream services in encrypted form.
* **Audit Logs**: History of administrative changes.

### 📝 Editor
* **Page Management**: Create friendly slugs for the front-end.
* **JSON Configuration**: Define the page structure and data mapping between the front-end and the endpoint.
* **Publishing**: Control the visibility of proxy tools.

### 👤 End User
* **Personalized Dashboard**: Access only the pages they have been authorized for.
* **Secure Interaction**: Use forms and data viewers without risking infrastructure exposure.
* **Profile and Themes**: Customize the visual experience via theme selectors.

---

## 🛡️ Permissions System

The system uses **polymorphic** relationships to allow full flexibility:
- **User -> Page**: Direct permission.
- **User -> Group -> Page**: Inherited permission through group membership.
- **User -> Category**: Access to all pages within that category.
- **User -> Group -> Category**: Combination of the above.

---

## 🛠️ Installation and Setup

For a **new shared-hosting site**, follow the [ZIP installer guide](docs/getting_started.md#shared-hosting). Extract the prepared package in an empty directory. Never extract it over an existing installation. The GitHub source archive does not contain the production dependencies or built frontend.

1. For a **new local installation**, clone the repository and run `composer setup` from its root. This checks the environment, installs PHP dependencies, creates `.env` from `.env.example`, runs `php artisan key:generate`, installs npm dependencies and builds the frontend. It runs no migrations.
2. Configure an empty MySQL or MariaDB database in `.env`. Set `INITIAL_ADMIN_EMAIL` and a unique `INITIAL_ADMIN_PASSWORD` of 16 to 72 bytes.
3. Confirm the target database is empty, then run `php artisan migrate --seed`.

For **existing installations**, keep the original `.env` and `APP_KEY`. Run `composer install`, `npm ci` and `npm run build`. See the [quick start](docs/getting_started.md) for recovery after an interrupted installation and the separate web installer.

---

## Contributing

See [AGENTS.md](AGENTS.md) for repository workflows, checks and agent setup. Use `npm.cmd` from PowerShell and the Node version recorded in `.node-version`.

See [Testing & CI/CD](docs/testing.md) ([Español](docs/es/testing.md)) for the MySQL/MariaDB profiles, browser checks and screenshot review process. Follow planned work in the public [Laracloak Project](https://github.com/users/fuseprods/projects/4), also linked from this repository's Projects tab.

---

## 📝 To-Do

- **Looking for ideas**: Please, open an issue and share your ideas.  

---

## 📄 License
This project is open source software under the [MIT](https://opensource.org/licenses/MIT) license.

The browser bundles include Apache ECharts and Tom Select under Apache 2.0. Their notices are included in [public/notices](public/notices). The landing page artwork is identified separately by the website copyright.
