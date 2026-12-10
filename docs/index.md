---
layout: home

hero:
  name: "Laracloak"
  text: "Secure Proxy & Dynamic Interface"
  tagline: Discover a simple and secure way to connect your tools without exposing infrastructure. Control access to pages connected to n8n, Make, and external APIs.
  actions:
    - theme: brand
      text: Quick Start
      link: /getting_started
    - theme: alt
      text: View on GitHub
      link: https://github.com/fuseprods/laracloak
  image:
    src: /laracloak-shield.webp
    alt: Laracloak shield

features:
  - title: Security without secrets 🛡️
    details: Receive and send data without ever exposing the real location of your servers. Laracloak acts as an invisibility layer using a "Default Deny" security model.
  - title: Total Simplicity ✨
    details: Your users interact with a friendly interface (Dashboards & Forms), while the system handles the complex part on the server.
  - title: Open Learning 🎨
    details: As an Open Source project, Laracloak is designed for you to explore how secure proxies and dynamic interfaces work.
---

## Take a look inside

Select a screenshot to enlarge it. Select the image again, click outside it, or press Escape to close it.

### 📊 Real-time Dashboards
Visualize upstream data from n8n or Make with a configurable refresh interval.

![Laracloak Dashboard Screenshot](assets/dashboard-current-en.png)

### 📝 Interactive Forms
Create secure input forms that validate and forward submitted data to your automation webhooks.

![Example of a published Laracloak form](assets/form-current-en.png)

---

## 📚 Documentation Sections

- **[Quick Start Guide](getting_started.md)**: Installation, prerequisites, and initial access.
- **[Configuration](configuration.md)**: Environment variables, database, and theme customization.
- **[Roles and Permissions](user_roles.md)**: Understanding the "Default Deny" model and group management.
- **[Upstream Proxy](upstream_proxy.md)**: How security, credentials, and sanitization work.
- **[General Page Guide](creating_pages.md)**: The page model in Laracloak.
- **[Dynamic Forms](forms.md)**: Detailed guide and configuration examples for output forms.
- **[Dashboards](dashboards.md)**: Detailed guide and examples for input data visualization.
- **[Design System](design_system.md)**: Visual identity and CSS tokens.
- **[🔐 JWT Authentication](jwt_usage.md)**: Configuring Upstreams with JWT generation.

---

## ⚡ Useful Links
- [GitHub Repository](https://github.com/fuseprods/laracloak)
- [MIT License](https://github.com/fuseprods/laracloak/blob/main/LICENSE)
