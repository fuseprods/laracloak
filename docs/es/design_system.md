# Sistema de diseño

La referencia visual aprobada es `mockups/interfaz/`, con sus pantallas en `views.js`, estilos en `ui.css` y comportamiento en `app.js`. Las correcciones deben compararse con esa composición, incluyendo el portal de usuario, las vistas de administración y el editor.

La guía de [pruebas y CI/CD](./testing.md) explica la suite de navegador mantenida, los perfiles MySQL/MariaDB y la revisión de referencias visuales. Los resultados históricos siguientes describen las comprobaciones realizadas en sus fechas respectivas.

## Acuerdos de diseño

La revisión del 8 de diciembre de 2026 recoge las decisiones del trabajo de mockups y su integración.

- Portada con composición artística de la capa y logotipo definitivo. Las imágenes versionadas permiten recuperar la composición anterior.
- Icono de GitHub en «Únete al proyecto» y copyright «© 2026 Laracloak. Todos los derechos reservados.» en el pie.
- Portal con tarjeta de bienvenida, buscador y aplicaciones en tres columnas. Iconos de contorno con fondos suaves y acceso visible a cada aplicación.
- Panel con navegación lateral oscura, cabecera de búsqueda y títulos de gran tamaño. Formularios, tablas, métricas y botones comparten los valores del mockup.
- Editor con petición de prueba arriba y tres zonas para datos recibidos, cuadrícula y propiedades. Arrastrar campos, previsualizar y editar JSON conserva la configuración existente.
- Error 404 con parallax de la capa. El 500 personalizado se usa en producción con depuración desactivada.
- Recursos y librerías con versiones concretas. Se conserva el criterio de una semana de antigüedad salvo correcciones de seguridad que justifiquen adelantar una actualización.

## Implementación compartida

`layouts.base` carga `resources/css/interface.css` y `resources/js/interface.js` mediante Vite. `layouts.guest` sirve portada, acceso, portal y páginas publicadas. `panel.layout` sirve administración, edición y perfil.

`interface.css` adapta la base heredada de `panel-base.css`. Una regla heredada puede seguir afectando al tamaño, color o margen aunque la plantilla use un layout nuevo. Revisar los estilos calculados del navegador al integrar cada componente.

| Elemento | Referencia |
| --- | --- |
| Fuente | Inter, Segoe UI, system-ui, sans-serif, base de 15 px y altura de línea 1.5 |
| Fondo claro, texto, borde | #f7f6fb, #211b32, #e7e2ee |
| Acción principal | #6635be, texto blanco |
| Cabecera, navegación lateral | 68 px, 240 px |
| Botones | 42 px de mínimo, 36 px en acciones compactas, separación de .5 rem |
| Títulos de pantalla | clamp(2.15rem, 3.8vw, 3.4rem), peso 760, altura 1.04 |
| Tarjetas | Radio de 16 px, borde suave, sombra discreta |
| Campos | Mínimo de 42 px, radio de 8 px |
| Iconos | Componente interface-icon, tiles de 38 px o 32 px en métricas y tablas |

Los tokens de superficies, texto, estados y acento se definen en `interface.css` para los temas claro, oscuro y cristal. Usar sus colores semánticos en componentes. La ilustración y la navegación conservan sus tratamientos artísticos.

## Inventario de pantallas

| Pantalla real | Referencia y adaptación |
| --- | --- |
| /, visitante | inicio. Imagen versionada, flujo, prestaciones, capturas ampliables, contribución y copyright |
| /login | acceso. Composición dividida con formulario e ilustración. Autenticación real |
| /, usuario autenticado | portal. Bienvenida, buscador local, tarjetas con iconos y enlaces a páginas autorizadas |
| /panel | resumen. Bienvenida con accesos de creación y métricas reales. Actividad visible para administrador |
| /panel/forms, /panel/dashboards | directorios. Tipografía, celdas, iconos, filtros y acciones compactas |
| /panel/users, /panel/groups, /panel/categories | directorios administrativos. Datos y acciones de gestión existentes |
| /panel/credentials | credenciales. Iconos y estados semánticos, ámbito personal y delegaciones existentes |
| Crear y editar usuarios, grupos, categorías y credenciales | formularios. Superficie, campos, etiquetas, botones y permisos existentes |
| /panel/users/{user}/permissions | permisos. Secciones, selección múltiple y controles compartidos |
| Crear y editar formularios y dashboards | editor. Datos recibidos, cuadrícula y propiedades, prueba y previsualización |
| /profile | perfil. Cuenta y apariencia en dos columnas, una en móvil |
| /front/{slug} | aplicación publicada. Formulario o dashboard generado desde la configuración real |
| Errores HTTP | páginas de error con la composición de capa acordada |

El resumen muestra el porcentaje de publicación y las cinco páginas recientes que el usuario puede editar, usando el scope de permisos existente. Presenta cuatro indicadores contextuales según el rol. Los campos y acciones reales de los directorios pueden diferir de las filas ficticias de la demostración.

Las plantillas históricas `panel/pages/*` sirven además parciales compartidos. Las rutas actuales de edición entran por `forms` y `dashboards`.

## Modales

