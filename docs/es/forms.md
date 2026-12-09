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
| `name` | El ID del campo que se enviará al upstream (ej: `email`). |
| `label` | Texto que verá el usuario encima del campo. |
| `type` | El editor visual ofrece `text`, `textarea`, `select`, `file`, `rating`, `number`, `email` y `date`. |
| `placeholder` | Texto de ayuda dentro del campo. |
| `required` | `true` o `false`. La mayoría de campos usan validación nativa del navegador; comprueba por separado las valoraciones, pues actualmente no se les aplica la validación obligatoria. |
| `options` | (Solo para `select`) Textos u objetos con `value` y `label`. |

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
