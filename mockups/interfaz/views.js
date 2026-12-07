function escapeHTML(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[character]
    ));
}

const icon = name => `<span class="icon" data-icon="${name}" aria-hidden="true"></span>`;
const tile = (name, tone = 'iris') => `<span class="icon-tile ${tone}">${icon(name)}</span>`;
const previewOptions = new URLSearchParams(location.search);
const brandVersion = previewOptions.get('logo') === 'portal' ? 'portal' : 'escudo';
const landingArtwork = previewOptions.get('portada') === 'original' ? 'portada.webp' : 'portada-v2-escudo.webp';
const brand = (destination = 'inicio') => `<a class="brand" href="#${destination}"><img src="logo-laracloak-${brandVersion}.webp" alt="" width="32" height="32">Laracloak</a>`;
const button = (label, destination, kind = '', accessibleName = '') => `<a class="button ${kind}" href="#${destination}"${accessibleName ? ` aria-label="${escapeHTML(accessibleName)}"` : ''}>${label}</a>`;
const control = (label, action, kind = '', extra = '') => `<button type="button" class="button ${kind}" data-action="${action}" ${extra}>${label}</button>`;
const badge = (text, tone = '') => `<span class="badge ${tone}">${escapeHTML(text)}</span>`;
const statusBadge = text => badge(text, ({ Publicado: 'teal dot', Borrador: 'amber dot', Activa: 'teal dot', Inactiva: 'amber dot', Resuelta: 'teal dot', Abierta: 'blue dot', 'En curso': 'amber dot' })[text] || '');
const heading = (title, description = '', actions = '') => `<div class="heading"><div><h1>${escapeHTML(title)}</h1>${description ? `<p>${escapeHTML(description)}</p>` : ''}</div>${actions ? `<div class="row actions">${actions}</div>` : ''}</div>`;
const crumb = (parent, label, name) => `<div class="breadcrumb"><a href="#${parent}">${label}</a><span aria-hidden="true">/</span>${escapeHTML(name)}</div>`;
const cardHead = (title, description = '', actions = '') => `<div class="card-head row space-between"><div><h2 class="section-title">${title}</h2>${description ? `<p>${description}</p>` : ''}</div>${actions}</div>`;
const actionBar = (label, back) => `<div class="form-actions"><button class="button primary" type="submit">${label}</button>${button('Cancelar', back, 'ghost')}</div>`;
const empty = (title, text) => `<div class="empty"><strong>${title}</strong><p>${text}</p></div>`;

function demoUser() {
    const user = people.find(person => person.role === demo.role) || people[0];
    return { ...user, ...demo.profile[user.id] };
}

function personMark(person) {
    const initials = person.name.split(' ').slice(0, 2).map(part => part[0]).join('');
    return `<span class="avatar ${person.tone}" aria-hidden="true">${escapeHTML(initials)}</span>`;
}

function audienceAllows(audience) {
    return audience === 'admin' ? demo.role === 'admin' : (audience !== 'staff' || demo.role !== 'user');
}

function visibleRecords(key) {
    const records = catalog[key].records;
    if (key === 'credenciales') {
        return records.filter(item => item.scope === 'Personal' ? item.owner === demoUser().id : demo.role === 'admin');
    }
    if (['formularios', 'dashboards'].includes(key) && demo.role === 'editor') {
        return records.filter(item => item.owner === demoUser().id);
    }
    return records;
}

function visiblePages() {
    return pages.filter(page => page.status === 'Publicado' && (demo.role === 'admin' || page.category === 'Soporte'));
}

function publicBar(signedIn = false) {
    return `<header class="public-bar">${brand(signedIn ? 'portal' : 'inicio')}<nav class="row" aria-label="Menú principal">
        ${signedIn ? `<a class="button ghost" href="#portal">Mis aplicaciones</a>${demo.role !== 'user' ? button('Panel', 'panel') : ''}<a href="#perfil" aria-label="Mi perfil">${personMark(demoUser())}</a>` : `${button('Mapa de pantallas', 'mapa', 'ghost')}${button('Iniciar sesión', 'acceso', 'primary')}`}
    </nav></header>`;
}

