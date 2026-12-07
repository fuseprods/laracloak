const dashboardWidgetTypes = {
    kpi: { label: 'Indicador', symbol: '#', settings: ['desc'] },
    'alert-card': { label: 'Alerta', symbol: '!', settings: ['status'] },
    chart: { label: 'Gráfico', symbol: '▥', settings: ['subtype', 'height'] },
    sparkline: { label: 'Minigráfico', symbol: '⌁', settings: [] },
    'progress-card': { label: 'Progreso', symbol: '▰', settings: [] },
    gauge: { label: 'Medidor', symbol: '◔', settings: ['units'] },
    table: { label: 'Tabla', symbol: '▤', settings: ['columns'] },
    leaderboard: { label: 'Clasificación', symbol: '▤', settings: ['columns'] },
    timeline: { label: 'Cronología', symbol: '◷', settings: [] },
    'log-stream': { label: 'Registro', symbol: '≡', settings: [] },
    info: { label: 'Información fija', symbol: 'i', settings: ['value', 'desc', 'status'] },
};

const dashboardLayouts = [
    ['1fr', '1 columna'], ['1fr 1fr', '2 columnas · 50 / 50'],
    ['1fr 2fr', '2 columnas · 33 / 67'], ['2fr 1fr', '2 columnas · 67 / 33'],
    ['1fr 3fr', '2 columnas · 25 / 75'], ['3fr 1fr', '2 columnas · 75 / 25'],
    ['1fr 1fr 1fr', '3 columnas iguales'], ['1fr 2fr 1fr', '3 columnas · centro ancho'],
    ['2fr 1fr 1fr', '3 columnas · izquierda ancha'], ['1fr 1fr 2fr', '3 columnas · derecha ancha'],
    ['1fr 4fr 1fr', '3 columnas · centro 2/3'], ['1fr 1fr 1fr 1fr', '4 columnas iguales'],
    ['2fr 1fr 1fr 2fr', '4 columnas · extremos anchos'],
    ['1fr 1fr 1fr 1fr 1fr', '5 columnas iguales'], ['1fr 1fr 1fr 1fr 1fr 1fr', '6 columnas iguales'],
];

const dashboardBuilderSample = {
    qc: {
        health: { title: 'Revisión pendiente', status: 'warning', time: 'Dos lotes por inspeccionar' },
        kpis: { reject_rate: { value: '2,4 %', delta: { value: '↓ 0,3 pp', color: 'success' } }, batch_yield: { value: '97,6 %', delta: { value: '↑ 0,3 pp', color: 'success' } }, inspected: 128 },
        trends: { reject_rate: { value: 2.4, history: [5, 6, 3.5, 4, 2.9, 3.5, 2.4] } },
        progress: { inspections: 78 },
        charts: {
            volume: { series: [{ name: 'Lotes', data: [18, 30, 25, 40, 35, 54, 46] }], categories: ['L', 'M', 'X', 'J', 'V', 'S', 'D'] },
        },
        recent_inspections: [
            { lote: 'L-1048', linea: 'Línea A', estado: 'Aprobado' },
            { lote: 'L-1049', linea: 'Línea C', estado: 'En revisión' },
            { lote: 'L-1050', linea: 'Línea B', estado: 'Aprobado' },
            { lote: 'L-1051', linea: 'Línea A', estado: 'Pendiente' },
        ],
        top_defect_causes: [{ label: 'Acabado', value: 8 }, { label: 'Medidas', value: 3 }, { label: 'Etiquetado', value: 2 }],
        capa_timeline: [{ time: '10:24', title: 'Inspección iniciada' }, { time: '11:10', title: 'Lote aprobado' }],
        notes: [{ level: 'warn', time: '11:20', message: 'Revisar el lote L-1049' }, { level: 'info', time: '11:35', message: 'Seguimiento a las 16:00' }],
    },
};

const dashboardWidgetOptions = Object.entries(dashboardWidgetTypes).map(([type, definition]) => [type, definition.label]);
const dashboardEqualColumns = count => Array(count).fill('1fr').join(' ');
const dashboardLabel = key => {
    const name = key.split('.').at(-1).replace(/[_-]+/g, ' ');
    return name.charAt(0).toUpperCase() + name.slice(1);
};

function dashboardRow(layout, widgets = []) {
    return { layout, cells: Array.from(layout.split(' '), (_, index) => widgets[index] || null) };
}

function createDashboardBuilder(editing) {
    const rows = editing ? [
        dashboardRow('1fr 1fr 1fr', [
            { type: 'alert-card', label: 'Estado de calidad', key: 'qc.health', status: 'warning' },
            { type: 'kpi', label: 'Tasa de rechazo', key: 'qc.kpis.reject_rate', desc: 'Últimas 24 h' },
            { type: 'kpi', label: 'Rendimiento', key: 'qc.kpis.batch_yield', desc: 'Lotes aprobados / total' },
        ]),
        dashboardRow('2fr 1fr', [
            { type: 'chart', label: 'Volumen semanal', key: 'qc.charts.volume', subtype: 'bar' },
            { type: 'progress-card', label: 'Inspecciones', key: 'qc.progress.inspections' },
        ]),
        dashboardRow('1fr 1fr', [
            { type: 'table', label: 'Últimas inspecciones', key: 'qc.recent_inspections' },
            null,
        ]),
    ] : [dashboardRow('1fr 1fr 1fr')];
    return {
        rows, selected: editing ? { row: 0, col: 1 } : null,
        response: editing ? { raw: dashboardBuilderSample, payload: dashboardBuilderSample, source: 'Ejemplo precargado' } : null,
        expanded: new Set(['qc', 'qc.kpis']), responseView: 'schema', moveFrom: null, testPending: false,
    };
}

