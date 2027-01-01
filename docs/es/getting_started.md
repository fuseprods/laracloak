# Guía de inicio rápido

Laracloak ofrece formularios y dashboards autenticados conectados a servicios de automatización externos. Estos pasos describen una instalación nueva con MySQL o MariaDB.

## Requisitos previos

- PHP 8.4 (desde 8.4.1) u 8.5 con las extensiones requeridas por las dependencias de Composer bloqueadas, incluidas `curl` y `pdo_mysql`.
- Una base de datos MySQL o MariaDB vacía y un usuario con permisos sobre ella.

## Hosting compartido

Usa el paquete preparado `laracloak.zip` **solo para una instalación nueva**. Necesitas HTTPS detectable por PHP y un gestor de archivos que extraiga el ZIP, incluidos los archivos ocultos. El paquete incluye las dependencias de PHP y los recursos compilados. Puedes instalarlo sin acceso a la consola, Composer, Node.js ni la extensión ZIP de PHP en el alojamiento.

::: warning Elige una carpeta vacía
El gestor de archivos puede sobrescribir ficheros antes de que el asistente haga sus comprobaciones. Nunca extraigas el ZIP sobre una instalación existente. Si ya hay otra web en el dominio, crea una subcarpeta vacía como `laracloak/`. Restringe el acceso de terceros durante la instalación. La carpeta temporal `installation/` contiene código PHP ejecutable incluso antes de introducir credenciales.
:::

1. Localiza en el panel del alojamiento la carpeta que publica el dominio o subdominio. Extrae el ZIP en el destino elegido y elimina el archivo comprimido que subiste. Comprueba que `index.php`, `lc-install.php`, `.htaccess` e `installation/` estén al mismo nivel.
2. Visita el destino por HTTPS, por ejemplo `https://ejemplo.com/laracloak/`. También puedes abrir `lc-install.php` en esa ubicación. Elige español o inglés. Antes de 30 minutos, crea junto a `lc-install.php` un archivo vacío con el nombre exacto que indica el asistente para acreditar que controlas esa carpeta.
3. Revisa el diagnóstico y confirma la ubicación privada. El asistente traslada `installation/` fuera de la raíz pública del dominio y la renombra con el prefijo `laracloak-` seguido de 32 caracteres hexadecimales aleatorios. Los archivos públicos permanecen en su sitio. Si hace falta, crea en el gestor una carpeta privada al mismo nivel que la raíz pública e indica su nombre. Comprueba que ningún otro dominio publique esa ubicación.
4. Prueba la conexión a la base de datos vacía y exclusiva. Confirma la URL HTTPS completa, incluida la subcarpeta si la hay, e introduce el correo del primer administrador y una contraseña única de 16–72 bytes.
5. Al terminar, inicia sesión y verifica que el panel carga con sus estilos y scripts. Comprueba que el asistente está cerrado y elimina `lc-install.php` y el ZIP si aún están presentes. Guarda una copia de seguridad de acceso restringido de la carpeta privada, incluidos `.env`, su `APP_KEY` y el registro de instalación con la versión, la modalidad y las rutas.

Conserva `lc-site.php` y `.lc-installed` en la carpeta pública e inclúyelos en la copia de seguridad junto con la carpeta privada. El primero indica dónde está la aplicación. El segundo mantiene cerrado el instalador si falta el primero. Recupera los archivos perdidos desde la misma copia. Si se pierden todos los registros locales y se indica otra base de datos vacía, el asistente no puede detectar la instalación anterior.

### Si el alojamiento restringe el acceso

Pide al proveedor que permita a PHP acceder a una carpeta privada fuera de la raíz pública. Como último recurso, el asistente ofrece una carpeta protegida dentro del directorio público de la instalación. Esta opción requiere aceptación expresa y JavaScript. El navegador debe confirmar que las peticiones a los archivos de prueba protegidos reciben HTTP 403. Si las comprobaciones fallan, detente. El nombre aleatorio por sí solo no protege los archivos. La comprobación solo cubre la web probada en ese momento. Un cambio en las reglas del servidor u otros dominios que publiquen esos archivos pueden exponer secretos.

### Si se interrumpe la instalación

Si el traslado se interrumpió antes de configurar la aplicación, vuelve a abrir el asistente y acredita de nuevo que controlas la carpeta para reanudarlo. Si ya existe `.env` o han comenzado las migraciones, conserva todos los archivos, claves, marcas de instalación y datos. Pide al administrador que examine el esquema y el estado de la instalación antes de recuperarla. Nunca elimines las protecciones para forzar una segunda instalación. Evita enviar credenciales o registros sin filtrar al solicitar ayuda.

### Preparación local del instalador

Desde una copia limpia del repositorio en la revisión elegida, ejecuta `python scripts/package_installer.py` en un equipo con Git, PHP, Composer, Node.js (consulta `.node-version`) y npm. Usa el archivo resultante `dist/laracloak.zip`. El ZIP de código fuente de GitHub no incluye el instalador preparado.

## Instalación desde la línea de comandos

Para instalar desde el código fuente, usa Composer, Node.js 24 y npm. La versión fijada de Node está en `.node-version`. Publica únicamente el directorio `public/` del proyecto. Laragon es una opción en Windows. Tras instalar las dependencias, ejecuta `composer check-platform-reqs` para comprobar el entorno de PHP.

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

Estas instrucciones se aplican a las instalaciones desde el código fuente. Si usas el ZIP, consulta [Si se interrumpe la instalación](#si-se-interrumpe-la-instalacion).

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

Para una instalación nueva **desde el código fuente**, usa solo los tres comandos de dependencias y compilación anteriores. Omite `composer setup` para que el instalador web pueda crear su propio `.env`. Prepara un esquema vacío en MySQL o MariaDB. El servidor debe publicar `public/` por HTTPS y PHP debe detectar la petición como HTTPS. No puede existir `.env`, `storage/installed.lock` ni el archivo de caché de configuración.

Genera en el servidor 32 bytes aleatorios como 64 caracteres hexadecimales en minúscula y guárdalos en `storage/app/private/install.key`. Limita el acceso al operador y al proceso PHP. Abre `/lc-install.php` e introduce el token antes de 30 minutos. Prueba la conexión e introduce la URL pública HTTPS y los datos del primer administrador. El instalador crea el archivo de entorno, ejecuta las migraciones y el seeder del proyecto y se cierra al terminar correctamente. Si un fallo deja un archivo de entorno o tablas creadas, consérvalos y revisa la instalación antes de recuperarla.

## Siguientes pasos

1. Configura las [conexiones y credenciales upstream](./upstream_proxy.md).
2. [Crea una página](./creating_pages.md) para un formulario o dashboard.
3. Revisa [usuarios, grupos y permisos](./user_roles.md).
