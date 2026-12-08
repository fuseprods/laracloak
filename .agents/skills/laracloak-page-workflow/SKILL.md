---
name: laracloak-page-workflow
description: Change Laracloak forms, dashboards, the page builder, widgets or their shared configuration.
---

For repository changes, enter through `laracloak-delivery-workflow` before implementation. Read-only reviews need no new task.


Start at `routes/web.php`. Forms and dashboards use distinct panel controllers with a common `Page` model and frontend. Read the matching Blade templates and `resources/js/panel/page-builder.js` before changing stored configuration.

Check create, edit and frontend rendering against existing and new configs. Preserve category and page permissions, the JSON editor round trip and widget input shapes. Update the English and Spanish guides when behavior changes.