function dashboardConfig(model) {
    return {
        title: model.name,
        widgets: model.dashboard.rows.flatMap(row => [
            { type: 'break', layout: row.layout },
            ...row.cells.map(widget => widget || { type: 'none' }),
        ]),
    };
}

function applyDashboardConfig(state, widgets) {
    const groups = [{ marker: null, widgets: [] }];
    for (const widget of widgets) {
        if (widget.type === 'break') groups.push({ marker: widget, widgets: [] });
        else groups.at(-1).widgets.push(widget.type === 'none' ? null : { ...widget });
    }

    state.rows = groups.flatMap(({ marker, widgets: cells }) => {
        if (!marker && !cells.length) return [];
        const layout = typeof marker?.layout === 'string' ? marker.layout.trim().replace(/\s+/g, ' ') : '';
        const explicit = /^(?:[1-9]\d*fr)(?: [1-9]\d*fr){0,5}$/.test(layout) ? layout : '';
        const columns = Number(marker?.columns);
        const count = explicit ? explicit.split(' ').length : (Number.isInteger(columns) && columns >= 1 && columns <= 6 ? columns : Math.max(1, Math.min(6, cells.length)));
        const rows = [dashboardRow(explicit || dashboardEqualColumns(count), cells.slice(0, count))];
        for (let index = count; index < cells.length; index += count) {
            rows.push(dashboardRow(dashboardEqualColumns(count), cells.slice(index, index + count)));
        }
        return rows;
    });
    state.selected = null;
    state.moveFrom = null;
}

function dashboardRead(state, key) {
    if (!key || typeof key !== 'string') return undefined;
    return key.split('.').reduce((value, part) => (
        value && typeof value === 'object' && Object.hasOwn(value, part) ? value[part] : undefined
    ), state.response?.payload);
}

function dashboardCell(state, position) {
    return position && state.rows[position.row]?.cells[position.col];
}

function dashboardSameCell(first, second) {
    return first && second && first.row === second.row && first.col === second.col;
}

function dashboardWidgetFor(key, value) {
    const name = key.split('.').at(-1);
    const label = typeof value?.label === 'string' ? value.label : dashboardLabel(key) || key;
    if (Array.isArray(value)) {
        if (value.length && value.every(item => typeof item === 'number')) return { type: 'chart', label, key, subtype: 'line' };
        if (/timeline|cronolog/i.test(name)) return { type: 'timeline', label, key };
        if (value.length && value.every(item => typeof item?.message === 'string')) return { type: 'log-stream', label, key };
        if (value.length && value.every(item => typeof item?.rank === 'number')) return { type: 'leaderboard', label, key };
        if (value.some(item => item && typeof item === 'object')) return { type: 'table', label, key };
        return { type: 'table', label, key };
    }
    if (value && typeof value === 'object') {
        if (Array.isArray(value.series)) return { type: 'chart', label, key, subtype: 'line' };
        if (Array.isArray(value.history)) return { type: 'sparkline', label, key };
        if (value.status || (value.title && value.message)) return { type: 'alert-card', label, key, status: 'info' };
        if (Object.hasOwn(value, 'value')) return { type: 'kpi', label, key };
        return { type: 'table', label, key };
    }
    const type = typeof value === 'number' && /(?:^|\.)(?:progress|progreso)(?:\.|$)/i.test(key) ? 'progress-card' : 'kpi';
    return { type, label, key };
}

function dashboardAssign(state, target, key) {
    const value = dashboardRead(state, key);
    if (value === undefined) return null;
    if (!target) {
        const row = state.rows.findIndex(group => group.cells.includes(null));
        if (row >= 0) target = { row, col: state.rows[row].cells.indexOf(null) };
        else {
            state.rows.push(dashboardRow('1fr 1fr'));
            target = { row: state.rows.length - 1, col: 0 };
        }
    }
    const cells = state.rows[target.row].cells;
    const current = cells[target.col];
    cells[target.col] = current && current.type !== 'info' ? { ...current, key } : dashboardWidgetFor(key, value);
    state.selected = target;
    state.moveFrom = null;
    return cells[target.col];
}

const dashboardText = value => escapeHTML(value && typeof value === 'object' ? JSON.stringify(value) : value);
const dashboardPositionAttrs = ({ row, col }) => `data-row="${row}" data-col="${col}"`;

