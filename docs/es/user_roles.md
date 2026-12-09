# Roles y permisos de usuario

Laracloak distingue el rol de usuario del acceso a cada página. Los administradores gestionan la aplicación, los editores crean y mantienen páginas y los usuarios utilizan las páginas que tienen disponibles. Los tres pueden actualizar su perfil y tema.

| Rol | Capacidades |
| --- | --- |
| Administrador | Gestiona usuarios, grupos, categorías, credenciales compartidas y delegaciones a editores; crea y edita páginas; consulta las entradas recientes de auditoría. Tiene acceso a todas las páginas, sujeto a su publicación al abrirlas en la parte pública. |
| Editor | Accede al panel de trabajo, crea formularios y dashboards y edita las páginas para las que tiene permiso de edición. Puede crear y gestionar sus propias credenciales personales o usar una credencial compartida delegada específicamente. |
| Usuario | Abre y ejecuta las páginas publicadas para las que tiene permiso de vista; gestiona su propio perfil. |

Los usuarios que no son administradores no tienen acceso a páginas hasta que reciben un permiso. El acceso al panel depende del rol, no de pertenecer a un grupo. Abrir la URL pública de un borrador devuelve un 404, también a los administradores.

## Permisos de páginas y categorías

Un administrador puede conceder **Ver** y **Editar** sobre páginas o categorías, directamente a una persona o mediante grupos. Un permiso sobre una categoría se aplica a sus páginas. Los permisos directos y los de todos los grupos se combinan: basta con una concesión que coincida. Los formularios de permisos conceden Ver al seleccionar Editar.

Ver permite abrir y usar un formulario o dashboard publicado. Para editar la configuración también se requiere el rol de administrador o editor y permiso de edición. Un usuario con rol ordinario `user` no obtiene acceso al editor del panel por recibir un permiso de edición. Una página puede pertenecer a varias categorías; basta con tener acceso por cualquiera de ellas.

Por ejemplo, concede al grupo Soporte permiso de vista sobre la categoría Herramientas internas y añade una persona al grupo. Esa persona podrá abrir las páginas publicadas de la categoría sin permisos individuales en cada página. Revisa los accesos al mover páginas entre categorías o cambiar la pertenencia a grupos.


![Configuración de permisos de usuario](../assets/screenshots/permissions-es.png)

La pantalla indica actualmente que los permisos directos sobrescriben los de grupo; el acceso efectivo combina las concesiones de ambos, como se explica arriba.

## Credenciales y auditoría

El permiso para ver una página es independiente del permiso para gestionar una credencial. Por ejemplo, un editor puede conectar su credencial personal a una página que puede editar y todas las personas con acceso a la página publicada pueden ejecutar la integración sin ver su secreto. Las credenciales compartidas se pueden delegar para un editor, destino y método. Consulta [Proxy upstream](./upstream_proxy.md) para conocer titularidad, revocación y restricciones de ejecución.

Los administradores pueden consultar en el panel las entradas recientes de auditoría de configuración. Concede solo el acceso necesario y revisa conjuntamente los permisos de grupos, categorías y páginas.
