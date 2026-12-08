# Design system

The approved visual reference is `mockups/interfaz/`. Its screens, styles and interactions live in `views.js`, `ui.css` and `app.js`. Compare each production screen against this composition, including the user portal, administration screens and editor.

See [Testing and CI/CD](./testing.md) for the maintained browser suite, isolated MySQL/MariaDB profiles and screenshot baseline review. Historical reviews below describe the checks performed on their recorded dates.

## Agreed design

The December 8, 2026 review records the decisions made while building and integrating the mockups.

- Keep the artistic cloak home composition, final logo and versioned images.
- Use the GitHub icon in the contribution CTA and retain the website copyright.
- Give the user portal a welcome card, application search and three columns of application cards with outline icons.
- Use dark staff navigation, header search, large headings, compact actions and shared form and table dimensions.
- Keep the dashboard test request above the response schema, grid and properties columns. Preserve drag and drop, preview and JSON round trips.
- Keep the cloak parallax 404. Use the custom 500 in production with debugging disabled.
- Use pinned asset and library versions, with the agreed one-week cooldown except justified security fixes.

## Shared implementation

`layouts.base` loads `resources/css/interface.css` and `resources/js/interface.js` through Vite. `layouts.guest` serves the landing, login, portal and published applications. `panel.layout` serves staff screens and profiles.

`interface.css` adapts the legacy `panel-base.css`. Inspect computed styles when integrating a component because legacy declarations can still affect size, colour and spacing.

| Component | Reference |
| --- | --- |
| Typography | Inter, Segoe UI, system-ui, sans-serif, 15 px base, 1.5 line height |
| Light canvas, text, border | #f7f6fb, #211b32, #e7e2ee |
| Primary action | #6635be with white text |
| Header and sidebar | 68 px and 240 px |
| Buttons | 42 px minimum, 36 px compact, .5 rem icon gap |
| Screen headings | clamp(2.15rem, 3.8vw, 3.4rem), weight 760, line height 1.04 |
| Cards | 16 px radius, subtle border and shadow |
| Inputs | 42 px minimum, 8 px radius |
| Icons | interface-icon component, 38 px tiles, 32 px in metrics and tables |

Surface, text, accent and status tokens live in `interface.css` for light, dark and glass themes. Use semantic colours for components. Illustration and navigation keep their artistic treatments.

## Screen inventory

| Production screen | Reference and adaptation |
| --- | --- |
| Guest / | Landing, versioned artwork, flow, features, enlarging screenshots, contribution and copyright |
| /login | Split login form and illustration with real authentication |
| Authenticated / | Portal, welcome card, local search and authorised application cards |
| /panel | Summary, creation links, actual metrics and administrator audit activity |
| /panel/forms and /panel/dashboards | Directories, shared typography, cells, icons, filters and compact actions |
| /panel/users, /panel/groups and /panel/categories | Administrative directories retaining actual data and actions |
| /panel/credentials | Credential directory, semantic colours, personal scope and existing delegations |
| Create and edit users, groups, categories and credentials | Shared form surfaces, fields, labels, actions and permissions |
| /panel/users/{user}/permissions | Permission sections, multiple selection and shared controls |
| Create and edit forms and dashboards | Response schema, grid, properties, request testing and preview |
| /profile | Account and appearance columns, stacked on mobile |
| /front/{slug} | Form or dashboard rendered from its actual configuration |
| HTTP errors | Agreed cloak composition |

The summary shows publication percentages and the five most recently updated pages the user can edit, using the existing permission scope. It presents four contextual indicators according to the user's role. Actual directory columns and actions may differ from the demonstration's fictional records.

Historical `panel/pages/*` templates also contain shared partials. Current editor routes enter through `forms` and `dashboards`.

## Dialogs

Gallery, search and preview dialogs use `position: fixed; inset: 0; margin: auto` to centre them. Maximum height and internal scrolling accommodate small windows.

Escape, the close button and a complete click on the outside backdrop dismiss a dialog. Starting a pointer gesture inside and finishing outside keeps it open. The delegated handler in `interface.js` covers dynamically created dialogs. The column and layout picker retains its own outside-click handler.

## Visual verification

Compare prototype and Blade in the same browser, viewport, theme, language and equivalent data. Check computed fonts, colours, icons, wrapping, dimensions, spacing and interaction states. Cover desktop and 320, 390, 768 and 1024 px windows, scrolling tables and mobile navigation.

Check geometric dialog centring, dismissal, inside clicks and pointer drags ending outside. Use fictional data in screenshots. Record pending functional differences and assess fidelity across screens.

Build checks are `npm run build` and `npm run docs:build`. Render and error tests complement browser verification.

## Verification status on December 8, 2026

The browser matrix completed 584 combinations using Blade views and fictional data. It covered 22 administrator screens, 12 editor screens and 2 user screens appropriate to their roles, in light, dark and glass themes at widths of 1440, 1024, 768, 390 and 320 px. Additional runs covered long text, empty data, validation feedback and delegations. Checks covered rendering, page overflow, JavaScript errors, Tom Select loading and role-specific navigation.

Temporary routes received their corresponding production route names to enable conditional resources. The review found and fixed actual multiple-select overflow on permission screens at 320 px. Tom Select's internal inputs regained their own dimensions.

Computed style comparisons confirmed portal typography and spacing. Summary measurements also matched the prototype's welcome header, heading, four-metric grid and metric cards. Captures of the portal, summary, directories, profile and editors were reviewed across all three themes.

Administrators see forms, dashboards, credentials and users in the summary. Editors see editable pages, personal credentials and drafts. Administrative activity uses a list with expandable target and IP details. Directories retain actual columns and actions, with filters, tables, empty states and result counts inside a shared surface. These adaptations connect the demonstration to actual application functionality.

Gallery, search, preview and layout-picker checks covered centring and outside dismissal on desktop and mobile. Gallery, search and preview additionally verified Escape, inside clicks and pointer drags from inside to outside. Editor interactions covered request testing, field drag and drop, assignment, preview, resizing and JSON editing. Published form submission completed with a simulated response and the dashboard rendered charts and accessible data tables.

Landing form and dashboard screenshots were regenerated from actual views with updated styles and fictional data. Application and documentation builds passed. The full 64-test suite passed on MySQL with 291 assertions. Transactional verification confirmed matching checksums across all 18 tables before and after the run.

Review used Chrome. Actual production data and options replace the demonstration's fictional records and controls.

## Copy and languages

The interface uses English translation keys with parallel JSON catalogs in `lang/en.json` and `lang/es.json`. Both contain 527 keys after the language review. Preserve equivalent meaning, parameters such as `:count` and `:name`, and instructions in each language. Counts use `trans_choice` for singular and plural forms. The JavaScript editor receives translations from `panel/pages/partials/page-builder-translations.blade.php`.

A form's default success message is generated in the language selected during creation and saved with its configuration. User-defined titles, labels and service responses are application content.

The landing page selects Spanish or English screenshots according to the active language. English variants use the `-en` suffix in `public/img/` and contain fictional English data. Publication help explains that a draft stays unpublished and can be managed through the panel with editing permission.

Validation messages for the fields in use and pagination have Spanish translations in `lang/es/validation.php` and `lang/es/pagination.php`. English uses the framework messages. Tests cover login validation responses, pagination, counts and defaults in both languages. Browser review completed 88 bilingual desktop and mobile combinations, plus landing screenshots and login page titles.