const landingScreenshots = [
    { id: 'dashboard', title: 'Dashboard de operaciones', description: 'Consulta indicadores, evolución y actividad reciente.', src: 'captura-dashboard.png', route: 'uso/operaciones', alt: 'Centro de operaciones con cuatro indicadores, un gráfico de incidencias, un desglose por tipo y una tabla de actividad.' },
    { id: 'formulario', title: 'Formulario de incidencias', description: 'Recoge información y envíala a tu automatización.', src: 'captura-formulario.png', route: 'uso/incidencias', alt: 'Registro de incidencias con campos de asunto, categoría, prioridad y descripción, junto a unas instrucciones de ayuda.' },
];

function landingView() {
    const repository = 'https://github.com/fuseprods/laracloak';
    const features = [
        ['key', 'amber', 'Conexiones del lado del servidor', 'Laracloak gestiona las URL de destino y las credenciales en el servidor. Puedes asignar acceso según la página, el usuario o el grupo.'],
        ['form', 'iris', 'Una interfaz para tu equipo', 'Quien usa un formulario o dashboard ve los campos y datos que necesita. Laracloak se encarga de conectar con el servicio.'],
        ['chart', 'teal', 'Código abierto para aprender', 'Explora cómo se construyen el proxy y las interfaces dinámicas, consulta la documentación o contribuye al proyecto.'],
    ];

    return `${publicBar()}<main id="contenido" class="public-wrap front-content landing-content" tabindex="-1">
        <div class="landing-hero">
            <div class="landing-copy"><h1>Tus flujos de trabajo, bajo control.</h1><p>Publica formularios y dashboards conectados a n8n, Make o tus propias APIs, con acceso por usuario y grupo.</p>
                <div class="row">${button('Iniciar sesión <span aria-hidden="true">→</span>', 'acceso', 'primary')}<a class="button landing-source" href="${repository}" target="_blank" rel="noopener noreferrer">Ver en GitHub <span aria-hidden="true">↗</span></a></div></div>
            <div class="hero-art" aria-hidden="true"><img src="${landingArtwork}" alt="" fetchpriority="high"></div>
        </div>

        <section class="landing-section" aria-labelledby="landing-flow-title">
            <div class="landing-heading"><h2 id="landing-flow-title">De tu equipo a la automatización</h2><p>Laracloak comprueba quién puede usar la página y envía la solicitud al servicio desde el servidor.</p></div>
            <ol class="card proxy-flow">
                <li>${tile('form')}<div><strong>Tu equipo</strong><span>Usa un formulario o dashboard.</span></div></li>
                <li class="proxy-middle"><img src="logo-laracloak-${brandVersion}.webp" alt="" width="40" height="40"><div><strong>Laracloak</strong><span>Controla el acceso y gestiona la conexión.</span></div></li>
                <li>${tile('arrow', 'teal')}<div><strong>n8n, Make o API</strong><span>Recibe la solicitud y devuelve el resultado.</span></div></li>
            </ol>
            <div class="features">${features.map(([symbol, tone, name, description]) => `<article class="card feature">${tile(symbol, tone)}<h3 class="section-title">${name}</h3><p>${description}</p></article>`).join('')}</div>
        </section>

        <section class="landing-section" aria-labelledby="landing-screens-title">
            <div class="landing-heading"><h2 id="landing-screens-title">Echa un vistazo por dentro</h2><p>Amplía las capturas o abre los ejemplos para probarlos con datos ficticios.</p></div>
            <div class="landing-gallery">${landingScreenshots.map(item => `<article class="card landing-example">
                <button class="landing-screen" type="button" data-action="open-screenshot" data-screenshot="${item.id}" aria-haspopup="dialog" aria-label="Ampliar captura de ${item.title}">
                    <img src="${item.src}" alt="" width="1440" height="960" loading="lazy"><span class="landing-zoom" aria-hidden="true">${icon('search')} Ampliar</span>
                </button>
                <div class="landing-caption"><div><h3 class="section-title">${item.title}</h3><p>${item.description}</p></div>${button('Abrir ejemplo <span aria-hidden="true">↗</span>', item.route, 'compact', `Abrir ${item.title}`)}</div>
            </article>`).join('')}</div>
        </section>

        <section class="landing-section landing-contribute" aria-labelledby="landing-contribute-title">
            <div><h2 id="landing-contribute-title">Explora el código y participa</h2><p>El repositorio reúne el código, la documentación y las incidencias del proyecto.</p></div>
            <a class="button primary" href="${repository}" target="_blank" rel="noopener noreferrer" aria-label="Únete al proyecto en GitHub">
                <svg width="18" height="18" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" focusable="false">
                    <path d="M8 0C3.58 0 0 3.58 0 8c0 3.54 2.29 6.53 5.47 7.59.4.07.55-.17.55-.38 0-.19-.01-.82-.01-1.49-2.01.37-2.53-.49-2.69-.94-.09-.23-.48-.94-.82-1.13-.28-.15-.68-.52-.01-.53.63-.01 1.08.58 1.23.82.72 1.21 1.87.87 2.33.66.07-.52.28-.87.51-1.07-1.78-.2-3.64-.89-3.64-3.95 0-.87.31-1.59.82-2.15-.08-.2-.36-1.02.08-2.12 0 0 .67-.21 2.2.82.64-.18 1.32-.27 2-.27.68 0 1.36.09 2 .27 1.53-1.04 2.2-.82 2.2-.82.44 1.1.16 1.92.08 2.12.51.56.82 1.27.82 2.15 0 3.07-1.87 3.75-3.65 3.95.29.25.54.73.54 1.48 0 1.07-.01 1.93-.01 2.2 0 .21.15.46.55.38A8.013 8.013 0 0016 8c0-4.42-3.58-8-8-8z"/>
                </svg>
                Únete al proyecto
            </a>
        </section>
        <footer class="public-foot landing-foot"><span>© 2026 Laracloak. Todos los derechos reservados.</span><a class="text-link" href="${repository}/blob/main/LICENSE" target="_blank" rel="noopener noreferrer">Código de la aplicación · licencia MIT <span aria-hidden="true">↗</span></a></footer>
    </main>`;
}

