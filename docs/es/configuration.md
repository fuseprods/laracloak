# Configuración

Laracloak lee la configuración de instalación del archivo `.env` de la raíz. Mantén este archivo privado y fuera del control de versiones; `.env.example` contiene valores iniciales sin secretos.

## Entorno

- `APP_NAME` y `APP_URL` identifican la instalación y su URL pública.
- `APP_ENV=production` y `APP_DEBUG=false` son apropiados para un despliegue real. Sirve la aplicación por HTTPS y define `SESSION_SECURE_COOKIE=true`.
- En una instalación local nueva, `composer setup` ejecuta `key:generate` de Artisan para establecer `APP_KEY`. El instalador web gestiona su propia clave. Guarda una copia de la clave con acceso restringido para descifrar los destinos y las credenciales almacenados. No la regeneres en una instalación existente sin un plan de migración de los datos cifrados.
- `APP_LOCALE` y `APP_FALLBACK_LOCALE` establecen valores predeterminados. Cada usuario autenticado puede guardar su propio idioma en **Mi perfil**.

## Base de datos

El archivo `.env.example` suministrado utiliza el controlador MySQL. Los perfiles de pruebas verificados de la aplicación usan MySQL y MariaDB; consulta [Pruebas y CI/CD](./testing.md) para conocer la matriz y las protecciones de las bases de pruebas aisladas.

Crea una base de datos y un usuario con permisos sobre ella; después configura la conexión en tu `.env` privado:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laracloak
DB_USERNAME=tu_usuario_de_base_de_datos
DB_PASSWORD=tu_contraseña_de_base_de_datos
```

Los controladores predeterminados de sesiones, caché y colas utilizan la base de datos. Ejecuta las migraciones tras configurar la conexión; de lo contrario, funciones como el inicio de sesión pueden fallar antes de cargar la aplicación. La [guía de inicio](./getting_started.md) explica la primera instalación.

![Apariencia del perfil](../assets/screenshots/profile-es.png)

## Apariencia del usuario

En **Mi Perfil**, elige **Oscuro**, **Claro** o **Cristal**, comprueba la vista previa y pulsa **Guardar Tema**. La elección solo afecta a tu cuenta.

## Actualizar tu cuenta

En **Mi Perfil**, puedes cambiar el nombre o el idioma y pulsar **Guardar Cuenta** sin introducir ninguna contraseña. Para cambiar el correo o la contraseña, introduce primero tu **Contraseña actual**. Si cambias la contraseña, escribe también la nueva dos veces.

Si falla la confirmación, no se guarda ningún cambio. Vuelve a escribir las contraseñas antes de guardar. Tras cinco intentos fallidos, espera un minuto. Puedes seguir actualizando el nombre o el idioma si mantienes el correo original y dejas vacíos los campos de contraseña.

Los administradores también deben confirmar su contraseña actual al cambiar su propio correo o contraseña desde **Usuarios**. Pueden seguir restableciendo la contraseña de otra persona sin conocerla.

## Sesiones tras cambiar la contraseña

Al cambiar la contraseña en **Mi Perfil**, solo mantienes abierta la sesión actual. La opción **Recuérdame** deja de tener efecto en todos los dispositivos. Si un administrador restablece tu contraseña, vuelve a iniciar sesión en todos los dispositivos.

Tras una actualización, es posible que tengas que volver a iniciar sesión si no se puede verificar una sesión antigua.

## Conexiones upstream

Las URL de destino y los valores de credenciales guardados se cifran con la clave de la aplicación. Consulta la [guía del proxy](./upstream_proxy.md) para configurar la seguridad de las conexiones y las redes privadas.

Después de cambiar ajustes de entorno en caché, limpia la caché de configuración con `php artisan config:clear` y vuelve a generarla según tu proceso de despliegue. Limpia la caché de aplicación solo cuando sea necesario: `php artisan cache:clear` usa el almacén de caché configurado.
