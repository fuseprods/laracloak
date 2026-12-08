# Protocolo JWT

Este documento describe el comportamiento de las credenciales JWT en `UpstreamService`, desde el servidor. Laracloak incorpora la clave de firma o el token a la petición upstream en el servidor; no los incluye en la configuración de página del frontend.

## Tokens generados

Cuando una credencial JWT tiene `settings.mode` con valor `generation`, Laracloak firma un token con `firebase/php-jwt`, usando el valor cifrado de la credencial como clave de firma y `settings.alg` como algoritmo. Si falta el algoritmo, usa `HS256`. El formulario actual ofrece HMAC (`HS256`, `HS384`, `HS512`) y RSA (`RS256`, `RS384`, `RS512`); no ofrece algoritmos EC. Consulta el lockfile para conocer la versión instalada de la librería.

El payload inicial es:

| Claim | Valor predeterminado |
| --- | --- |
| `iss` | URL configurada de la aplicación |
| `iat` | Marca de tiempo Unix actual |
| `exp` | Marca de tiempo Unix actual más 60 segundos |

Si `settings.claims` es un array, sus valores se combinan **después** de los anteriores y sobrescriben las claims coincidentes. El formulario inicializa una claim `iss` personalizada con el origen del navegador. No se añade `nbf` por defecto. Configura las claims que espera el servicio receptor y no presupongas que se conserva la caducidad predeterminada si hay un `exp` personalizado.

La librería genera la cabecera y firma del JWT; Laracloak envía el resultado como `Authorization: Bearer <token>`. Para RSA, el valor de firma es la clave privada; la clave pública opcional de la configuración es informativa y no se utiliza para firmar el token de salida.

## Tokens bearer almacenados

Si una credencial JWT no tiene el modo de generación, el servicio envía su valor almacenado como token bearer sin modificar. La interfaz actual no ofrece un selector específico de token estático. En ambos modos se aplican las reglas de destino y credenciales descritas en [Proxy upstream](./upstream_proxy.md).