function loginView() {
    return `${publicBar()}<main id="contenido" class="auth-layout front-content" style="padding:0" tabindex="-1">
        <section class="auth-content"><div class="auth-box">${crumb('inicio', 'Inicio', 'Acceso')}${heading('Inicia sesión', 'Accede a las aplicaciones de tu equipo.')}
        <form class="stack" data-submit="login">
            <label class="field">Correo electrónico<input name="email" type="email" value="clara@example.test" autocomplete="off" required></label>
            <label class="field">Contraseña<input name="password" type="password" placeholder="Contraseña de ejemplo" autocomplete="new-password"></label>
            <label class="field">Rol para la demostración<select name="role">${Object.entries(roleLabels).map(([key, text]) => `<option value="${key}" ${demo.role === key ? 'selected' : ''}>${text}</option>`).join('')}</select></label>
            <button type="submit" class="button primary">Entrar en la demo <span aria-hidden="true">→</span></button>
            <p class="hint">Acceso simulado. Usa solo datos ficticios.</p>
        </form></div></section><div class="auth-art" aria-hidden="true"><img src="portada.webp" alt=""></div>
    </main>`;
}

function portalView() {
    const person = demoUser();
    const cards = visiblePages().map(item => `<a class="card app-card" href="#uso/${item.id}" data-find-item data-tags="${escapeHTML(`${item.kind} ${item.category}`)}" data-search="${escapeHTML(`${item.name} ${item.description}`)}">
        <div class="row space-between">${tile(catalog[item.kind].icon, catalog[item.kind].tone)}${badge(item.category)}</div>
        <h3>${escapeHTML(item.name)}</h3><p>${escapeHTML(item.description)}</p><span class="entry-link">Abrir <span aria-hidden="true">↗</span></span>
    </a>`).join('');
    return `${publicBar(true)}<main id="contenido" class="public-wrap front-content" tabindex="-1">
        <section class="card portal-intro">${heading(`Hola, ${person.name.split(' ')[0]}`, 'Abre las aplicaciones publicadas a las que tienes acceso.')}</section>
        <section data-filter-scope aria-labelledby="portal-title"><div class="row space-between" style="margin-bottom:.85rem"><h2 id="portal-title" class="section-title">Mis aplicaciones</h2><label class="search-field"><span class="sr-only">Buscar aplicaciones</span>${icon('search')}<input type="search" data-filter-text placeholder="Buscar aplicación"></label></div>
        <div class="app-grid">${cards}</div><div class="card" data-filter-empty hidden>${empty('No hay aplicaciones que coincidan', 'Prueba con otro nombre.')}</div></section>
    </main>`;
}