Los diálogos de galería, búsqueda y previsualización se centran con `position: fixed; inset: 0; margin: auto`. La altura máxima y el desplazamiento interior permiten usar ventanas pequeñas.

Se cierran mediante Escape, el botón de cierre y una pulsación completa sobre el fondo exterior. Una pulsación iniciada dentro y terminada fuera conserva el diálogo. El manejador delegado de `interface.js` cubre diálogos creados dinámicamente. El selector de columnas y distribución mantiene su cierre exterior propio.

## Verificación visual

Comparar mockup y Blade con el mismo navegador, ancho, tema, idioma y datos equivalentes. Comprobar tamaños, fuentes calculadas, colores, iconos, saltos de línea, separación y estados de interacción. Verificar escritorio y ventanas de 320, 390, 768 y 1024 px, con atención a desbordamientos, tablas desplazables y navegación móvil.

Comprobar el centrado geométrico y los cuatro cierres de modal, incluyendo un clic interior y un arrastre que termina fuera. Usar datos ficticios para capturas. Documentar las diferencias funcionales pendientes y evitar declarar fidelidad completa a partir de la portada.

Las comprobaciones de compilación son `npm run build` y `npm run docs:build`. Las pruebas de renderizado y errores complementan la revisión en navegador.

## Estado de la revisión del 8 de diciembre de 2026

La matriz de navegador completó 584 combinaciones con vistas Blade y datos ficticios. Cubrió 22 pantallas de administración, 12 de editor y 2 de usuario, según sus funciones, en los temas claro, oscuro y cristal, y anchos de 1440, 1024, 768, 390 y 320 px. Incluyó recorridos adicionales con textos largos, datos vacíos, errores de validación y delegaciones. Se verificaron renderizado, ausencia de desbordamiento de página y errores JavaScript, carga de Tom Select y visibilidad de navegación por rol.

Las rutas temporales recibieron los mismos nombres que las rutas de producción para activar sus recursos condicionales. La revisión detectó y corrigió un desbordamiento real de la selección múltiple en permisos a 320 px. Los selectores internos de Tom Select recuperaron su tamaño propio.

La comparación de estilos calculados confirmó la tipografía y los espacios del portal. En el resumen coincidieron también las dimensiones de la cabecera de bienvenida, el titular, la cuadrícula de cuatro métricas y sus tarjetas. Se revisaron capturas del portal, resumen, directorios, perfil y editores en los tres temas.

El resumen presenta formularios, dashboards, credenciales y usuarios para administradores. Para editores, muestra sus páginas editables, sus credenciales personales y sus borradores. La actividad administrativa usa una lista con detalles desplegables para conservar objetivo e IP. Los directorios mantienen sus columnas y acciones reales, con filtros, tablas, estados vacíos y recuentos dentro de una superficie compartida. Estas adaptaciones conectan la demostración con las funciones de la aplicación.

Las comprobaciones de galería, búsqueda, previsualización y selector de distribución cubrieron el centrado y cierre exterior en escritorio y móvil. Galería, búsqueda y previsualización verificaron además Escape, clic interior y arrastre desde dentro hacia fuera. La prueba funcional del editor cubrió petición de prueba, arrastre de campos, asignación, previsualización, redimensionado y edición JSON. El formulario publicado completó su envío con una respuesta simulada y el dashboard renderizó gráficos y tablas de datos.

Las capturas de formulario y dashboard de la portada se regeneraron desde las vistas reales con los estilos actualizados y datos ficticios. Las compilaciones de aplicación y documentación pasaron. La suite completa de 64 pruebas pasó sobre MySQL, con 291 aserciones. La verificación transaccional confirmó las mismas sumas de comprobación en las 18 tablas antes y después.

La revisión se realizó en Chrome. Los datos y las opciones propias de producción sustituyen a los registros y controles ficticios de la demostración.

## Textos e idiomas

La interfaz utiliza claves en inglés y catálogos JSON paralelos en `lang/en.json` y `lang/es.json`. Ambos contienen 527 claves tras la revisión lingüística. Mantener el mismo sentido, los parámetros como `:count` y `:name`, y las instrucciones de cada idioma. Los recuentos se resuelven con `trans_choice` para mostrar el singular y el plural. El editor JavaScript recibe sus traducciones desde `panel/pages/partials/page-builder-translations.blade.php`.

El mensaje de éxito predeterminado del formulario se genera en el idioma seleccionado durante su creación y se guarda con su configuración. Los títulos, etiquetas y respuestas definidos por los usuarios o por el servicio son contenido de cada aplicación.

La portada selecciona capturas españolas o inglesas según el idioma activo. Las variantes inglesas usan el sufijo `-en` en `public/img/` y muestran datos ficticios en inglés. Los avisos de publicación explican que un borrador permanece sin publicar y se gestiona desde el panel con permiso de edición.

Los mensajes de validación de los campos utilizados y la paginación tienen traducciones españolas en `lang/es/validation.php` y `lang/es/pagination.php`. El inglés utiliza los mensajes del framework. Las pruebas cubren la respuesta de validación del acceso, la paginación, los recuentos y los valores predeterminados en ambos idiomas. La revisión de navegador completó 88 combinaciones bilingües en escritorio y móvil, además de comprobar las capturas de portada y los títulos de acceso.
