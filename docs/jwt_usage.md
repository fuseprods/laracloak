# JWT credentials

JWT credentials authenticate Laracloak's server-side requests to an upstream service. In **Panel → Credentials** (or **My Credentials** for an editor), select **JWT / Bearer Token** and enter the permitted destination hosts. Shared and personal credentials have different ownership rules; see [Upstream proxy](./upstream_proxy.md).

![JWT credential settings](./assets/screenshots/jwt-en.png)

## Generate a token

The credential form configures token generation. Choose a key type and an algorithm supported by the form:

- **HMAC secret**: `HS256`, `HS384` or `HS512`, using a shared secret.
- **PEM private key**: `RS256`, `RS384` or `RS512`, using an RSA private key. An optional public key can be stored in settings for reference; Laracloak signs with the private key.

Enter the secret or private key and save. On edit, leaving the secret field empty keeps the existing value. Credential keys and values are encrypted at rest; protect the application key and do not place secrets in documentation, logs or examples.

For a generated token Laracloak starts with `iss`, `iat` and `exp`, then applies any configured custom claims. Custom claims can override those defaults, including expiration. The form sets an issuer claim based on the browser origin. See [JWT protocol](./jwt_protocol.md) for the exact behavior.

The request uses `Authorization: Bearer <token>` over HTTPS. The upstream must validate the signature and claims and apply its own authorization policy.

## Existing bearer tokens

At the service level, a JWT credential whose settings do not specify generation sends its stored value as a bearer token. The current credential form configures generation and does not provide a separate static-token selector. Check an existing integration carefully before editing its JWT settings.
