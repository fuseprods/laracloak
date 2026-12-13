# 📝 Guía de Formularios (Forms)

Los Formularios en Laracloak permiten capturar datos del usuario y enviarlos de forma segura a un servicio upstream (como n8n, Make o un API propia) sin exponer la URL de destino ni las credenciales.

Usa el editor para configurar y probar la conexión, distribuir los campos y definir la publicación y los permisos. **Avanzado (JSON)** permite editar directamente esa configuración. Puedes volver al editor visual después de aplicar un JSON válido.

![Ejemplo de formulario publicado](../assets/form-current-es.png)

## Ejemplo paso a paso: solicitud de inspección

1. En **Formularios**, crea una página y configura la conexión con un servicio de pruebas. Añade título y descripción.

![Editor de formulario al crear](../assets/screenshots/form-editor-es.png)

2. Crea una fila de dos columnas: un campo de texto obligatorio para el número de lote y un desplegable para la prioridad. Añade otra fila con un área de texto obligatoria para los detalles. En el editor puedes modificar etiquetas, opciones y qué campos son obligatorios:

![Configuración de campos y filas](../assets/screenshots/walk-form-config-es.png)

3. Guarda la configuración, define el acceso y publica. Al abrir la página autorizada, las dos primeras columnas y el campo de detalles aparecen así:

![Resultado del formulario publicado](../assets/screenshots/walk-form-result-es.png)

El asterisco indica los campos obligatorios. Prueba el envío con datos ficticios y confirma el resultado con el servicio de pruebas antes de utilizarlo con datos reales.

## Estructura de Configuración (JSON)

El campo "UI Configuration" define cómo se renderiza el formulario.

### Esquema Básico
```json
{
  "title": "Solicitud de Soporte",
  "description": "Por favor, completa los datos para ayudarte.",
  "submit_label": "Enviar Ticket",
  "fields": [
    {
      "name": "asunto",
      "label": "Asunto de la consulta",
      "type": "text",
      "placeholder": "Ej: Problema con acceso",
      "required": true
    },
    {
      "name": "categoria",
      "label": "Categoría",
      "type": "select",
      "options": ["Técnico", "Facturación", "Otros"],
      "required": true
    },
    {
      "name": "mensaje",
      "label": "Detalles",
      "type": "textarea",
      "placeholder": "Explica tu problema...",
      "required": false
    }
  ]
}
```

## Propiedades de los Campos

| Propiedad | Descripción |
| :--- | :--- |
| `name` | Usa un nombre único como `user_email`. Utiliza letras, cifras, guiones o guiones bajos. El nombre no puede contener solo cifras. JSON conserva los puntos como caracteres literales, pero PHP los sustituye por guiones bajos en formularios multipart. |
| `label` | Texto que verá el usuario encima del campo. |
| `type` | El editor visual ofrece `text`, `textarea`, `select`, `file`, `rating`, `number`, `email` y `date`. |
| `placeholder` | Texto de ayuda dentro del campo. |
| `required` | `true` o `false`. El servidor comprueba todos los campos obligatorios. |
| `options` | Para `select`, usa textos u objetos con `value` y `label`. El valor enviado debe coincidir con uno de los textos configurados o con el `value` del objeto. |

Para valorar un elemento, selecciona una estrella o pulsa Tab para llegar al grupo y usa las flechas para elegir un valor. Si omites una valoración obligatoria, el navegador te pide que elijas de 1 a 5 estrellas antes de enviar el formulario. Puedes dejar las valoraciones opcionales en blanco. Los formularios existentes aplican estas comprobaciones sin necesidad de volver a guardarlos.

## Validación del envío

Laracloak comprueba los datos antes de contactar con el servicio. Devuelve **HTTP 422** si los datos no son válidos, por ejemplo, si hay campos no declarados, listas u objetos anidados. Los elementos de diseño `break` y `none` no admiten datos. Laracloak nunca reenvía los controles reservados `_token` y `_method`.

| Campo | Datos admitidos |
| --- | --- |
| `text`, `textarea` | Texto UTF-8. Solo `textarea` admite varias líneas. |
| `email` | Una dirección de correo válida |
| `date` | Una fecha válida en formato `AAAA-MM-DD` |
| `number` | Un número finito |
| `rating` | Un número entero del 1 al 5 |
| `file` | Un archivo de hasta **5 MiB** (5.242.880 bytes) por campo. La subida requiere POST. PHP o el servidor web pueden aplicar un límite inferior. |

