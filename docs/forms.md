# 📝 Forms Guide

Forms in Laracloak allow you to capture user data and send it securely to an upstream service (such as n8n, Make, or your own API) without exposing the destination URL or credentials.

Use the form editor to configure and test the connection, arrange the fields, and set publication and permissions. **Advanced (JSON)** opens the same field configuration for direct editing. You can return to the visual editor after applying valid JSON.

![Example published form](./assets/form-current-en.png)

## Step by step: an inspection request

1. In **Forms**, create a page and configure a connection to a test service. Add a title and description.

![Form editor when creating](./assets/screenshots/form-editor-en.png)

2. Create a two-column row: a required text field for the batch number and a priority dropdown. Add another row with a required details text area. The editor lets you adjust labels, options and required fields:

![Field and row configuration](./assets/screenshots/walk-form-config-en.png)

3. Save the configuration, define access and publish. When an authorized user opens the page, the first two columns and the details field appear as follows:

![Published form result](./assets/screenshots/walk-form-result-en.png)

The asterisk marks required fields. Test submission with fictional data and confirm the result with the test service before using real data.

## Configuration Structure (JSON)

The "UI Configuration" field defines how the form is rendered.

### Basic Schema
```json
{
  "title": "Support Request",
  "description": "Please fill in the details to help you.",
  "submit_label": "Send Ticket",
  "fields": [
    {
      "name": "subject",
      "label": "Query Subject",
      "type": "text",
      "placeholder": "Ex: Access problem",
      "required": true
    },
    {
      "name": "category",
      "label": "Category",
      "type": "select",
      "options": ["Technical", "Billing", "Others"],
      "required": true
    },
    {
      "name": "message",
      "label": "Details",
      "type": "textarea",
      "placeholder": "Explain your problem...",
      "required": false
    }
  ]
}
```

## Field Properties

| Property | Description |
| :--- | :--- |
| `name` | Use a unique name such as `user_email`. Use letters, digits, underscores or hyphens. Names cannot consist entirely of digits. Dots work as literal characters in JSON, but PHP replaces them with underscores in multipart forms. |
| `label` | Text the user will see above the field. |
| `type` | The visual editor offers `text`, `textarea`, `select`, `file`, `rating`, `number`, `email` and `date`. |
| `placeholder` | Help text inside the field. |
| `required` | `true` or `false`. The server checks every required field. |
| `options` | For `select`, use strings or objects with `value` and `label`. The submitted value must match a configured string or the object's `value`. |

To rate an item, select a star or press Tab to focus the group and use the arrow keys to choose a value. If you skip a required rating, the browser prompts you to select 1 to 5 stars before sending the form. You can leave optional ratings blank. Existing forms use these checks without needing to be saved again.

## Submission checks

Laracloak checks submissions before contacting the service. It returns **HTTP 422** for invalid data, including undeclared fields, arrays or nested objects. The layout entries `break` and `none` accept no input. Laracloak never forwards the reserved controls `_token` and `_method`.

| Field | Accepted input |
| --- | --- |
| `text`, `textarea` | UTF-8 text. Only `textarea` accepts multiple lines. |
| `email` | A valid email address |
| `date` | A valid date in `YYYY-MM-DD` format |
| `number` | A finite number |
| `rating` | A whole number from 1 to 5 |
| `file` | One file up to **5 MiB** (5,242,880 bytes) per field. Uploads require POST. PHP or the web server may impose a lower limit. |

When no file is selected, the browser sends JSON without attachments. If you maintain an older form or a custom client, check the saved field names, types and option values. Remove extra parameters and omit empty file fields from JSON. See [Upstream proxy](./upstream_proxy.md) for request and response limits.

### What reaches the service

Laracloak rebuilds each submission from the saved fields. Each string is limited to 64 KiB. For text and text areas, basic formatting becomes plain text. For example, `<strong>One</strong> &amp; two` becomes `One & two`. Links retain their visible text. Laracloak discards attributes, normalizes line endings and preserves ordinary punctuation in names such as `O'Neil`. Active elements, unsupported markup, hidden controls and template delimiters such as double braces cause the entire submission to fail. If you see a validation error, correct the values and retry.

All forms block dangerous extensions by default, including executable files, scripts, active web content and macro-enabled documents. The proxy checks each suffix regardless of case. For example, it rejects `report.PHP.txt` and accepts `report.v2.pdf`, `archive.tar.gz`, unknown extensions and names without an extension.

The proxy preserves the original file name, including accents, case, version numbers and extensions. For example, `ACME_Área 02 [v2.1].CSV` reaches the service unchanged. The proxy streams the file as `application/octet-stream`.

Use a file name of up to 255 bytes. Paths, control characters, reserved device names, URL escape sequences, leading or trailing spaces or dots, and characters such as double quotes are rejected with HTTP 422. The receiving service must handle duplicate names and choose a safe storage path.

**Treat attachments as untrusted.** The proxy checks metadata and streams the bytes unchanged. It does not inspect, execute or scan the contents. A permitted extension does not prove that the file is safe. Keep uploads out of executable directories and apply the receiving service's security controls before processing them.

## Success Handlers (Page Properties)

Beyond the JSON, when creating a Form you can configure:

1.  **Success Message**: A message that will be displayed in a green box to the user after successful submission.
    *   *Example*: "Thank you! We have received your request successfully."
2.  **Redirect URL**: A URL to which the browser will automatically send the user after 2 seconds of success.
    *   *Example*: `https://mycompany.com/thanks`

## Complete Example: Event Registration

**JSON Configuration:**
```json
{
  "title": "AI Webinar Registration",
  "submit_label": "Reserve my spot",
  "fields": [
    {
      "name": "user_email",
      "label": "Corporate Email",
      "type": "email",
      "required": true
    },
    {
      "name": "job_title",
      "label": "Current Job Title",
      "type": "text",
      "placeholder": "Ex: CTO, Developer..."
    },
    {
      "name": "newsletter",
      "label": "I want to subscribe",
      "type": "select",
      "options": ["Yes", "No"]
    }
  ]
}
```

**Behavior:**
When clicking "Reserve my spot", Laracloak:
1.  Collects `user_email`, `job_title`, and `newsletter`.
2.  Adds configured credentials (if any).
3.  Makes a POST to the **Destination URL**.
4.  On a successful upstream response, it shows the configured **Success Message** and redirects if a valid **Redirect URL** is configured.
