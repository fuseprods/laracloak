# Dashboards

Los dashboards muestran los datos que devuelve un servicio. Abre **Dashboards** en el panel, configura un destino GET o POST y una credencial opcional, y ejecuta una prueba contra un endpoint seguro. Usa la respuesta en el [editor visual](./page_editor.md) para crear y distribuir widgets; puedes cambiar las sugerencias en Propiedades. Guarda y publica la página y concede el acceso correspondiente.

La prueba realiza una petición real y su respuesta permanece en la sesión actual del editor. La configuración guardada contiene ajustes y rutas de los widgets, no el payload de muestra. Los filtros eliminan recursivamente las claves configuradas de las respuestas JSON.

![Ejemplo de dashboard](../assets/dashboard-current-es.png)

## Ejemplo paso a paso: un dashboard de calidad

1. En **Dashboards**, crea una página e indica la URL del servicio. La petición de prueba es real: utiliza un servicio de pruebas y datos ficticios.

![Editor de dashboard al crear](../assets/screenshots/dashboard-editor-es.png)

2. Pulsa **Probar conexión**. El árbol de datos recibidos muestra las claves de la respuesta. En este ejemplo, `produccion` contiene categorías y una serie numérica.
3. Añade tres filas de **3, 2 y 1 columnas**. En la primera coloca un KPI de rendimiento y dos gráficos; en la segunda, otros dos gráficos; en la tercera, una tabla. Asigna `rendimiento` al KPI, `produccion` a los gráficos y `inspecciones` a la tabla. Para los gráficos, selecciona **Barras**, **Línea**, **Donut** y **Tarta**. La celda seleccionada y sus propiedades se ven a la derecha:

![Configuración de gráficos y propiedades](../assets/screenshots/walk-dashboard-config-es.png)

4. Abre **Vista previa**. El KPI muestra el porcentaje de lotes aprobados y su variación; los gráficos ocupan las dos primeras filas y la tabla aprovecha el ancho completo de la última. Los mismos valores aparecen como barras, línea, anillo y sectores; cambiar el tipo modifica la representación, no los datos. Esta captura usa una respuesta simulada para el ejemplo.

![Resultado de cuatro tipos de gráfico](../assets/screenshots/walk-dashboard-result-es.png)

5. Revisa las etiquetas y la tabla accesible de datos de cada gráfico. Guarda, configura el acceso y publica cuando esté listo. También hay variantes de área y medidor; necesitan datos adecuados al tipo elegido.

## Widgets y datos

Usa el selector visual o configura la lista `widgets` en el JSON avanzado:

| Tipo | Entrada / uso |
| --- | --- |
| `kpi` / `stat-card` | Un valor simple o un objeto con `value` y `delta` opcional. |
| `sparkline` | Un objeto con `value` e `history` numérico. |
| `progress-card` | Un número de 0 a 100. |
| `alert-card` | Un texto o un objeto con `title`, `status` y `time` opcional. |
| `chart` | Un gráfico con subtipo `line`, `bar`, `area`, `pie`, `donut` o `gauge`. |
| `gauge` | Un indicador numérico, opcionalmente con `units`. |
| `table` / `leaderboard` | Una lista de filas; `columns` permite elegir campos y etiquetas. La columna `#` de leaderboard muestra la posición. |
| `timeline` | Una lista de objetos con `time`, `title`, `desc` y `type` opcionales. |
| `log-stream` | Una lista de objetos con `time`, `level` y `message`. |
| `info` | Texto estático con `label`, `value` y opcionalmente `desc` y `status`. |
| `break` / `none` | Comenzar otra fila / conservar una celda vacía. |

El widget HTML está deshabilitado. Los valores del servicio se tratan como datos. Las claves usan rutas separadas por puntos, como `server.cpu` o `items.0.name`; si la respuesta raíz es un array se usa su primer elemento como raíz.

Por ejemplo, esta configuración asigna un número y una tabla:

```json
{
  "title": "Resumen del servicio",
  "widgets": [
    { "type": "kpi", "key": "active", "label": "Activos" },
    { "type": "table", "key": "jobs", "label": "Trabajos", "columns": [
      { "key": "name", "label": "Nombre" },
      { "key": "status", "label": "Estado" }
    ] }
  ]
}
```

El servicio puede responder:

```json
{
  "active": 12,
  "jobs": [
    { "name": "Importación", "status": "En curso" },
    { "name": "Exportación", "status": "En espera" }
  ]
}
```

Los gráficos usan Apache ECharts y ofrecen una tabla **Datos del gráfico**. Un gráfico de líneas puede usar un valor como `{ "categories": ["Lun", "Mar"], "series": [{ "name": "Visitas", "data": [120, 400] }] }`; los circulares admiten una lista numérica o categorías con una serie numérica. Un indicador acepta un número o un objeto con `value`.

## Actualización

En **Configuración de conexión**, selecciona el intervalo predeterminado de **Actualización automática**. **Desactivado** evita las actualizaciones programadas; el dashboard se carga al abrirlo. El dashboard publicado también permite pausar/reanudar, elegir el intervalo y actualizar manualmente. Elige un intervalo adecuado a la capacidad del servicio.