function dashboardSchemaBranch(state, value, parent = '', bindable = true) {
    if (!value || typeof value !== 'object') return '';
    return `<ul class="dashboard-schema-list">${Object.entries(value).map(([name, entry]) => {
        const path = parent ? `${parent}.${name}` : name;
        const assignable = bindable && !!name && !name.includes('.');
        const children = entry && typeof entry === 'object' && Object.keys(entry).length;
        const expanded = !!children && state.expanded.has(path);
        const type = Array.isArray(entry) ? `lista [${entry.length}]` : entry === null ? 'nulo' : ({
            object: 'objeto', number: 'número', string: 'texto', boolean: 'booleano',
        })[typeof entry];
        const label = Array.isArray(value) ? `[${name}]` : name;
        const inner = `<span class="dashboard-schema-key">${escapeHTML(label)}</span><small>${type}</small>`;
        const binding = assignable
            ? `<button type="button" class="dashboard-schema-field" data-action="dashboard-field" data-field-path="${escapeHTML(path)}" draggable="true" title="${escapeHTML(path)}" aria-label="Asignar ${escapeHTML(path)}">${inner}</button>`
            : `<span class="dashboard-schema-field" title="Esta clave no se puede vincular por ruta de puntos.">${inner}</span>`;
        return `<li><div class="dashboard-schema-node">${children ? `<button type="button" class="dashboard-schema-toggle" data-action="dashboard-expand" data-field-path="${escapeHTML(path)}" aria-label="${expanded ? 'Contraer' : 'Expandir'} ${escapeHTML(label)}" aria-expanded="${expanded}"><span aria-hidden="true">›</span></button>` : '<span></span>'}${binding}</div>${expanded ? dashboardSchemaBranch(state, entry, path, assignable) : ''}</li>`;
    }).join('')}</ul>`;
}

function dashboardInputPanel(state) {
    const response = state.response;
    const schema = response?.payload && typeof response.payload === 'object' && Object.keys(response.payload).length;
    const view = state.responseView;
    return `<section class="card dashboard-input-panel" aria-labelledby="dashboard-input-title">
        <div class="dashboard-panel-head"><h2 id="dashboard-input-title">Datos recibidos</h2><p>Arrastra un campo a la cuadrícula o púlsalo para vincularlo a la celda seleccionada.</p></div>
        ${response ? `<div class="dashboard-response-tabs" role="group" aria-label="Formato de la respuesta">
            ${[['schema', 'Esquema'], ['json', 'JSON']].map(([key, title]) => control(title, 'dashboard-response-view', '', `data-view="${key}" aria-pressed="${view === key}"`)).join('')}
        </div><div class="dashboard-response-body" data-dashboard-tree>${view === 'schema'
            ? (schema ? dashboardSchemaBranch(state, response.payload) : '<p class="muted small">La respuesta no contiene campos vinculables.</p>')
            : `<pre tabindex="0" aria-label="JSON recibido">${escapeHTML(JSON.stringify(response.raw, null, 2))}</pre>`}</div>`
            : `<div class="dashboard-response-empty"><span class="dashboard-panel-icon">${icon('grid')}</span><strong>Sin respuesta de prueba</strong><p>Prueba la conexión o pega un JSON para ver sus campos.</p></div>`}
    </section>`;
}

function dashboardTestPanel(model, full = false) {
    const state = model.dashboard;
    const response = state.response;
    const status = state.testPending ? 'Probando…' : (response?.source || 'Sin probar');
    const options = full ? '' : `<div class="dashboard-test-fields">
        ${selectField('Método', 'method', ['GET', 'POST'], model.method, 'data-model-property')}
        ${inputField('URL del servicio', 'destination', model.destination, { type: 'url', placeholder: 'https://servicio.example.test/resumen', attributes: 'data-model-property' })}
    </div>`;
    return `<section class="card dashboard-test" data-dashboard-test aria-labelledby="dashboard-test-title">
        <div class="dashboard-test-heading"><span class="dashboard-panel-icon">${icon('chart')}</span>
            <div><h2 id="dashboard-test-title">Prueba de conexión</h2><p>Carga una respuesta simulada o pega el JSON de tu servicio.</p></div>
            <span class="dashboard-test-status" role="status">${badge(status, response && !state.testPending ? 'teal dot' : 'blue')}</span>
        </div>
        <div class="dashboard-test-controls ${full ? 'dashboard-test-controls-compact' : ''}">${options}
            <div class="dashboard-test-actions">
                ${control('Pegar JSON', 'dashboard-paste', 'compact')}
                ${control(state.testPending ? 'Probando…' : 'Probar conexión', 'dashboard-test', 'primary compact', state.testPending ? 'aria-disabled="true"' : '')}
            </div>
        </div>
    </section>`;
}

function dashboardChartSample(points, config, categories) {
    const values = points.slice(0, 12).map(value => Array.isArray(value) ? value[1] : value?.y ?? value)
        .map(value => typeof value === 'number' || typeof value === 'string' ? Number(value) : NaN);
    if (!values.length || values.some(value => !Number.isFinite(value))) return '<span class="muted small">Se necesita una serie de números.</span>';
    if (['pie', 'donut'].includes(config.subtype)) {
        const colors = ['var(--accent)', 'var(--teal)', 'var(--amber)', 'var(--blue)', 'var(--danger)'];
        const total = values.reduce((sum, value) => sum + Math.max(0, value), 0);
        let start = 0;
        const stops = values.map((value, index) => {
            const end = start + (total ? 100 * Math.max(0, value) / total : 0);
            const stop = `${colors[index % colors.length]} ${start}% ${end}%`;
            start = end;
            return stop;
        });
        return `<div class="dashboard-chart-pie ${config.subtype}" role="img" aria-label="Serie de ejemplo: ${values.join(', ')}" style="--slices: ${stops.join(', ')}"></div>`;
    }
    const lower = Math.min(0, ...values);
    const upper = Math.max(...values);
    const heights = values.map(value => Math.round(100 * (value - lower) / (upper - lower || 1)));
    const columns = heights.map((height, index) => `<div style="--point:${height}%"><i></i>${categories?.[index] == null ? '' : `<small>${dashboardText(categories[index])}</small>`}</div>`);
    const kind = config.subtype === 'bar' ? 'bars' : 'points';
    return `<div class="dashboard-chart-sample ${kind}" role="img" aria-label="Serie de ejemplo: ${values.join(', ')}">${columns.join('')}</div>`;
}

