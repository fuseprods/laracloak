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
| `name` | The field ID that will be sent to the upstream (ex: `email`). |
| `label` | Text the user will see above the field. |
| `type` | The visual editor offers `text`, `textarea`, `select`, `file`, `rating`, `number`, `email` and `date`. |
| `placeholder` | Help text inside the field. |
| `required` | `true` or `false`. Most fields use native browser validation; test rating fields separately, since their required validation is not currently applied. |
| `options` | (Only for `select`) Strings or objects with `value` and `label`. |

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
