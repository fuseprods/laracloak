# Creating pages

Laracloak provides [forms](./forms.md) for submitting data to an upstream and [dashboards](./dashboards.md) for displaying upstream data. Both use the same page model, slug and permission system.


![Create a form](./assets/screenshots/form-editor-en.png)

## Create and publish

1. Sign in as an administrator or editor and open **Forms** or **Dashboards** in the panel. Choose **Create**.
2. Enter the destination URL and method: forms use POST; dashboards support GET or POST. Select a credential if needed. An editor can use their own personal credential, or a shared credential delegated to them for that destination and method. See [Upstream Proxy](./upstream_proxy.md).
3. Run a connection test using a safe endpoint; it sends a real request. Configure fields or widgets with the [visual editor](./page_editor.md) or Advanced JSON.
4. Set the slug and choose whether to publish. Administrators can assign categories and, after creating the page, configure individual or group permissions on its edit screen. Editors who create a page receive view and edit permissions for it.
5. Save and test the published page as an authorized user at `/front/{slug}`.

The frontend requires authentication, publication and view permission. An unpublished page returns 404 even to administrators and editors; authorized editors can still manage it in the panel. Permission may come from the page itself or its categories; editing implies viewing. Consult [User Roles & Permissions](./user_roles.md) for details.

Connection tests can reveal a response schema for the editor. Configured response filters remove matching keys recursively; never assume a test response contains no sensitive information. A page using a personal credential can be executed by users authorized to view that page, while the credential itself remains owned by its creator.