function metric(title, value, meta, symbol, tone, name = '') {
    return `<article class="card metric">${tile(symbol, tone)}<p class="metric-label">${title}</p><strong class="metric-value"${name ? ` data-dashboard-value="${name}"` : ''}>${value}</strong><p class="metric-meta">${meta}</p></article>`;
}

function summaryView() {
    const formList = visibleRecords('formularios');
    const dashList = visibleRecords('dashboards');
    const all = [...formList, ...dashList];
    const published = all.filter(item => item.status === 'Publicado').length;
    const percent = all.length ? Math.round(published / all.length * 100) : 0;
    const metrics = [
        metric('Formularios', formList.length, `${formList.filter(item => item.status === 'Publicado').length} publicados`, 'form', 'iris'),
        metric('Dashboards', dashList.length, `${dashList.filter(item => item.status === 'Publicado').length} publicados`, 'chart', 'teal'),
        metric('Credenciales', visibleRecords('credenciales').length, `${visibleRecords('credenciales').filter(item => item.active).length} activas`, 'key', 'amber'),
        demo.role === 'admin' ? metric('Usuarios', people.length, `${groups.length} grupos de trabajo`, 'users', 'blue') : metric('Borradores', all.length - published, 'Pendientes de publicación', 'folder', 'blue'),
    ];
    return `<div class="breadcrumb">Panel <span aria-hidden="true">/</span> Resumen</div><div class="hero-row">
        <section class="card welcome"><h1 class="hero-title">Resumen</h1><p>Gestiona formularios, dashboards y accesos desde tu espacio de trabajo.</p>
        <div class="row">${button('<span aria-hidden="true">＋</span> Nuevo formulario', 'formularios/nuevo', 'primary')}${button('Nuevo dashboard', 'dashboards/nuevo')}</div></section>
        <section class="card publish-card"><h2 class="section-title publish-label">Estado de publicación</h2><div class="publish-metric"><b>${published}</b><span> de ${all.length} páginas publicadas</span></div>
        <div class="progress-line" role="progressbar" aria-label="Páginas publicadas" aria-valuenow="${percent}"><span style="width:${percent}%"></span></div><p>${all.length - published} en borrador · ${percent} % de páginas publicadas</p></section>
    </div><section class="metric-grid" aria-label="Indicadores">${metrics.join('')}</section><div class="split">
        <section class="card">${cardHead('Páginas recientes', 'Contenido que puedes editar.')}<ul class="list">${all.slice(0, 5).map(item => `<li class="list-item">${tile(catalog[item.kind].icon, catalog[item.kind].tone)}<div class="item-text"><a href="#${item.kind}/editar/${item.id}"><strong>${escapeHTML(item.name)}</strong></a><small>${escapeHTML(item.category)} · ${escapeHTML(item.updated)}</small></div>${statusBadge(item.status)}</li>`).join('')}</ul></section>
        ${demo.role === 'admin' ? `<section class="card">${cardHead('Actividad reciente', 'Cambios administrativos.')}<ul class="list">${activity.map(item => `<li class="list-item">${tile(item.icon, item.tone)}<div class="item-text"><strong>${item.name}</strong><small>${item.detail}</small></div><span class="muted small">${item.time}</span></li>`).join('')}</ul></section>` : ''}
    </div>`;
}

function directoryColumns(key) {
    if (['formularios', 'dashboards'].includes(key)) return ['Nombre', 'Categoría', 'Estado', 'Actualización', 'Acciones'];
    if (key === 'credenciales') return ['Nombre', 'Tipo', 'Ámbito', 'Estado', 'Acciones'];
    if (key === 'usuarios') return ['Usuario', 'Rol', 'Grupos', 'Acciones'];
    return ['Nombre', key === 'grupos' ? 'Miembros' : 'Páginas', 'Acciones'];
}

const directoryCell = (label, value) => `<td data-label="${label}">${value}</td>`;