Si no seleccionas ningún archivo, el navegador envía JSON sin adjuntos. Si mantienes un formulario antiguo o un cliente propio, revisa los nombres, tipos y valores de las opciones guardadas. Elimina los parámetros adicionales y omite los campos de archivo vacíos en el JSON. Consulta los límites de solicitudes y respuestas en [Proxy upstream](./upstream_proxy.md).

### Qué recibe el servicio

Laracloak reconstruye cada envío a partir de los campos guardados. Cada cadena admite hasta 64 KiB. En los campos de texto y áreas de texto, el formato básico se convierte en texto plano. Por ejemplo, `<strong>Uno</strong> &amp; dos` se convierte en `Uno & dos`. Los enlaces conservan el texto visible. Laracloak elimina los atributos, normaliza los saltos de línea y conserva la puntuación habitual de nombres como `O'Neil`. Los elementos activos, el marcado no admitido, los caracteres de control ocultos y los delimitadores de plantillas como las llaves dobles provocan el rechazo del envío completo. Si aparece un error de validación, corrige los valores y vuelve a enviarlos.

Todos los formularios bloquean por defecto las extensiones peligrosas, entre ellas las de ejecutables, scripts, contenido web activo y documentos con macros. El proxy comprueba cada extensión sin distinguir mayúsculas de minúsculas. Por ejemplo, rechaza `informe.PHP.txt` y admite `informe.v2.pdf`, `archivo.tar.gz`, extensiones desconocidas y nombres sin extensión.

El proxy conserva el nombre original del archivo, incluidas las tildes, mayúsculas, versiones y extensiones. Por ejemplo, `ACME_Área 02 [v2.1].CSV` llega al servicio sin cambios. El proxy transmite el archivo como `application/octet-stream`.

Usa un nombre de hasta 255 bytes. Se rechazan con HTTP 422 las rutas, los caracteres de control, los nombres de dispositivo reservados, las secuencias de escape de URL, los espacios o puntos al principio o al final y caracteres como las comillas dobles. El servicio receptor debe gestionar los nombres duplicados y elegir una ruta de almacenamiento segura.

**Trata los adjuntos como datos no fiables.** El proxy comprueba los metadatos y transmite los bytes sin modificarlos. No inspecciona, ejecuta ni analiza el contenido. Una extensión permitida no garantiza que el archivo sea seguro. Guarda los adjuntos fuera de directorios ejecutables y aplica los controles de seguridad del servicio receptor antes de procesarlos.

## Handlers de Éxito (Propiedades de la Página)

Más allá del JSON, al crear un Formulario puedes configurar:

1.  **Success Message**: Un mensaje que se mostrará en un cuadro verde al usuario tras el envío exitoso.
    *   *Ejemplo*: "¡Gracias! Hemos recibido tu solicitud correctamente."
2.  **Redirect URL**: Una URL a la que el navegador enviará al usuario automáticamente tras 2 segundos de éxito.
    *   *Ejemplo*: `https://miempresa.com/gracias`

## Ejemplo Completo: Registro de Evento

**Configuración JSON:**
```json
{
  "title": "Inscripción Webinar AI",
  "submit_label": "Reservar mi plaza",
  "fields": [
    {
      "name": "user_email",
      "label": "Email Corporativo",
      "type": "email",
      "required": true
    },
    {
      "name": "job_title",
      "label": "Cargo actual",
      "type": "text",
      "placeholder": "Ej: CTO, Developer..."
    },
    {
      "name": "newsletter",
      "label": "Deseo suscribirme",
      "type": "select",
      "options": ["Sí", "No"]
    }
  ]
}
```

**Comportamiento:**
Al pulsar "Reservar mi plaza", Laracloak:
1.  Recoge `user_email`, `job_title` y `newsletter`.
2.  Añade las credenciales configuradas (si las hay).
3.  Hace un POST al **Destination URL**.
4.  Si la respuesta del servicio es correcta, muestra el **mensaje de éxito** configurado y redirige si se ha definido una **URL de redirección** válida.
