# Creación de páginas

Laracloak ofrece [formularios](./forms.md) para enviar datos a un servicio y [dashboards](./dashboards.md) para mostrar los datos que devuelve. Ambos comparten modelo de página, slug y sistema de permisos.


![Crear un formulario](../assets/screenshots/form-editor-es.png)

## Crear y publicar

1. Inicia sesión como administrador o editor y abre **Formularios** o **Dashboards** en el panel. Elige **Crear**.
2. Introduce la URL de destino y el método: los formularios usan POST; los dashboards admiten GET o POST. Selecciona una credencial si es necesaria. Un editor puede usar su propia credencial personal o una credencial compartida delegada para ese destino y método. Consulta [Proxy Upstream](./upstream_proxy.md).
3. Ejecuta una prueba de conexión con un endpoint seguro: la petición es real. Configura campos o widgets con el [editor visual](./page_editor.md) o el JSON avanzado.
4. Define el slug y decide si publicar. Los administradores pueden asignar categorías y, después de crear la página, configurar permisos individuales o de grupo en su pantalla de edición. Un editor que crea una página recibe permisos de visualización y edición sobre ella.
5. Guarda y comprueba la página publicada como usuario autorizado en `/front/{slug}`.

El frontend requiere autenticación, publicación y permiso de visualización. Una página sin publicar devuelve 404 incluso a administradores y editores; los editores autorizados pueden seguir gestionándola en el panel. El permiso puede proceder de la página o de sus categorías; editar implica visualizar. Consulta [Roles y permisos](./user_roles.md) para más detalles.

Las pruebas de conexión pueden mostrar el esquema de respuesta en el editor. Los filtros configurados eliminan recursivamente las claves coincidentes; no presupongas que una respuesta de prueba carece de información sensible. Los usuarios autorizados a ver una página pueden ejecutarla si utiliza una credencial personal, que sigue perteneciendo a su creador.
