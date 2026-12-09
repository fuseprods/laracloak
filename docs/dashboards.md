# Dashboards

Dashboards display data returned by an upstream service. Open **Dashboards** in the panel, configure a GET or POST destination and optional credential, and run a test call against a safe endpoint. Use the response in the [visual editor](./page_editor.md) to create and arrange widgets; suggestions can be changed in Properties. Save and publish the page, then grant the appropriate access.

The test performs a real request and its response stays in the current editor session. The saved configuration contains widget settings and paths, not the sample payload. Filters remove configured keys recursively from JSON responses.

![Example dashboard](./assets/dashboard-current-en.png)

## Step by step: a quality dashboard

1. In **Dashboards**, create a page and enter the service URL. The test call is real: use a test service and fictional data.

![Dashboard editor when creating](./assets/screenshots/dashboard-editor-en.png)

2. Select **Test connection**. The received-data tree displays the response keys. In this example, `produccion` contains categories and a numerical series.
3. Add three rows with **3, 2 and 1 columns**. Place a yield KPI and two charts in the first row, two charts in the second and a table in the third. Assign `rendimiento` to the KPI, `produccion` to the charts and `inspecciones` to the table. For the charts, select **Bar**, **Line**, **Donut** and **Pie**. The selected cell and its properties appear on the right:

![Chart configuration and properties](./assets/screenshots/walk-dashboard-config-en.png)

4. Open **Preview**. The KPI shows the percentage of approved batches and its change; charts occupy the first two rows and the table spans the last row. The same values appear as bars, a line, a ring and slices; changing the chart type changes the presentation, not the data. This screenshot uses a simulated response for the example.

![Four chart types in preview](./assets/screenshots/walk-dashboard-result-en.png)

5. Review the labels and each chart's accessible data table. Save, configure access and publish when ready. Area and gauge variants are also available; choose data appropriate for each type.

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
