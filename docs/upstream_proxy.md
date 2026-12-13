# Upstream proxy

Users can open and run published pages for which they have view permission. The browser sends the request to Laracloak. Laracloak checks the destination and makes the upstream request from the server.

## Destinations and credentials

- Use HTTPS for public upstream destinations and for requests with credentials. Choose POST for forms and GET or POST for dashboards.
- Administrators create shared credentials in **Panel → Credentials**. Laracloak supports Basic Auth, custom headers and JWT. Set the allowed hostnames on each credential: an empty list permits no destination. A wildcard such as `*.example.com` permits subdomains for shared credentials, but not the apex `example.com` itself.
- To delegate a shared credential to an editor, open **Editor delegations** on the credential and select the editor, exact destination URL and HTTP method. Each delegation is tied to that editor, credential, canonical URL and method; it does not reveal the secret or grant page edit permission. The grant permits selecting the integration and testing it from the panel. Revocation prevents new uses of that delegation; an unchanged saved integration remains on the page and published pages can continue to run it subject to runtime policy.


![Create a credential](./assets/screenshots/credentials-en.png)

### Personal credentials

Editors can register their own credentials in **Panel → My Credentials** and select them on forms and dashboards they can edit. Enter exact hostnames or IP addresses for personal credentials. Users with view permission can run the integration on a published page.

Only the owner can manage their personal credential or select it for another integration. An existing page integration can be left unchanged by another authorized editor. The owner can rotate or deactivate the credential. Deactivation blocks new requests from every linked page. A personal credential also becomes unavailable if its owner no longer has the editor or administrator role. Remove the credential from its pages before deleting it. Credential fields are encrypted at rest; do not share secrets in documentation or logs.

## Private upstreams

The server operator can authorize a private origin and its expected address ranges. The origin includes the scheme, DNS hostname and port when nonstandard. Use the private CIDR of the service, for example:

```dotenv
UPSTREAM_PRIVATE_ORIGINS='{"https://worker.internal.example:8443":["10.20.30.0/24"]}'
```

All resolved addresses must be inside the configured ranges. RFC 1918 IPv4 and unique-local IPv6 are eligible. Loopback and link-local addresses are blocked. The proxy uses the validated address and rejects redirects. For credential-free private HTTP, authorize that exact HTTP origin.

## Request and response limits

Form submissions, dashboard refreshes and connection tests in the editor share a single limit of **60 requests per minute per user**. Automatic refreshes count toward this limit. If you receive **HTTP 429**, wait the number of seconds shown in the `Retry-After` header. Increase the refresh interval if several dashboards are open.

Forms accept only [configured fields](./forms.md). Dashboard refreshes accept no user parameters. If an older client sends extra data, remove it before retrying.

Treat submitted values as data throughout the automation. Use parameterized database queries, encode output for its destination and keep user input separate from executable instructions. The proxy converts formatting to plain text and checks attachment metadata. The receiving service remains responsible for how it uses those values and handles the file contents.

Both published pages and editor tests limit responses to **5 MiB** (5,242,880 bytes) during transfer and after decompression, even without a `Content-Length` header. If the response exceeds the limit, Laracloak stops the transfer and returns a generic error without exposing any part of the body. Published pages return **HTTP 503** and connection tests return **HTTP 422**. Reduce the amount of data or media the service returns.

## Responses and diagnostics

Laracloak filters JSON keys such as `headers`, `webhookUrl`, `executionMode`, `stack`, `debug` and `request`. Add comma-separated page filters for integration-specific fields. Configure the automation to return only data that the page's audience should see.

Forms can show plain text and approved image, audio and video formats. Active formats are offered as downloads. The panel diagnostic shows filtered JSON or a generic failure message and uses the same outbound policy as the proxy.
