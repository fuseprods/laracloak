# JWT protocol

This describes the server-side JWT credential behavior in `UpstreamService`. Laracloak attaches the signing key or token to the upstream request on the server; it does not include them as page configuration in the frontend.

## Generated tokens

When a JWT credential has `settings.mode` set to `generation`, Laracloak signs a token with `firebase/php-jwt`, using the encrypted credential value as the signing key and `settings.alg` as the algorithm. If the algorithm is missing it defaults to `HS256`. The current credential form offers HMAC (`HS256`, `HS384`, `HS512`) and RSA (`RS256`, `RS384`, `RS512`); it does not offer EC algorithms. Consult the lockfile for the installed library version.

The initial payload is:

| Claim | Default |
| --- | --- |
| `iss` | Configured application URL |
| `iat` | Current Unix timestamp |
| `exp` | Current Unix timestamp plus 60 seconds |

If `settings.claims` is an array, its values are merged **after** these defaults, so matching claims override them. The form initializes a custom `iss` with the browser origin. No `nbf` claim is added by default. Configure claims expected by the receiving service and do not assume the default expiry survives a custom `exp`.

The library creates the JWT header and signature; Laracloak sends the result as `Authorization: Bearer <token>`. For RSA, the signing value is the private key; the optional public key in settings is informational and is not used to sign the outbound token.

## Stored bearer tokens

If a JWT credential does not have generation mode, the service sends its stored value unchanged as a bearer token. The current UI does not expose a distinct static-token selector. For both modes, the destination and credential rules described in [Upstream proxy](./upstream_proxy.md) apply.