function directoryRow(key, entry) {
    const item = catalog[key];
    const edit = `${key}/editar/${entry.id}`;
    const isPage = Boolean(entry.kind);
    const tag = entry.status || entry.scope || roleLabels[entry.role] || '';
    let columns = [];

    if (isPage) columns = [directoryCell('Categoría', badge(entry.category)), directoryCell('Estado', statusBadge(entry.status)), directoryCell('Actualización', escapeHTML(entry.updated))];
    if (key === 'credenciales') columns = [directoryCell('Tipo', escapeHTML(entry.protocol)), directoryCell('Ámbito', badge(entry.scope, entry.scope === 'Personal' ? 'iris' : 'blue')), directoryCell('Estado', statusBadge(entry.active ? 'Activa' : 'Inactiva'))];
    if (key === 'usuarios') columns = [directoryCell('Rol', badge(roleLabels[entry.role], entry.role === 'admin' ? 'iris' : 'blue')), directoryCell('Grupos', escapeHTML(entry.groups.join(', ') || '—'))];
    if (key === 'grupos') columns = [directoryCell('Miembros', `${entry.people.length}`)];
    if (key === 'categorias') columns = [directoryCell('Páginas', `${pages.filter(page => page.category === entry.name).length}`)];

    const primary = key === 'usuarios' ? personMark(entry) : tile(item.icon, item.tone);
    const secondary = entry.email || entry.slug || entry.domains || entry.description;
    const viewLink = isPage && entry.status === 'Publicado' ? button('Abrir ↗', `uso/${entry.id}`, 'compact ghost', `Abrir ${entry.name}`) : '';
    const permissionLink = key === 'usuarios' ? button('Permisos', `usuarios/permisos/${entry.id}`, 'compact ghost', `Permisos de ${entry.name}`) : '';
    return `<tr role="row" data-find-item data-tags="${escapeHTML(tag)}" data-search="${escapeHTML(`${entry.name} ${secondary} ${entry.category || ''}`)}"><td role="cell"><div class="table-name">${primary}<div><a href="#${edit}"><strong>${escapeHTML(entry.name)}</strong></a><small>${escapeHTML(secondary || '')}</small></div></div></td>
        ${columns.join('')}<td role="cell"><div class="table-actions">${viewLink}${permissionLink}${button('Editar', edit, 'compact', `Editar ${entry.name}`)}</div></td></tr>`;
}

function directoryView(key) {
    const item = catalog[key];
    const rows = visibleRecords(key);
    const tags = [...new Set(rows.map(entry => entry.status || entry.scope || roleLabels[entry.role]).filter(Boolean))];
    const createLabel = ['credenciales', 'categorias'].includes(key) ? `Nueva ${item.singular}` : `Nuevo ${item.singular}`;
    return `${crumb('panel', 'Panel', item.title)}${heading(item.title, item.description, button(`<span aria-hidden="true">＋</span> ${createLabel}`, `${key}/nuevo`, 'primary'))}
        <section class="card" data-filter-scope aria-label="Listado de ${item.title.toLowerCase()}"><div class="filters"><label class="search-field"><span class="sr-only">Buscar ${item.title.toLowerCase()}</span>${icon('search')}<input type="search" data-filter-text placeholder="Buscar ${item.title.toLowerCase()}"></label>
        ${tags.length > 1 ? `<label class="field"><span class="sr-only">Filtrar registros</span><select data-filter-tag><option value="">Todos</option>${tags.map(tag => `<option>${escapeHTML(tag)}</option>`).join('')}</select></label>` : ''}</div>
        <div class="table-wrap" data-filter-body><table class="directory" role="table"><thead role="rowgroup"><tr role="row">${directoryColumns(key).map(column => `<th scope="col">${column}</th>`).join('')}</tr></thead><tbody role="rowgroup">${rows.map(entry => directoryRow(key, entry)).join('')}</tbody></table></div>
        <div data-filter-empty ${rows.length ? 'hidden' : ''}>${empty('Sin resultados', 'Cambia los filtros o añade un registro.')}</div><p class="table-summary" data-filter-count aria-live="polite">${rows.length} ${rows.length === 1 ? 'resultado' : 'resultados'}</p></section>`;
}

