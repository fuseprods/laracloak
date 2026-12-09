# Credenciales JWT

Las credenciales JWT autentican las peticiones que Laracloak realiza desde el servidor a un servicio upstream. En **Panel → Credenciales** (o **Mis credenciales** para un editor), selecciona **JWT / Bearer Token** e indica los hosts de destino permitidos. Las credenciales compartidas y personales tienen reglas de titularidad distintas; consulta [Proxy upstream](./upstream_proxy.md).

![Configuración de credencial JWT](../assets/screenshots/jwt-es.png)

## Generar un token

El formulario configura la generación de tokens. Selecciona un tipo de clave y un algoritmo ofrecido por el formulario:

- **Secreto HMAC**: `HS256`, `HS384` o `HS512`, con un secreto compartido.
- **Clave privada PEM**: `RS256`, `RS384` o `RS512`, con una clave privada RSA. Puede guardarse una clave pública opcional en la configuración como referencia; Laracloak firma con la privada.

Introduce el secreto o la clave privada y guarda. Al editar, dejar vacío el campo secreto conserva el valor existente. Las claves y valores de credenciales se cifran en reposo; protege la clave de la aplicación y no incluyas secretos en documentación, logs ni ejemplos.

Para generar un token, Laracloak parte de `iss`, `iat` y `exp` y después aplica las claims personalizadas configuradas. Estas pueden sobrescribir los valores predeterminados, incluida la caducidad. El formulario establece una claim de emisor basada en el origen del navegador. Consulta [Protocolo JWT](./jwt_protocol.md) para conocer el comportamiento exacto.

La petición utiliza `Authorization: Bearer <token>` sobre HTTPS. El servicio upstream debe validar la firma y las claims y aplicar su propia política de autorización.

## Tokens bearer existentes

En el servicio, una credencial JWT cuya configuración no indique generación envía su valor almacenado como token bearer. El formulario actual configura generación y no ofrece un selector específico de token estático. Comprueba cuidadosamente una integración existente antes de editar su configuración JWT.