function dashboardTableSample(widget, data) {
    if (!Array.isArray(data) || !data.length) return '<span class="muted small">Se necesita una lista de objetos.</span>';
    const first = data.find(item => item && typeof item === 'object');
    if (!first) return '<span class="muted small">Se necesita una lista de objetos.</span>';
    const columns = Array.isArray(widget.columns) && widget.columns.length ? widget.columns : Object.keys(first).map(key => ({ key, label: key }));
    const visible = columns.slice(0, 3).filter(column => typeof column?.key === 'string');
    return `<table class="dashboard-widget-table"><thead><tr>${visible.map(({ key, label }) => `<th scope="col">${dashboardText(label || key)}</th>`).join('')}</tr></thead>
        <tbody>${data.slice(0, 3).map((item, index) => `<tr>${visible.map(({ key }) => `<td>${dashboardText(key === '#' && widget.type === 'leaderboard' ? index + 1 : (item?.[key] ?? '–'))}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
}

function dashboardWidgetBody(state, widget) {
    const data = dashboardRead(state, widget.key);
    const notes = text => `<span class="dashboard-widget-note">${dashboardText(text)}</span>`;
    const metric = value => `<strong class="dashboard-widget-value">${dashboardText(value ?? '–')}</strong>`;
    if (widget.type === 'info') return metric(widget.value) + notes(widget.desc);
    if (data === undefined) return notes(widget.key ? 'No aparece en esta respuesta' : 'Vincula un campo del esquema');
    switch (widget.type) {
        case 'kpi': {
            const value = typeof data === 'object' && data !== null ? data.value : data;
            const delta = data?.delta;
            const variant = { success: 'teal', danger: 'danger', warning: 'amber' };
            const tone = typeof delta?.color === 'string' && Object.hasOwn(variant, delta.color) ? variant[delta.color] : '';
            return `${metric(value)}${delta?.value != null ? `<span class="dashboard-widget-delta ${tone}">${dashboardText(delta.value)}</span>` : ''}${notes(widget.desc)}`;
        }
        case 'alert-card':
            return `<span class="dashboard-alert-value">${dashboardText(data?.title ?? (typeof data === 'string' ? data : '–'))}</span>${notes(data?.time)}`;
        case 'progress-card':
        case 'gauge': {
            const raw = widget.type === 'gauge' && typeof data === 'object' ? data?.value : data;
            const value = typeof raw === 'number' || typeof raw === 'string' ? parseFloat(raw) : NaN;
            if (!Number.isFinite(value)) return notes('Se necesita un valor numérico.');
            const percent = Math.max(0, Math.min(100, value));
            const label = widget.type === 'progress-card' ? `${percent}%` : `${value} ${typeof widget.units === 'string' ? widget.units : '%'}`;
            return `${metric(label)}<progress value="${percent}" max="100" aria-label="Progreso">${percent}%</progress>`;
        }
        case 'sparkline':
        case 'chart': {
            const points = widget.type === 'sparkline' ? data?.history : (Array.isArray(data) ? data : data?.series?.[0]?.data);
            return `${widget.type === 'sparkline' ? metric(data?.value) : ''}${dashboardChartSample(Array.isArray(points) ? points : [], widget, data?.categories)}`;
        }
        case 'table':
        case 'leaderboard':
            return dashboardTableSample(widget, data);
        case 'timeline':
        case 'log-stream':
            return Array.isArray(data) && data.length
                ? `<ul class="dashboard-widget-list">${data.slice(0, 3).map(entry => `<li><small>${dashboardText(entry?.time)}</small>${dashboardText(entry?.title ?? entry?.message ?? entry)}</li>`).join('')}</ul>`
                : notes('Se necesita una lista con elementos.');
        default:
            return notes('Componente configurado desde JSON.');
    }
}

function dashboardGridCell(state, position, preview = false) {
    const widget = dashboardCell(state, position);
    if (preview && !widget) return '<div class="dashboard-preview-gap" aria-hidden="true"></div>';
    const selected = !preview && dashboardSameCell(state.selected, position);
    const attrs = dashboardPositionAttrs(position);
    const coordinate = `fila ${position.row + 1}, columna ${position.col + 1}`;
    if (!widget) return `<div class="dashboard-cell dashboard-cell-empty" data-grid-cell ${attrs}>
        <button type="button" class="dashboard-cell-button" data-action="dashboard-select" ${attrs} aria-pressed="${!!selected}" aria-label="Celda vacía, ${coordinate}"><span aria-hidden="true">＋</span><small>${selected ? 'Añade un widget' : 'Suelta un campo'}</small></button>
    </div>`;

    const definition = Object.hasOwn(dashboardWidgetTypes, widget.type) ? dashboardWidgetTypes[widget.type] : { label: widget.type, symbol: '·' };
    const title = typeof widget.label === 'string' && widget.label ? widget.label : definition.label;
    const status = dashboardRead(state, widget.key)?.status || widget.status;
    const colors = { warning: 'amber', danger: 'danger', success: 'teal', info: 'blue' };
    const tone = widget.type === 'alert-card' && typeof status === 'string' && Object.hasOwn(colors, status) ? colors[status] : '';
    return `<article class="dashboard-cell dashboard-cell-widget ${tone}" ${preview ? '' : `data-grid-cell ${attrs}`}>
        ${preview ? '' : `<button type="button" class="dashboard-cell-button" data-action="dashboard-select" data-grid-widget ${attrs} aria-pressed="${!!selected}" aria-label="${escapeHTML(title)}, ${escapeHTML(definition.label)}, ${coordinate}" draggable="true"></button>`}
        <div class="dashboard-widget-heading"><span class="dashboard-widget-icon" aria-hidden="true">${definition.symbol}</span><strong>${escapeHTML(title)}</strong>${preview ? '' : '<span class="dashboard-widget-handle" aria-hidden="true">⠿</span>'}</div>
        <div class="dashboard-widget-body">${dashboardWidgetBody(state, widget)}</div>
    </article>`;
}

function dashboardGrid(state, preview = false) {
    return state.rows.map((row, index) => {
        if (preview && !row.cells.some(Boolean)) return '';
        const layout = row.layout.split(' ').map(size => `minmax(0, ${size})`).join(' ');
        const options = dashboardLayouts.some(([key]) => key === row.layout) ? dashboardLayouts : [[row.layout, row.layout], ...dashboardLayouts];
        const layoutControl = `<div class="dashboard-grid-row-head">
            <span>Fila ${index + 1}</span>
            ${selectField('<span class="sr-only">Estructura de la fila ' + (index + 1) + '</span>', 'layout', options, row.layout, `data-dashboard-layout data-row="${index}"`)}
            <div class="dashboard-grid-row-actions">
                ${control('↑', 'dashboard-shift-row', 'compact', `data-row="${index}" data-step="-1" aria-label="Subir fila ${index + 1}" ${index === 0 ? 'disabled' : ''}`)}
                ${control('↓', 'dashboard-shift-row', 'compact', `data-row="${index}" data-step="1" aria-label="Bajar fila ${index + 1}" ${index === state.rows.length - 1 ? 'disabled' : ''}`)}
                ${control('×', 'dashboard-remove-row', 'compact', `data-row="${index}" aria-label="Eliminar fila ${index + 1}"`)}
            </div>
        </div>`;
        return `<section class="dashboard-grid-row" aria-label="Fila ${index + 1}">${preview ? '' : layoutControl}
            <div class="dashboard-grid-cells" data-columns="${row.cells.length}" style="--dashboard-columns:${layout}">${row.cells.map((_, col) => dashboardGridCell(state, { row: index, col }, preview)).join('')}</div>
        </section>`;
    }).join('');
}

function dashboardPropertyControl(name, widget) {
    const value = widget[name];
    const choice = typeof value === 'string' ? value : '';
    const attrs = 'data-dashboard-property';
    const field = (label, options = {}) => inputField(label, name, typeof value === 'string' || typeof value === 'number' ? value : '', { ...options, attributes: attrs });
    switch (name) {
        case 'status':
            return selectField('Estado', name, [['info', 'Informativo'], ['success', 'Correcto'], ['warning', 'Aviso'], ['danger', 'Alerta']], choice || 'info', attrs);
        case 'subtype':
            return selectField('Tipo de gráfico', name, [['line', 'Línea'], ['bar', 'Barras'], ['area', 'Área'], ['donut', 'Anillo'], ['pie', 'Circular']], choice || 'line', attrs);
        case 'columns': {
            const columns = Array.isArray(value) ? value.filter(column => typeof column?.key === 'string').map(column => `${column.key}${typeof column.label === 'string' ? `:${column.label}` : ''}`).join(', ') : '';
            return inputField('Columnas de la tabla', name, columns, { attributes: attrs, hint: 'Déjalo vacío para usar todas. Ej. lote:Lote, estado:Estado' });
        }
        case 'height':
            return field('Altura del gráfico (px)', { type: 'number', placeholder: '250' });
        case 'units':
            return field('Unidades', { placeholder: '%' });
        case 'value':
            return field('Valor');
        default:
            return field('Descripción');
    }
}

function dashboardBindingStatus(state, widget) {
    if (!widget.key) return 'Elige un campo del esquema o escribe su ruta.';
    if (!state.response) return 'Prueba la conexión para comprobar la ruta.';
    return dashboardRead(state, widget.key) === undefined ? 'La ruta no aparece en la respuesta actual.' : 'Vinculado a la respuesta actual.';
}

function dashboardInspector(state) {
    const position = state.selected;
    const widget = dashboardCell(state, position);
    const coordinate = position ? `Fila ${position.row + 1} · Columna ${position.col + 1}` : 'Sin selección';
    const known = widget && Object.hasOwn(dashboardWidgetTypes, widget.type);
    const options = !widget ? [['', 'Elige un tipo'], ...dashboardWidgetOptions]
        : (known ? dashboardWidgetOptions : [[widget.type, widget.type], ...dashboardWidgetOptions]);
    const typeControl = position ? selectField('Tipo de widget', 'type', options, widget?.type || '', 'data-dashboard-property') : '';
    const body = widget ? `
        ${typeControl}
        ${inputField('Etiqueta', 'label', typeof widget.label === 'string' ? widget.label : '', { attributes: 'data-dashboard-property' })}
        ${widget.type === 'info' ? '' : `<div class="dashboard-binding">${inputField('Ruta de los datos', 'key', typeof widget.key === 'string' ? widget.key : '', { placeholder: 'qc.kpis.reject_rate', attributes: 'data-dashboard-property aria-describedby="dashboard-binding-status" spellcheck="false"' })}
        <small id="dashboard-binding-status" data-dashboard-binding>${dashboardBindingStatus(state, widget)}</small></div>`}
        ${(known ? dashboardWidgetTypes[widget.type].settings : []).map(name => dashboardPropertyControl(name, widget)).join('')}
        <div class="dashboard-inspector-actions">
            ${control(state.moveFrom ? 'Cancelar movimiento' : 'Mover a otra celda', 'dashboard-move', 'compact', `aria-pressed="${!!state.moveFrom}"`)}
            ${control('Quitar widget', 'dashboard-remove-widget', 'compact danger')}
        </div>`
        : `${typeControl}<div class="dashboard-inspector-empty"><strong>${position ? 'Celda vacía' : 'Selecciona una celda'}</strong>
        <p>${position ? 'Pulsa un campo del esquema para vincularlo o elige el tipo de widget.' : 'Aquí podrás ajustar el widget, su etiqueta y los datos que muestra.'}</p></div>`;
    return `<section class="card dashboard-inspector" aria-labelledby="dashboard-inspector-title">
        <div class="dashboard-panel-head"><h2 id="dashboard-inspector-title">Propiedades</h2><p>${coordinate}</p></div>
        <div class="dashboard-inspector-body">${body}</div>
    </section>`;
}

function dashboardDesign(model) {
    const state = model.dashboard;
    return `<div class="dashboard-builder stack" data-dashboard-design>${dashboardDesignContent(model, state)}</div>`;
}

function dashboardDesignContent(model, state) {
    const widgetCount = state.rows.reduce((total, row) => total + row.cells.filter(Boolean).length, 0);
    return `${dashboardTestPanel(model)}<div class="dashboard-builder-columns">
        ${dashboardInputPanel(state)}
        <section class="card dashboard-composition" aria-labelledby="dashboard-composition-title">
            <div class="dashboard-panel-head dashboard-composition-head">
                <div><h2 id="dashboard-composition-title">Cuadrícula</h2><p>${state.rows.length} ${state.rows.length === 1 ? 'fila' : 'filas'} · ${widgetCount} ${widgetCount === 1 ? 'widget' : 'widgets'}</p></div>
                ${control('Propiedades ↓', 'dashboard-properties', 'compact dashboard-jump', state.selected ? '' : 'disabled')}
            </div>
            <div class="dashboard-grid-body ${state.moveFrom ? 'dashboard-grid-moving' : ''}">
                ${state.moveFrom ? '<p class="dashboard-move-notice" role="status">Selecciona la celda de destino. Si está ocupada, los widgets intercambiarán su posición.</p>' : ''}
                ${dashboardGrid(state)}
                <button type="button" class="dashboard-add-row" data-action="dashboard-add-row" data-grid-append><span aria-hidden="true">＋</span> Añadir fila</button>
            </div>
        </section>
        ${dashboardInspector(state)}
    </div>`;
}

function dashboardPreview(model) {
    const grid = dashboardGrid(model.dashboard, true);
    openDialog(model.name || 'Vista previa del dashboard', `<div class="dashboard-builder-preview stack">${grid || empty('Todavía no hay widgets', 'Vuelve a Diseño para llenar la cuadrícula.')}</div>`, true);
}

function refreshDashboardBuilder(model, focus) {
    const design = app.querySelector('[data-dashboard-design]');
    if (design) {
        const scroll = design.querySelector('[data-dashboard-tree]')?.scrollTop || 0;
        design.innerHTML = dashboardDesignContent(model, model.dashboard);
        const tree = design.querySelector('[data-dashboard-tree]');
        if (tree) tree.scrollTop = scroll;
    } else {
        const test = app.querySelector('[data-dashboard-test]');
        if (test) test.outerHTML = dashboardTestPanel(model, true);
    }
    if (focus) app.querySelector(focus)?.focus();
}

function dashboardSelector(position, action = 'dashboard-select') {
    return `[data-action="${action}"][data-row="${position.row}"][data-col="${position.col}"]`;
}

const dashboardPosition = element => ({ row: Number(element.dataset.row), col: Number(element.dataset.col) });

function dashboardSetResponse(state, raw, source) {
    const payload = Array.isArray(raw) ? raw[0] : raw;
    state.response = { raw, payload, source };
    state.expanded = new Set(payload && typeof payload === 'object' && Object.keys(payload).length === 1 ? Object.keys(payload) : []);
    state.responseView = 'schema';
}

function dashboardTest(model) {
    const state = model.dashboard;
    if (state.testPending) return;
    const url = app.querySelector('[name="destination"]');
    if (url && !url.reportValidity()) return;
    state.testPending = true;
    refreshDashboardBuilder(model, '[data-action="dashboard-test"]');
    setTimeout(() => {
        dashboardSetResponse(state, dashboardBuilderSample, 'HTTP 200 simulado');
        state.testPending = false;
        if (app.querySelector('[data-dashboard-test]') && activeBuilder() === model) {
            const focus = document.activeElement?.dataset.action === 'dashboard-test' ? '[data-action="dashboard-test"]' : undefined;
            refreshDashboardBuilder(model, focus);
            showNotice('Respuesta de prueba disponible en Diseño.');
        }
    }, 350);
}

function dashboardPasteForm(model) {
    if (model.dashboard.testPending) return;
    openDialog('Pegar respuesta JSON', `<form class="stack" data-submit="dashboard-payload">
        <p class="muted small">Pega el cuerpo de la respuesta que quieres usar para diseñar el dashboard.</p>
        ${textField('Cuerpo de la respuesta', 'payload', '', '', 'class="code-area" required spellcheck="false" data-dialog-focus placeholder="{&quot;qc&quot;: {&quot;inspected&quot;: 128}}"')}
        <p class="hint" data-payload-error role="alert" hidden></p>
        <div class="row"><button type="submit" class="button primary">Cargar respuesta</button>${control('Cancelar', 'close-dialog')}</div>
    </form>`);
}

function dashboardImportPayload(form, data) {
    const model = activeBuilder();
    let payload;
    try {
        payload = JSON.parse(data.get('payload'));
    } catch {
        const feedback = form.querySelector('[data-payload-error]');
        feedback.textContent = 'El contenido no es JSON válido. Revisa las comillas y las llaves.';
        feedback.hidden = false;
        form.elements.payload.setAttribute('aria-invalid', 'true');
        form.elements.payload.focus();
        return;
    }
    dashboardSetResponse(model.dashboard, payload, 'JSON cargado');
    dialog.close();
    refreshDashboardBuilder(model, '[data-action="dashboard-paste"]');
    showNotice('JSON disponible en el esquema de Diseño.');
}

function dashboardMoveWidget(state, from, to) {
    if (!dashboardCell(state, from)) return;
    const origin = state.rows[from.row].cells;
    const destination = state.rows[to.row].cells;
    [origin[from.col], destination[to.col]] = [destination[to.col], origin[from.col]];
    state.selected = to;
    state.moveFrom = null;
}

function dashboardAddRow(state) {
    state.rows.push(dashboardRow('1fr 1fr'));
    return { row: state.rows.length - 1, col: 0 };
}

function changeDashboardLayout(model, element) {
    const state = model.dashboard;
    const index = Number(element.dataset.row);
    const original = state.rows[index];
    const row = dashboardRow(element.value, original.cells);
    const extras = original.cells.slice(row.cells.length);
    state.rows[index] = row;
    const last = extras.findLastIndex(Boolean);
    if (last >= 0) state.rows.splice(index + 1, 0, dashboardRow(dashboardEqualColumns(last + 1), extras.slice(0, last + 1)));
    if (state.selected?.row === index && state.selected.col >= row.cells.length) {
        const col = state.selected.col - row.cells.length;
        state.selected = col <= last ? { row: index + 1, col } : { row: index, col: row.cells.length - 1 };
    } else if (last >= 0 && state.selected?.row > index) {
        state.selected = { ...state.selected, row: state.selected.row + 1 };
    }
    state.moveFrom = null;
    refreshDashboardBuilder(model, `[data-dashboard-layout][data-row="${index}"]`);
    if (last >= 0) showNotice('Los widgets que no cabían han pasado a la fila siguiente.');
}

function dashboardChangeProperty(model, element) {
    const state = model.dashboard;
    const position = state.selected;
    const widget = dashboardCell(state, position);
    if (!position) return;
    const { name, value } = element;
    if (name === 'type') {
        const definition = dashboardWidgetTypes[value];
        if (!Object.hasOwn(dashboardWidgetTypes, value)) return;
        const { type, label, key, ...settings } = widget || {};
        const properties = Object.fromEntries(definition.settings.filter(setting => Object.hasOwn(settings, setting)).map(setting => [setting, settings[setting]]));
        state.rows[position.row].cells[position.col] = { type: value, label: label || definition.label, ...(value === 'info' ? {} : { key: key || '' }), ...properties };
        refreshDashboardBuilder(model, '[data-dashboard-property][name="type"]');
        return;
    }
    if (!widget) return;
    if (name === 'height') widget.height = element.valueAsNumber || 250;
    else if (name === 'columns') widget.columns = value.split(',').map(part => {
        const [key, label] = part.trim().split(':', 2);
        return { key: key.trim(), label: label?.trim() || key.trim() };
    }).filter(column => column.key);
    else widget[name] = value;
    const cell = app.querySelector(`[data-grid-cell][data-row="${position.row}"][data-col="${position.col}"]`);
    if (cell) cell.outerHTML = dashboardGridCell(state, position);
    const binding = app.querySelector('[data-dashboard-binding]');
    if (binding) binding.textContent = dashboardBindingStatus(state, widget);
}

const dashboardActions = {
    'dashboard-test': model => dashboardTest(model),
    'dashboard-paste': model => dashboardPasteForm(model),
    'dashboard-response-view': (model, element) => {
        const { view } = element.dataset;
        model.dashboard.responseView = view;
        refreshDashboardBuilder(model, `[data-action="dashboard-response-view"][data-view="${view}"]`);
    },
    'dashboard-expand': (model, element) => {
        const { fieldPath } = element.dataset;
        const { expanded } = model.dashboard;
        if (expanded.has(fieldPath)) expanded.delete(fieldPath);
        else expanded.add(fieldPath);
        refreshDashboardBuilder(model, `[data-action="dashboard-expand"][data-field-path="${CSS.escape(fieldPath)}"]`);
    },
    'dashboard-field': (model, element) => {
        const state = model.dashboard;
        const { fieldPath } = element.dataset;
        const widget = dashboardAssign(state, state.selected, fieldPath);
        if (!widget) return;
        refreshDashboardBuilder(model, `[data-action="dashboard-field"][data-field-path="${CSS.escape(fieldPath)}"]`);
        showNotice(`Campo vinculado en la fila ${state.selected.row + 1}, columna ${state.selected.col + 1}.`);
    },
    'dashboard-select': (model, element) => {
        const state = model.dashboard;
        const position = dashboardPosition(element);
        if (state.moveFrom) dashboardMoveWidget(state, state.moveFrom, position);
        else state.selected = position;
        refreshDashboardBuilder(model, dashboardSelector(position));
    },
    'dashboard-properties': () => app.querySelector('[data-dashboard-property][name="type"]')?.focus(),
    'dashboard-add-row': model => {
        const position = dashboardAddRow(model.dashboard);
        model.dashboard.selected = position;
        model.dashboard.moveFrom = null;
        refreshDashboardBuilder(model, dashboardSelector(position));
    },
    'dashboard-shift-row': (model, element) => {
        const state = model.dashboard;
        const row = Number(element.dataset.row);
        const target = row + Number(element.dataset.step);
        [state.rows[row], state.rows[target]] = [state.rows[target], state.rows[row]];
        if (state.selected?.row === row) state.selected.row = target;
        else if (state.selected?.row === target) state.selected.row = row;
        state.moveFrom = null;
        refreshDashboardBuilder(model, `[data-dashboard-layout][data-row="${target}"]`);
    },
    'dashboard-remove-row': (model, element) => {
        const state = model.dashboard;
        const row = Number(element.dataset.row);
        const remove = () => {
            state.rows.splice(row, 1);
            if (state.selected?.row === row) state.selected = null;
            else if (state.selected?.row > row) state.selected.row -= 1;
            state.moveFrom = null;
            refreshDashboardBuilder(model, '[data-action="dashboard-add-row"]');
        };
        if (state.rows[row].cells.some(Boolean)) confirm('Eliminar fila', 'Se quitarán todos los widgets de esta fila.', remove);
        else remove();
    },
    'dashboard-remove-widget': model => {
        const state = model.dashboard;
        const position = state.selected;
        state.rows[position.row].cells[position.col] = null;
        state.moveFrom = null;
        refreshDashboardBuilder(model, dashboardSelector(position));
    },
    'dashboard-move': model => {
        const state = model.dashboard;
        state.moveFrom = state.moveFrom ? null : { ...state.selected };
        refreshDashboardBuilder(model, state.moveFrom ? dashboardSelector(state.moveFrom) : '[data-action="dashboard-move"]');
    },
};

let dashboardDrag = null;

function dashboardDragTarget(event) {
    return event.target.closest('[data-grid-cell], [data-grid-append]');
}

function clearDashboardDrag() {
    dashboardDrag = null;
    app.querySelectorAll('.dashboard-drop-target').forEach(element => element.classList.remove('dashboard-drop-target'));
}

document.addEventListener('dragstart', event => {
    const source = event.target.closest('[draggable="true"]');
    if (!source?.closest('[data-dashboard-design]') || !event.dataTransfer) return;
    const model = activeBuilder();
    const position = source.hasAttribute('data-grid-widget') ? dashboardPosition(source) : null;
    const { fieldPath } = source.dataset;
    dashboardDrag = { model, position, fieldPath };
    event.dataTransfer.effectAllowed = position ? 'move' : 'copy';
    event.dataTransfer.setData('text/plain', position ? 'dashboard-widget' : fieldPath);
});

document.addEventListener('dragover', event => {
    const target = dashboardDragTarget(event);
    if (!dashboardDrag || !target) return;
    event.preventDefault();
    event.dataTransfer.dropEffect = dashboardDrag.position ? 'move' : 'copy';
    app.querySelectorAll('.dashboard-drop-target').forEach(element => {
        if (element !== target) element.classList.remove('dashboard-drop-target');
    });
    target.classList.add('dashboard-drop-target');
});

document.addEventListener('dragleave', event => {
    const target = dashboardDragTarget(event);
    if (target && !target.contains(event.relatedTarget)) target.classList.remove('dashboard-drop-target');
});

document.addEventListener('drop', event => {
    const target = dashboardDragTarget(event);
    const drag = dashboardDrag;
    clearDashboardDrag();
    if (!target || !drag || activeBuilder() !== drag.model) return;
    event.preventDefault();
    const state = drag.model.dashboard;
    const position = target.hasAttribute('data-grid-append') ? dashboardAddRow(state) : dashboardPosition(target);
    if (drag.position) dashboardMoveWidget(state, drag.position, position);
    else dashboardAssign(state, position, drag.fieldPath);
    refreshDashboardBuilder(drag.model, dashboardSelector(position));
});

document.addEventListener('dragend', clearDashboardDrag);