function publicFormView(page) {
    return `${publicBar(true)}<main id="contenido" class="public-wrap front-content public-form" tabindex="-1">${crumb('portal', 'Mis aplicaciones', 'Formulario')}${heading(page.name, page.description)}
        <div class="split"><section class="card">${cardHead('Datos de la incidencia', 'Los campos indicados como obligatorios deben completarse.')}
        <form class="card-body stack" data-submit="send"><div class="field-grid">
            <label class="field full">Asunto · obligatorio<input name="subject" placeholder="Ej. No puedo acceder al portal" required></label>
            <label class="field">Categoría · obligatorio<select name="category" required><option value="">Selecciona una categoría</option><option>Acceso</option><option>Integración</option><option>Otra</option></select></label>
            <label class="field">Prioridad<select name="priority"><option>Normal</option><option>Alta</option></select></label>
            <label class="field full">Descripción · obligatorio<textarea name="message" placeholder="Describe lo que necesitas" required></textarea></label>
        </div><div data-form-feedback hidden class="callout success" role="status">Incidencia registrada en la demostración.</div>
        <div class="form-actions"><button type="submit" class="button primary">Enviar incidencia <span aria-hidden="true">→</span></button>${button('Volver al portal', 'portal', 'ghost')}</div></form></section>
        <aside class="card body-pad">${tile('form')}<h2 class="section-title" style="margin-top:.65rem">Qué incluir</h2><ul class="steps"><li>La aplicación o el proceso afectado.</li><li>Qué ocurrió y cuándo.</li><li>Los pasos que ya has probado.</li></ul></aside></div></main>`;
}

function dashboardChart(key, title, description, headers) {
    return `<section class="card dashboard-chart-card">${cardHead(title, description)}
        <div class="dashboard-chart" data-dashboard-chart="${key}" aria-label="${title}"></div>
        <details class="dashboard-chart-data" data-dashboard-details="${key}"><summary>Ver datos · ${title.toLowerCase()}</summary>
            <div class="table-wrap" tabindex="0" aria-label="Datos de ${title.toLowerCase()}"><table>
                <thead><tr>${headers.map(header => `<th scope="col">${header}</th>`).join('')}</tr></thead><tbody data-dashboard-series="${key}"></tbody>
            </table></div>
        </details>
    </section>`;
}

function publicDashboardView(page) {
    const canEdit = demo.role === 'admin' || (demo.role === 'editor' && page.owner === demoUser().id);
    const interval = dashboardIntervals.map(([value, name]) => `<option value="${value}"${value === 60 ? ' selected' : ''}>${name}</option>`).join('');
    const options = `<div class="dashboard-controls" aria-label="Actualización del dashboard">
        <button type="button" class="button compact" data-dashboard-pause>Pausar</button>
        <label class="field"><span class="sr-only">Intervalo de actualización automática</span><select data-dashboard-interval>${interval}</select></label>
        <span class="dashboard-age mono muted" data-dashboard-age>Hace 0 min</span>
    </div><button type="button" class="button primary" data-dashboard-refresh><span aria-hidden="true">↻</span> Actualizar</button>${canEdit ? button('Editar', `dashboards/editar/${page.id}`, 'ghost', `Editar ${page.name}`) : ''}`;
    return `${publicBar(true)}<main id="contenido" class="public-wrap front-content" data-dashboard-preview tabindex="-1">${crumb('portal', 'Mis aplicaciones', 'Dashboard')}${heading(page.name, page.description, options)}
        <p data-dashboard-status class="sr-only" role="status"></p>
        <div class="metric-grid">${metric('Recibidas', '467', 'Últimos 7 días', 'form', 'iris', 'received')}${metric('Resueltas', '329', 'Últimos 7 días', 'chart', 'teal', 'resolved')}${metric('En curso', '18', 'Incidencias activas', 'folder', 'amber', 'active')}${metric('Prioridad alta', '4', 'Incidencias activas', 'chart', 'blue', 'important')}</div>
        <p class="callout warning dashboard-chart-error" data-dashboard-chart-error role="status" hidden>Los gráficos interactivos necesitan conexión para cargar ApexCharts. Puedes consultar los datos en las tablas.</p>
        <div class="split dashboard-charts">${dashboardChart('volume', 'Evolución de incidencias', 'Volumen diario recibido y resuelto.', ['Día', 'Recibidas', 'Resueltas'])}${dashboardChart('distribution', 'Incidencias activas', 'Desglose por tipo de solicitud.', ['Tipo', 'Activas'])}</div>
        <section class="card">${cardHead('Últimas incidencias')}<div class="table-wrap" tabindex="0" aria-label="Tabla de últimas incidencias"><table class="directory"><thead><tr><th scope="col">Incidencia</th><th scope="col">Tipo</th><th scope="col">Prioridad</th><th scope="col">Estado</th><th scope="col">Hora</th></tr></thead><tbody>${tickets.map((ticket, index) => `<tr><td><strong>${ticket.title}</strong><br><span class="mono muted">${ticket.id}</span></td>${directoryCell('Tipo', ticket.category)}${directoryCell('Prioridad', badge(ticket.priority, ticket.priority === 'Alta' ? 'amber' : ''))}${directoryCell('Estado', statusBadge(ticket.status))}<td data-label="Hora"${index === 0 ? ' data-dashboard-ticket-time' : ''}>${ticket.time}</td></tr>`).join('')}</tbody></table></div></section>
    </main>`;
}

