# Dashboards

Dashboards display data returned by an upstream service. Open **Dashboards** in the panel, configure a GET or POST destination and optional credential, and run a test call against a safe endpoint. Use the response in the [visual editor](./page_editor.md) to create and arrange widgets; suggestions can be changed in Properties. Save and publish the page, then grant the appropriate access.

The test performs a real request and its response stays in the current editor session. The saved configuration contains widget settings and paths, not the sample payload. Filters remove configured keys recursively from JSON responses.

## Widgets and data

Use the visual selector or configure the `widgets` array in Advanced JSON:

| Type | Input / use |
| --- | --- |
| `kpi` / `stat-card` | A scalar or an object containing `value` and optional `delta`. |
| `sparkline` | An object containing `value` and numeric `history`. |
| `progress-card` | A number from 0 to 100. |
| `alert-card` | A string or an object with `title`, `status` and optional `time`. |
| `chart` | A chart using subtype `line`, `bar`, `area`, `pie`, `donut` or `gauge`. |
| `gauge` | A numeric gauge, optionally with `units`. |
| `table` / `leaderboard` | An array of rows; optional `columns` select fields and labels. Leaderboard column `#` shows a rank. |
| `timeline` | An array of objects with `time`, `title`, optional `desc` and `type`. |
| `log-stream` | An array of objects with `time`, `level` and `message`. |
| `info` | Static text using `label`, `value` and optional `desc` and `status`. |
| `break` / `none` | Start a new row / preserve an empty grid cell. |

The HTML widget is disabled. Upstream values are treated as data. Keys use dot-separated paths, such as `server.cpu` or `items.0.name`; when the root response is an array, its first element is used as the root.

For example, this configuration maps a number and a table:

```json
{
  "title": "Service overview",
  "widgets": [
    { "type": "kpi", "key": "active", "label": "Active" },
    { "type": "table", "key": "jobs", "label": "Jobs", "columns": [
      { "key": "name", "label": "Name" },
      { "key": "status", "label": "Status" }
    ] }
  ]
}
```

The service can return:

```json
{
  "active": 12,
  "jobs": [
    { "name": "Import", "status": "Running" },
    { "name": "Export", "status": "Waiting" }
  ]
}
```

Charts use Apache ECharts and provide a **Chart data** table. A line chart can use a value like `{ "categories": ["Mon", "Tue"], "series": [{ "name": "Visits", "data": [120, 400] }] }`; pie and donut charts can use a numeric array or categories with numeric series. A gauge accepts a number or an object with `value`.

## Refresh

Under **Connection settings**, select the default **Auto Refresh** interval. **Off** disables scheduled updates; the dashboard still loads when opened. The published dashboard also offers pause/resume, interval selection and manual refresh. Choose an interval appropriate for the upstream's capacity.
