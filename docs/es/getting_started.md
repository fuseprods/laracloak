# Guía de inicio rápido

Laracloak ofrece formularios y dashboards autenticados conectados a servicios de automatización externos. Estos pasos describen una instalación nueva con MySQL o MariaDB.

## Requisitos previos

- PHP 8.4 u 8.5 con las extensiones requeridas por las dependencias de Composer bloqueadas, incluidas `curl` y `pdo_mysql`. Ejecuta `composer check-platform-reqs` después de instalarlas para comprobar la plataforma real.
- Composer, Node.js 24 y npm. La versión fijada de Node está en `.node-version`.
- Una base de datos MySQL o MariaDB vacía y un usuario con permisos sobre ella.
- Un servidor web configurado para publicar el directorio `public/` del proyecto. Laragon es una opción en Windows.

## Instalación desde la línea de comandos

1. Para una **instalación local nueva**, clona el repositorio y ejecuta la preparación inicial.

   ```sh
   git clone https://github.com/fuseprods/laracloak.git laracloak
   cd laracloak
   composer setup
   ```

   Composer comprueba el entorno, instala las dependencias de PHP fijadas en el archivo de bloqueo y crea `.env` a partir de `.env.example` solo si el archivo de destino sigue sin existir. Después ejecuta `php artisan key:generate`, instala las dependencias de npm y compila el frontend. El comando no comprueba la base de datos ni ejecuta migraciones ni crea un administrador.

   Evita editar o sustituir `.env` durante la instalación. Si otra herramienta restaura un archivo anterior entre la creación y la generación de la clave, Artisan podría sobrescribir su clave.

2. Configura en `.env` una base de datos MySQL o MariaDB **vacía** y exclusiva para esta instalación siguiendo la guía de [Configuración](./configuration.md). Comprueba el servidor y el nombre de la base antes de continuar. Guarda una copia de la clave generada con acceso restringido.

3. Define `INITIAL_ADMIN_EMAIL` y una contraseña única de 16–72 bytes en `INITIAL_ADMIN_PASSWORD` dentro de `.env`. Tras confirmar que la base de destino está vacía, ejecuta las migraciones y carga los datos iniciales.

   ```sh
   php artisan migrate --seed
   ```

   El seeder conserva cualquier administrador existente; volver a ejecutarlo no restablece su contraseña. Protege `.env` y evita compartir su contenido.

4. Para desarrollo local, ejecuta `php artisan serve` y abre la URL indicada. Inicia sesión con el correo y la contraseña del administrador inicial. Para un despliegue real, configura HTTPS y los ajustes de producción descritos en [Configuración](./configuration.md).


![Pantalla de acceso](../assets/screenshots/login-es.png)

## Instalaciones existentes y preparaciones interrumpidas

`composer setup` es solo para uso local. Se detiene antes de instalar dependencias si detecta `.env` (incluso vacío), `.env.local`, una marca de instalación, un token del instalador web, configuración en caché o variables externas que configuran la clave, la caché de configuración o la conexión a la base de datos. No borres estas protecciones para reintentar. Si falta el entorno original, recupera el archivo y su clave desde una copia de seguridad antes de usar los datos existentes.

Si falló la instalación de dependencias de PHP en una copia nueva y aún no se creó `.env`, corrige la causa y vuelve a ejecutar `composer setup`.

Si el proceso se detuvo después de crear `.env`, revisa `APP_KEY`. Conserva cualquier clave existente. Ejecuta `php artisan key:generate` una sola vez únicamente si la instalación es nueva, no hay datos previos ni clave externa y `.env` es una copia completa de `.env.example` con `APP_KEY` vacía.

Para reinstalar dependencias o terminar una compilación interrumpida, conserva `.env` y ejecuta los siguientes comandos desde la raíz del proyecto. En PowerShell usa `npm.cmd`.

```sh
composer install
npm ci
npm run build
```

Estos pasos no ejecutan migraciones. Si se interrumpió la primera instalación, revisa el entorno y retoma el paso 2. Si las migraciones ya habían comenzado, inspecciona el esquema antes de continuar.

## Instalador web opcional

Para una instalación web nueva, usa solo los tres comandos de dependencias y compilación anteriores. Omite `composer setup` para que el instalador web pueda crear su propio `.env`. Prepara un esquema vacío en MySQL o MariaDB. El servidor debe publicar `public/` por HTTPS y PHP debe detectar la petición como HTTPS. No puede existir `.env`, `storage/installed.lock` ni el archivo de caché de configuración.

Genera en el servidor 32 bytes aleatorios como 64 caracteres hexadecimales en minúscula y guárdalos en `storage/app/private/install.key`. Limita el acceso al operador y al proceso PHP. Abre `/lc-install.php` e introduce el token antes de 30 minutos. Prueba la conexión e introduce la URL pública HTTPS y los datos del primer administrador. El instalador usa las migraciones y el seeder del proyecto, crea el archivo de entorno y se cierra al terminar correctamente. Si un fallo deja tablas creadas, revisa el esquema antes de reintentar con uno vacío.

## Hosting compartido

Apunta el document root del dominio o subdominio al directorio `public/` del proyecto, por ejemplo `/home/usuario/laracloak/public`. Si tu proveedor no permite configurarlo, consulta su documentación para apuntar el dominio a ese directorio, incluido el soporte de enlaces simbólicos. Mantén el resto del proyecto fuera del directorio servido públicamente.

## Siguientes pasos

1. Configura las [conexiones y credenciales upstream](./upstream_proxy.md).
2. [Crea una página](./creating_pages.md) para un formulario o dashboard.
3. Revisa [usuarios, grupos y permisos](./user_roles.md).