function errorView(code) {
    const [title, description] = errors[code] || errors[404];
    const picture = code === '404' ? '<img src="../assets/observatorio.webp" alt=""><img class="still-cloak" src="../assets/capa.webp" alt="">' : '<img src="../assets/original.webp" alt="">';
    return `<div class="error-preview"><div class="error-picture" aria-hidden="true">${picture}</div><header class="public-bar">${brand('inicio')}</header>
        <main class="content" id="contenido" tabindex="-1"><p class="error-code">${escapeHTML(code)}</p>${heading(title, description)}<div class="row">${button(['401', '419'].includes(code) ? 'Iniciar sesión' : 'Volver al inicio <span aria-hidden="true">→</span>', ['401', '419'].includes(code) ? 'acceso' : 'inicio', 'primary')}</div></main></div>`;
}

function mapView() {
    return `${heading('Mapa de pantallas', 'Rutas y vistas revisadas en Laracloak. Puedes abrir cada ejemplo con los datos de la demostración.')}
        <div class="stack">${map.map(section => `<section class="card map-table">${cardHead(section.title)}<div class="table-wrap"><table class="directory"><thead><tr><th scope="col">Pantalla</th><th scope="col">Ruta Laravel</th><th scope="col">Propuesta</th></tr></thead><tbody>
        ${section.entries.map(([name, uri, key]) => `<tr><td><strong>${name}</strong></td>${directoryCell('Ruta Laravel', `<code class="mono">${uri}</code>`)}<td>${button('Abrir pantalla ↗', key, 'compact ghost', `Abrir ${name}`)}</td></tr>`).join('')}</tbody></table></div></section>`).join('')}
        <section class="card body-pad"><h2 class="section-title">Estados de error</h2><p class="muted small" style="margin:.35rem 0 .75rem">El 500 ilustrado representa la vista de producción. El 404 tiene su versión parallax en Laravel.</p><div class="map-links">${Object.keys(errors).map(code => button(code, `error/${code}`, 'compact')).join('')}</div></section>
        <section class="card body-pad stack"><h2 class="section-title">Hallazgos de la revisión</h2><ul class="steps" style="margin:0">
        <li><strong>64 rutas registradas.</strong> Incluyen pantallas, acciones de guardado y permisos, el proxy, recursos estáticos, almacenamiento y la comprobación de salud.</li>
        <li><strong>Cuatro rutas de detalle sin vista.</strong> <code class="mono">forms.show</code>, <code class="mono">dashboards.show</code>, <code class="mono">groups.show</code> y <code class="mono">categories.show</code> apuntan a métodos <code class="mono">show</code> ausentes. La propuesta enlaza a edición o a la página publicada, según el caso.</li>
        <li><strong>Vistas antiguas de Páginas.</strong> Los listados y editores de <code class="mono">panel.pages.*</code> carecen de rutas activas. La navegación actual usa Formularios y Dashboards. La auditoría se muestra dentro del resumen.</li>
        <li><strong>Terminología.</strong> Una ruta mapea una URL y un método HTTP. Una vista Blade es la plantilla que se convierte en el HTML de una pantalla.</li></ul></section></div>`;
}
