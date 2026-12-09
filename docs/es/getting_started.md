# Guía de inicio rápido

Laracloak ofrece formularios y dashboards autenticados conectados a servicios de automatización externos. Estos pasos describen una instalación nueva con MySQL o MariaDB.

## Requisitos previos

- PHP 8.4 u 8.5 con las extensiones requeridas por las dependencias de Composer bloqueadas, incluidas `curl` y `pdo_mysql`. Ejecuta `composer check-platform-reqs` después de instalarlas para comprobar la plataforma real.
- Composer, Node.js 24 y npm. La versión fijada de Node está en `.node-version`.
- Una base de datos MySQL o MariaDB vacía y un usuario con permisos sobre ella.
- Un servidor web configurado para publicar el directorio `public/` del proyecto. Laragon es una opción en Windows.

## Instalación desde la línea de comandos

1. Clona el repositorio e instala las dependencias desde los lockfiles:

   ```sh
   git clone https://github.com/fuseprods/laracloak.git laracloak
   cd laracloak
   composer install
   npm ci
   npm run build
   ```

2. Copia `.env.example` a `.env` (`cp .env.example .env` en sistemas tipo Unix; `Copy-Item .env.example .env` en PowerShell). Configura los valores de base de datos indicados en [Configuración](./configuration.md). Genera la clave de cifrado para esta instalación nueva:

   ```sh
   php artisan key:generate
   ```

3. Antes de la primera carga de datos, define `INITIAL_ADMIN_EMAIL` y una contraseña única de 16–72 bytes en `INITIAL_ADMIN_PASSWORD` dentro de `.env`. Ejecuta las migraciones y carga los datos iniciales:

   ```sh
   php artisan migrate --seed
   ```

   El seeder conserva cualquier administrador existente; volver a ejecutarlo no restablece su contraseña. Protege `.env` y evita compartir su contenido.

4. Para desarrollo local, ejecuta `php artisan serve` y abre la URL indicada. Inicia sesión con el correo y la contraseña del administrador inicial. Para un despliegue real, configura HTTPS y los ajustes de producción descritos en [Configuración](./configuration.md).


![Pantalla de acceso](../assets/screenshots/login-es.png)

## Instalador web opcional

Para una instalación nueva, prepara un esquema vacío en MySQL o MariaDB, instala las dependencias desde los lockfiles y compila el frontend. El servidor debe publicar `public/` por HTTPS y PHP debe detectar la petición como HTTPS. No puede existir `.env`, `storage/installed.lock` ni el archivo de caché de configuración.

Genera en el servidor 32 bytes aleatorios como 64 caracteres hexadecimales en minúscula y guárdalos en `storage/app/private/install.key`. Limita el acceso al operador y al proceso PHP. Abre `/lc-install.php` e introduce el token antes de 30 minutos. Prueba la conexión e introduce la URL pública HTTPS y los datos del primer administrador. El instalador usa las migraciones y el seeder del proyecto, crea el archivo de entorno y se cierra al terminar correctamente. Si un fallo deja tablas creadas, revisa el esquema antes de reintentar con uno vacío.

## Hosting compartido

Apunta el document root del dominio o subdominio al directorio `public/` del proyecto, por ejemplo `/home/usuario/laracloak/public`. Si tu proveedor no permite configurarlo, consulta su documentación para apuntar el dominio a ese directorio, incluido el soporte de enlaces simbólicos. Mantén el resto del proyecto fuera del directorio servido públicamente.

## Siguientes pasos

1. Configura las [conexiones y credenciales upstream](./upstream_proxy.md).
2. [Crea una página](./creating_pages.md) para un formulario o dashboard.
3. Revisa [usuarios, grupos y permisos](./user_roles.md).
