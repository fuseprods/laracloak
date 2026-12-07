# Upstream proxy

Users can open and run published pages for which they have view permission. The browser sends the request to Laracloak. Laracloak checks the destination and makes the upstream request from the server.

## Destinations and credentials

- Use HTTPS for public upstream destinations and for requests with credentials. Choose POST for forms and GET or POST for dashboards.
- Administrators create shared credentials in **Panel → Credentials**. Laracloak supports Basic Auth, custom headers and JWT. Set the allowed hostnames on each credential. A wildcard such as `*.example.com` permits subdomains for shared credentials.
- To delegate a credential to an editor, open **Editor delegations** on the credential and select the editor, exact destination URL and HTTP method. The grant covers saving that integration and testing it from the panel. Revocation prevents new configuration and diagnostics. Published pages continue using their saved integration subject to the runtime policy.

![Credential management](./assets/credentials_management.png)

### Personal credentials

Editors can register their own credentials in **Panel → My Credentials** and select them on forms and dashboards they can edit. Enter exact hostnames or IP addresses for personal credentials. Users with view permission can run the integration on a published page.

The owner can rotate or deactivate a personal credential. Deactivation blocks new requests from every linked page. Remove the credential from its pages before deleting it.

## Private upstreams

The server operator can authorize a private origin and its expected address ranges. The origin includes the scheme, DNS hostname and port when nonstandard. Use the private CIDR of the service, for example:

```dotenv
UPSTREAM_PRIVATE_ORIGINS='{"https://worker.internal.example:8443":["10.20.30.0/24"]}'
```

All resolved addresses must be inside the configured ranges. RFC 1918 IPv4 and unique-local IPv6 are eligible. Loopback and link-local addresses are blocked. The proxy uses the validated address and rejects redirects. For credential-free private HTTP, authorize that exact HTTP origin.

## Responses and diagnostics

Laracloak filters JSON keys such as `headers`, `webhookUrl`, `executionMode`, `stack`, `debug` and `request`. Add comma-separated page filters for integration-specific fields. Configure the automation to return only data that the page's audience should see.

Forms can show plain text and approved image, audio and video formats. Active formats are offered as downloads. The panel diagnostic shows filtered JSON or a generic failure message and uses the same outbound policy as the proxy.
