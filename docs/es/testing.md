# Pruebas y CI/CD

## Antes de instalar dependencias

Usa la versión de Node indicada en `.node-version`. Si cambian las dependencias, [comprueba primero las fechas de publicación](./contributing.md#dependabot-y-fechas-de-publicacion). Audita ambos árboles completos desde los archivos de bloqueo, incluidos los paquetes de desarrollo. En PowerShell usa `npm.cmd`.

```sh
composer audit --locked --no-plugins --no-scripts
npm audit --package-lock-only --audit-level=low
```

Ejecuta `python scripts/dependency_audit.py` en una rama limpia con los cambios confirmados y `origin/main` actualizado. El control audita ambos archivos de bloqueo y compara los avisos pendientes con la base. Instala con `composer install` y `npm ci` solo si el control es favorable y las fechas lo permiten. Repítelo tras cambiar los archivos y antes de aprobar la fusión. Los avisos heredados exigen revisión manual aunque la comparación sea favorable.

## Perfiles de base de datos

El CI comprueba PHP 8.4 y 8.5 con MySQL 8.4 LTS y MariaDB 11.8 LTS. SQLite queda fuera de esta matriz.

### Base de desarrollo existente

Ejecuta este perfil únicamente con autorización del propietario, con copia de seguridad y sin escrituras concurrentes:

```sh
php scripts/test-shared-mysql.php
```

El ejecutor usa el `.env` existente sin modificarlo. Verifica que las tablas sean InnoDB, identifica la conexión, bloquea migraciones y sentencias de mantenimiento y permite escrituras únicamente dentro de transacciones. `RefreshDatabase` revierte los datos de prueba. Los checksums anteriores y posteriores deben coincidir. Los contadores autoincrementales pueden avanzar pese al rollback. Una interrupción cierra la conexión y revierte las transacciones. Las escrituras concurrentes de la aplicación invalidan la comparación.

### Base desechable

Configura mediante variables del proceso una base dedicada y un usuario limitado a ese esquema:

```sh
export APP_ENV=testing DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3306
export DB_DATABASE=laracloak_test DB_USERNAME=laracloak_test DB_PASSWORD='local-test-password'
export LARACLOAK_TEST_MODE=isolated LARACLOAK_TEST_RESET=laracloak_test
php artisan test
```

Para MariaDB utiliza `DB_CONNECTION=mariadb`. En PowerShell asigna variables con `$env:NOMBRE='valor'`. La base configurada debe terminar en `_test` y coincidir con `LARACLOAK_TEST_RESET` antes de permitir su reinicio. PHPUnit sin un perfil explícito falla antes de modificar el esquema. Limpia expresamente la caché de configuración antes de probar. Las bases de los servicios de CI desaparecen al terminar cada job. No publiques credenciales ni snapshots de bases de datos.

## Pruebas de navegador

```sh
npm run build
npx --no-install playwright install chromium firefox webkit
php scripts/test-browser-local.php --project=chromium --grep-invert @visual
```

El asistente utiliza los permisos de la conexión de desarrollo para preparar únicamente **`laracloak_browser_test`** y ejecuta Playwright con variables propias. Mantiene el `.env` y el esquema de desarrollo. Si el usuario no puede crear o utilizar esa base, un administrador debe habilitarla primero. Cada ejecución reinicia ese esquema dedicado y conserva sus datos ficticios para inspección hasta el siguiente reinicio.

Omite `--project=chromium` para ejecutar todos los navegadores. El proyecto táctil utiliza emulación móvil de Chromium; la revisión en dispositivos físicos sigue siendo necesaria. `npm run test:browser` requiere que el perfil aislado del navegador ya esté configurado, como ocurre en CI.

El router de `tests/Browser/` está fuera de `public/`. Exige `APP_ENV=browser-testing`, `LARACLOAK_BROWSER_TEST=1` y la comprobación de base aislada. Utiliza rutas reales, sesiones, CSRF, acceso y políticas de Laravel. Solo se simulan HTTP y DNS hacia el servicio externo. Las cuentas ficticias `admin@example.test`, `editor@example.test` y `user@example.test` usan la contraseña exclusiva de fixtures de `tests/Browser/prepare.php`.

Las pruebas cubren pantallas por rol, respuestas publicadas, estados vacíos bilingües, asignación de esquema y proporciones del grid del dashboard, JSON y guardado del editor de formularios, temas e idiomas responsive representativos, errores de assets y modales. La comprobación de assets incluye errores HTTP y peticiones fallidas de hojas de estilo, scripts, imágenes y fuentes; excluye las peticiones canceladas. Git ignora capturas, trazas e informes. Los artefactos de fallos de CI contienen tráfico ficticio aislado y caducan a los siete días.

### Revisión de referencias visuales

Las referencias de `tests/Browser/snapshots/chromium/` pertenecen a Ubuntu 24.04 con la versión anclada de Chromium de Playwright. No las sustituyas por capturas de Windows.

1. Lanza manualmente el workflow de verificación sobre la rama de trabajo con `update_visual_baselines=true`.
2. Descarga `candidate-visual-baselines` y compara cada imagen con `mockups/interfaz/` y los cambios buscados.
3. Incorpora al commit los PNG revisados. Los cambios de navegador, runner o fuentes requieren revisar de nuevo las referencias.
4. Exige que el PR normal pase sin `--update-snapshots`.

La captura de referencias no hace commits ni despliega documentación. Su check de resumen se llama `Candidate baseline capture`, por lo que no satisface el `Quality gate` obligatorio. Una referencia ausente hace fallar el CI normal. Las primeras capturas cubren la portada española, el portal oscuro y el portal móvil glass. La revisión histórica de 584 casos sigue siendo una referencia manual. Esta suite sirve como base mantenida para la issue #6.

## Verificación y publicación

Dependabot agrupa las actualizaciones de seguridad por separado para Composer y npm. Una corrección puede publicarse durante el plazo de espera de otro paquete. Los siete días se aplican a las versiones modificadas. Superar CI con avisos heredados nunca autoriza la fusión automática.

CI lee los informes JSON de Composer y npm antes de instalar paquetes para PHP, las compilaciones o las pruebas de navegador. Compara los avisos de la PR con los del commit base. Las mismas reglas se aplican a las PR de colaboradores y de Dependabot.

| Resultado de la auditoría | Efecto en la PR |
| --- | --- |
| Un aviso nuevo o un paquete modificado con un aviso pendiente | El control falla. Corrige la dependencia y vuelve a ejecutar CI. |
| Solo quedan avisos de la base en paquetes intactos | CI ejecuta todos los controles para actualizaciones parciales y otros cambios. Registra el riesgo pendiente y solicita aprobación manual para el SHA validado. |
| Algún informe está incompleto | La instalación y la fusión quedan bloqueadas hasta superar ambas auditorías. |
| Ambos informes están limpios | Se puede instalar cuando se cumplan los requisitos de antigüedad. |

La auditoría diaria de `main` mantiene una sola issue de seguimiento creada por el bot. Si una auditoría sigue incompleta tras los reintentos, el workflow informa por separado del problema del servicio en esa misma issue y mantiene abiertos los avisos existentes. En cada push se compara con el extremo anterior de la rama y en `workflow_dispatch` con el commit padre. Los avisos nuevos, los paquetes modificados con avisos pendientes y los informes incompletos bloquean la publicación. La ejecución diaria registra los avisos y ejecuta la matriz de pruebas cuando ambos informes están completos.

`Dependency audit pending` indica que la auditoría programada está incompleta. Las PR del bot en espera muestran `Dependabot waiting`. Ninguno de estos estados satisface `Quality gate`. Consulta las [instrucciones de reintento](./contributing.md#ci-revision-y-aprobacion).

Tras superar la comparación, las PR ejecutan cuatro combinaciones PHP/base de datos, compilaciones de aplicación y documentación, y pruebas funcionales y visuales con Chromium. CI también comprueba la configuración y las traducciones. Las PR de Dependabot, la ejecución diaria y `full_browsers=true` añaden Firefox, WebKit y pruebas táctiles.

Protege `main` con `Quality gate` y `Work traceability`. Si falla, se cancela o se omite una tarea obligatoria, el control queda sin superar. Solo las [actualizaciones de Dependabot que cumplen los requisitos](./contributing.md#revision-automatica) pueden integrarse automáticamente. En las PR del bot, `Awaiting coordinator review` deja la trazabilidad pendiente hasta que el coordinador aporte las evidencias.

Solo las ejecuciones correctas de `main` iniciadas por push o `workflow_dispatch` pueden publicar `docs/.vitepress/dist` en Pages tras superar el control. Las PR y las ejecuciones programadas no despliegan directamente. Laravel permanece local. Los jobs de compilación solo pueden leer el repositorio. Únicamente el despliegue de Pages recibe `pages:write` e `id-token:write`.

Las Actions se fijan por SHA completo y las imágenes de base de datos por versión y digest. Las dependencias directas de npm son exactas y se comparan con el archivo de bloqueo. El validador local comprueba la coherencia de los anclajes. Las fechas de publicación y los avisos de seguridad requieren consultas independientes en línea.

## Anclajes revisados el 8 de diciembre de 2026

Playwright 1.65.1 se publicó el 13 de noviembre y `actions/upload-artifact` 7.0.2 el 7 de octubre. Se conservaron las versiones de las dependencias de la aplicación, fijándolas exactamente. Las auditorías completas tras la instalación no detectaron avisos conocidos.

El digest de la imagen etiquetada como MySQL `8.4.13` arranca con identidad completa **8.4.13.1**, comprobada en el log de CI. Oracle identifica esa actualización como [parche crítico de seguridad](https://dev.mysql.com/doc/relnotes/mysql/8.4/en/news-8-4-13-1.html). La imagen se reconstruyó el 8 de diciembre. MariaDB [11.8.10](https://mariadb.com/docs/release-notes/community-server/11.8/11.8.10) se publicó el 16 de noviembre con correcciones de seguridad; su imagen se reconstruyó el 2 de diciembre. Se aceptan estas reconstrucciones recientes como excepciones de seguridad al cooldown de imágenes. Las versiones del servidor superan los siete días. Los anclajes afectan a servicios efímeros de CI y no actualizan el servidor de base de datos local.

## Mantenimiento de dependencias

### Revisión de PR de dependencias del 8 de diciembre de 2026

El PR #14 actualiza concurrently a la versión exacta 10.0.7, publicada el 7 de noviembre. Su requisito Node >=22 queda cubierto por Node 24 anclado en el proyecto. El comando de desarrollo utiliza la CLI compatible, con nombres, colores y `--kill-others`; no utiliza la opción de la API JavaScript eliminada. Todos los paquetes npm modificados superan los siete días de espera.

El PR #13 selecciona PHPUnit 13.4.8, del 19 de noviembre, compatible con PHP >=8.4.1, Laravel 13.45 y Collision 8.9.6. La cobertura queda fijada en el lockfile a 14.5.2, del 9 de noviembre. La versión 14.6.1 inicialmente seleccionada se publicó el 8 de diciembre con correcciones ordinarias de cobertura, por lo que queda fuera de esta actualización según el cooldown. El ejecutor compartido utiliza ahora `--do-not-record-test-run-history`. Ambos runtimes PHP locales pasaron 67 pruebas y 335 aserciones, conservando los checksums de las 18 tablas de desarrollo. Composer 2.11.3 validó el lockfile y no detectó avisos conocidos.

## Traducciones y estilos pendientes

Ejecuta `python scripts/validate_translations.py` y `python -m unittest discover -s scripts/tests`. Actualiza juntos los catálogos EN/ES y el puente del editor. Se verifican llamadas literales a `__()` y `trans_choice()` en las vistas activas, controladores, servicios y JavaScript. Las claves dinámicas requieren revisión de renderizado/navegador. Los catálogos PHP `errors.*` se comprueban en las pruebas funcionales. No traduzcas identificadores técnicos ni datos del usuario. El validador no identifica automáticamente todo texto literal visible.

`layouts/base` carga por Vite `interface.css`, que importa `panel-base.css` e `interface-icons.css`. El panel añade Tom Select donde corresponde. Los editores añaden `page-builder.css` y `page-editor.js`; las páginas publicadas utilizan `front.js` y cargan ECharts bajo demanda.

Las vistas históricas `panel/pages/create` y `edit` no tienen rutas, pero siguen utilizándose sus parciales de permisos y traducciones. `AssetController` conserva endpoints públicos de estilos/temas y endpoints autenticados del editor por compatibilidad. Esos módulos fuente no equivalen a bundles compilados de Vite. Inventaría los consumidores antes de eliminar archivos o rutas. La consolidación de CSS y las entradas antiguas continúan en la issue #9. La auditoría completa de teclado, contraste, lectores de pantalla y dispositivos táctiles continúa en la #10.
