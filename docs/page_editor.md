# Visual page editor

Forms and dashboards have separate create and edit screens under **Forms** and **Dashboards** in the panel. Both use a visual builder and offer **Advanced (JSON)** for editing the same configuration directly. When returning to visual mode, the configuration must be a JSON object; `fields` for forms or `widgets` for dashboards must be an array of objects with a `type`.

## Connection test

Enter the destination URL and method, select an optional credential under **Connection settings**, then choose **Run Test Call**. The test makes a real upstream request, so use a safe test endpoint and data. A successful JSON response populates **Available Input**; expand **Schema** or switch to **JSON** to inspect it. Changing the destination, method, credential or response filters clears the test data. The response is held in the editor session; the saved configuration contains field paths and layout, not the test payload.

Response key filters specify comma-separated keys to remove recursively from JSON responses. They are not a list of keys to keep. Avoid real sensitive data in examples and screenshots.


![Dashboard editor and grid](./assets/screenshots/dashboard-editor-en.png)

![Dashboard schema after a connection test](./assets/screenshots/dashboard-schema-en.png)

## Dashboard layout

1. Add a row and choose its structure (one to six columns, including asymmetric layouts).
2. Drag a field from the schema to a grid cell to suggest a widget. Alternatively select a cell and click a field, or select a type in **Properties**.
3. Edit the selected widget's type, data key, label and available settings in **Properties**. Suggestions are based on the sample and may need adjustment.
4. Drag a widget between cells, or select **Move to another cell** and then a destination. Moving dashboard widgets swaps the cells. Reducing columns moves remaining widgets to another row.
5. Open **Preview** to check the layout against the current test data, then save. Preview does not publish the page.

Data keys use dot-separated property names, for example `stats.total` or `items.0.name`; a top-level array uses its first item as the root. See the [dashboard guide](./dashboards.md) for widget shapes.

## Form layout

Add rows, choose a column structure and configure each field's type and properties. The visual selector includes text, textarea, select, file, rating, number, email and date fields. Rows and fields can be rearranged by dragging. See the [forms guide](./forms.md) for submission and field configuration.

## Stored configuration

The saved `fields` or `widgets` list uses `break` entries to start rows, with an optional `layout` such as `1fr 2fr`. Empty cells are represented by `none` placeholders. For example:

```json
{
  "title": "Customer overview",
  "widgets": [
    { "type": "kpi", "key": "total", "label": "Total" },
    { "type": "break", "layout": "1fr 2fr" },
    { "type": "chart", "key": "history", "label": "Growth", "subtype": "area" },
    { "type": "none" }
  ]
}
```

Before publishing, set the slug and publication state and arrange access through the administrator. An unpublished page remains manageable in the panel by authorized editors, but its frontend URL returns 404.
