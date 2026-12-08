---
name: laracloak-proxy-security
description: Review or harden Laracloak upstream requests, credentials, response handling, page authorization and security controls.
---

For repository changes, enter through `laracloak-delivery-workflow` before implementation. Read-only reviews need no new task.


Trace the live route through the frontend or the panel diagnostic and then `UpstreamService`. Compare save, test and runtime destination checks. Verify transport settings and credential delegation separately from permission to execute a published page. Follow responses through `resources/js/front.js` and check error and audit data.

Use Laravel HTTP fakes, a deterministic resolver and inert data for regression tests. Report the affected flow, code location, impact, proposed fix and test evidence.
