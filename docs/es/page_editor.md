# Editor visual de páginas

Los formularios y dashboards tienen pantallas independientes de creación y edición en **Formularios** y **Dashboards** del panel. Ambos usan un constructor visual y ofrecen **Avanzado (JSON)** para editar directamente la misma configuración. Para volver al modo visual, la configuración debe ser un objeto JSON; `fields` en formularios o `widgets` en dashboards debe ser una lista de objetos con un `type`.

## Prueba de conexión

Introduce la URL de destino y el método, selecciona una credencial opcional en **Configuración de conexión** y pulsa **Ejecutar prueba**. La prueba realiza una petición real al servicio, por lo que conviene usar un endpoint y datos de prueba seguros. Una respuesta JSON correcta rellena **Entrada disponible**; despliega **Esquema** o cambia a **JSON** para inspeccionarla. Cambiar destino, método, credencial o filtros borra los datos de prueba. La respuesta se conserva durante la sesión del editor; la configuración guardada contiene rutas y distribución, no el payload de prueba.

Los filtros de claves son nombres separados por comas que se eliminan recursivamente de las respuestas JSON. No son una lista de claves que conservar. Evita datos sensibles reales en ejemplos y capturas.

![Editor y cuadrícula de dashboard](../assets/screenshots/dashboard-editor-es.png)

![Esquema del dashboard tras probar la conexión](../assets/screenshots/dashboard-schema-es.png)

## Distribución del dashboard

1. Añade una fila y selecciona su estructura (de una a seis columnas, incluidos diseños asimétricos).
2. Arrastra un campo del esquema a una celda para sugerir un widget. También puedes seleccionar una celda y pulsar un campo, o seleccionar un tipo en **Propiedades**.
3. Edita el tipo, la clave de datos, la etiqueta y los ajustes disponibles en **Propiedades**. Las sugerencias se basan en la muestra y pueden necesitar cambios.
4. Arrastra un widget entre celdas o selecciona **Mover a otra celda** y después el destino. El movimiento de widgets de dashboard intercambia las celdas. Al reducir columnas, los widgets restantes pasan a otra fila.
5. Abre **Vista previa** para comprobar la distribución con los datos actuales de prueba y guarda. La vista previa no publica la página.

Las claves usan nombres separados por puntos, por ejemplo `stats.total` o `items.0.name`; si la raíz es un array se usa su primer elemento. Consulta las estructuras de widgets en la [guía de dashboards](./dashboards.md).

## Distribución del formulario

Añade filas, elige la estructura y configura el tipo y propiedades de cada campo. El selector visual incluye texto, área de texto, selección, archivo, valoración, número, correo y fecha. Puedes reorganizar filas y campos arrastrándolos. Consulta la [guía de formularios](./forms.md) para el envío y la configuración.

## Configuración guardada

La lista `fields` o `widgets` guardada usa entradas `break` para comenzar filas, con un `layout` opcional como `1fr 2fr`. Las celdas vacías se representan con marcadores `none`. Por ejemplo:

```json
{
  "title": "Resumen de clientes",
  "widgets": [
    { "type": "kpi", "key": "total", "label": "Total" },
    { "type": "break", "layout": "1fr 2fr" },
    { "type": "chart", "key": "history", "label": "Crecimiento", "subtype": "area" },
    { "type": "none" }
  ]
}
```

Antes de publicar, define el slug y el estado de publicación y solicita al administrador la configuración de acceso. Una página sin publicar sigue siendo gestionable por editores autorizados en el panel, pero su URL frontend devuelve 404.
