# Proxy upstream

Los usuarios pueden abrir y ejecutar las páginas publicadas para las que tienen permiso de vista. El navegador envía la solicitud a Laracloak, que comprueba el destino y realiza la petición upstream desde el servidor.

## Destinos y credenciales

- Usa HTTPS para destinos públicos y solicitudes con credenciales. Selecciona POST para formularios y GET o POST para dashboards.
- Los administradores crean las credenciales compartidas en **Panel → Credenciales**. Laracloak admite autenticación básica, cabeceras personalizadas y JWT. Define los hosts admitidos en cada credencial: una lista vacía no permite ningún destino. En las compartidas, un comodín como `*.example.com` admite sus subdominios, pero no el dominio raíz `example.com`.
- Para delegar una credencial compartida, abre **Delegaciones de editores** y selecciona el editor, la URL exacta y el método HTTP. Cada delegación está vinculada al editor, la credencial, la URL canónica y el método; no revela el secreto ni concede permiso de edición de la página. Permite seleccionar la integración y probarla desde el panel. Revocarla impide nuevos usos de esa delegación; una integración guardada sin cambios permanece en la página y las páginas publicadas pueden seguir ejecutándola según la política del proxy.


![Crear una credencial](../assets/screenshots/credentials-es.png)

### Credenciales personales

Los editores pueden registrar sus propias credenciales en **Panel → Mis credenciales** y seleccionarlas en los formularios y dashboards que pueden editar. Indica nombres de host exactos o direcciones IP. Los usuarios con permiso de vista pueden ejecutar la integración de una página publicada.

Solo el propietario puede gestionar su credencial personal o seleccionarla para otra integración. Otro editor autorizado puede mantener sin cambios una integración ya guardada en la página. El propietario puede cambiar el secreto o desactivar su credencial. La desactivación bloquea las nuevas ejecuciones en todas las páginas vinculadas. Una credencial personal también deja de estar disponible si su propietario deja de tener el rol de editor o administrador. Para eliminarla, retírala antes de esas páginas. Los campos de credenciales se cifran en reposo; no compartas secretos en documentación ni logs.

## Servicios privados

El operador puede autorizar un origen privado y sus rangos de direcciones. Especifica el esquema, el nombre DNS y el puerto si difiere del estándar. Usa el CIDR privado del servicio. Por ejemplo:

```dotenv
UPSTREAM_PRIVATE_ORIGINS='{"https://worker.internal.example:8443":["10.20.30.0/24"]}'
```

Todas las direcciones resueltas deben pertenecer a los rangos configurados. Se admiten IPv4 de RFC 1918 e IPv6 local única. El proxy bloquea las direcciones de loopback y link-local, utiliza la dirección validada y rechaza redirecciones. Para HTTP privado sin credenciales, autoriza ese origen HTTP exacto.

## Límites de solicitudes y respuestas

Los envíos de formularios, las actualizaciones de dashboards y las pruebas de conexión del editor comparten un único límite de **60 solicitudes por minuto y usuario**. Las actualizaciones automáticas también cuentan. Si recibes **HTTP 429**, espera los segundos que indica la cabecera `Retry-After`. Aumenta el intervalo de actualización si tienes varios dashboards abiertos.

Los formularios solo admiten [campos configurados](./forms.md). Las actualizaciones de dashboards no admiten parámetros del usuario. Si un cliente antiguo envía datos adicionales, retíralos antes de volver a intentarlo.

Trata los valores recibidos como datos durante toda la automatización. Usa consultas parametrizadas, codifica cada salida según su destino y separa los datos de las instrucciones ejecutables. El proxy convierte el formato a texto plano y comprueba los metadatos de los adjuntos. El servicio receptor sigue siendo responsable del uso de esos valores y del tratamiento del contenido de los archivos.

Las páginas publicadas y las pruebas del editor limitan las respuestas a **5 MiB** (5.242.880 bytes) durante la transferencia y tras la descompresión, incluso si falta la cabecera `Content-Length`. Si la respuesta supera el límite, Laracloak interrumpe la transferencia y devuelve un error genérico sin mostrar ninguna parte del contenido. Las páginas publicadas devuelven **HTTP 503** y las pruebas de conexión, **HTTP 422**. Reduce la cantidad de datos o el tamaño de los archivos que devuelve el servicio.

## Respuestas y diagnóstico

Laracloak filtra claves JSON como `headers`, `webhookUrl`, `executionMode`, `stack`, `debug` y `request`. Añade filtros separados por comas para campos propios de cada integración. Configura la automatización para que devuelva solo los datos que la audiencia de la página deba ver.

Los formularios muestran texto plano y formatos permitidos de imagen, audio y vídeo. El contenido activo se ofrece como descarga. El diagnóstico del panel muestra JSON filtrado o un error genérico y comparte la política de salida del proxy.
