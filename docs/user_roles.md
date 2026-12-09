# User roles and permissions

Laracloak separates a user's role from access to individual pages. Administrators manage the application; editors create and maintain pages; users consume the pages made available to them. All three can update their profile and theme.

| Role | Capabilities |
| --- | --- |
| Administrator | Manage users, groups, categories, shared credentials and editor delegations; create and edit pages; see recent audit entries. Administrators have access to all pages, subject to publication when opening them in the frontend. |
| Editor | Access the staff panel, create forms and dashboards, and edit pages for which they have edit permission. They can create and manage their own personal credentials, or use a shared credential specifically delegated to them. |
| User | Open and run published pages for which they have view permission; manage their own profile. |

Non-administrators have no page access until a permission is granted. Panel access is based on role, not group membership. Accessing a draft through its public-facing URL returns a 404, including for administrators.

## Page and category permissions

An administrator can grant **View** and **Edit** on individual pages or categories, either directly to a user or through groups. A category permission applies to pages in that category. Permissions from direct grants and all group memberships are combined: a matching grant is sufficient. The permissions forms grant View when Edit is selected.

View permits opening and using a published form or dashboard. Editing configuration additionally requires the administrator or editor role and edit access. A user with the ordinary `user` role does not gain access to the staff editor merely from an edit grant. A page may be placed in multiple categories; access through any granted category is sufficient.

For example, grant the Support group View on the Internal Tools category and add a user to that group. That user can open its published pages without separate grants on each page. Review access when moving a page to a category or changing group membership.


![User permission settings](./assets/screenshots/permissions-en.png)

The screen currently labels direct permissions as overriding groups; effective access combines grants from both sources, as described above.

## Credentials and auditing

Page view permission is independent of permission to manage a credential. For example, an editor can connect their personal credential to a page they can edit, and everyone with view access to that published page can run the integration without seeing its secret. Shared credentials can be delegated for an editor, destination and method. See [Upstream proxy](./upstream_proxy.md) for ownership, revocation and runtime restrictions.

Administrators can review recent configuration audit entries on the panel. Assign only the access needed and review group, category and page grants together.
