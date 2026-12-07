function inputField(label, name, value = '', options = {}) {
    const { type = 'text', required = false, hint = '', full = false, placeholder = '', attributes = '' } = options;
    return `<label class="field ${full ? 'full' : ''}">${label}${hint ? `<small>${hint}</small>` : ''}<input name="${name}" type="${type}" value="${escapeHTML(value)}" placeholder="${escapeHTML(placeholder)}" ${required ? 'required' : ''} ${attributes}></label>`;
}

function textField(label, name, value = '', hint = '', attributes = '') {
    return `<label class="field full">${label}${hint ? `<small>${hint}</small>` : ''}<textarea name="${name}" ${attributes}>${escapeHTML(value)}</textarea></label>`;
}

function selectField(label, name, options, value, attributes = '') {
    return `<label class="field">${label}<select name="${name}" ${attributes}>${options.map(option => {
        const [key, text] = Array.isArray(option) ? option : [option, option];
        return `<option value="${escapeHTML(key)}" ${String(key) === String(value) ? 'selected' : ''}>${escapeHTML(text)}</option>`;
    }).join('')}</select></label>`;
}

function cardSection(title, description, body) {
    return `<section class="card">${cardHead(title, description)}<div class="card-body stack">${body}</div></section>`;
}

function permissionsGrid(rows, firstColumn = 'Identidad') {
    const rowHTML = rows.map(([entry, view, edit, source], index) => {
        const viewKey = `${demo.route}:${index}:view`;
        const editKey = `${demo.route}:${index}:edit`;
        const disabled = source === 'Heredado' ? 'disabled' : '';
        return `<tr><th scope="row">${escapeHTML(entry)}</th>
            <td><input aria-label="Ver · ${escapeHTML(entry)}" type="checkbox" data-permission="${escapeHTML(viewKey)}" ${(demo.permissions.get(viewKey) ?? view) ? 'checked' : ''} ${disabled}></td>
            <td><input aria-label="Editar · ${escapeHTML(entry)}" type="checkbox" data-permission="${escapeHTML(editKey)}" ${(demo.permissions.get(editKey) ?? edit) ? 'checked' : ''} ${disabled}></td>
            <td>${badge(source, source === 'Heredado' ? 'teal' : 'iris')}</td></tr>`;
    });
    return `<div class="table-wrap" tabindex="0" aria-label="Matriz de acceso"><table><thead><tr><th scope="col">${firstColumn}</th><th scope="col">Ver</th><th scope="col">Editar</th><th scope="col">Origen</th></tr></thead><tbody>${rowHTML.join('')}</tbody></table></div>`;
}

const formTools = [ ['text', 'Texto'], ['email', 'Correo electrónico'], ['select', 'Lista de opciones'], ['textarea', 'Texto largo'], ['checkbox', 'Casilla'] ];
const dashboardTools = [ ['kpi', 'Indicador'], ['line', 'Gráfico de línea'], ['bar', 'Gráfico de barras'], ['table', 'Tabla'], ['progress-card', 'Progreso'] ];

function builderFor(key, record) {
    const id = `${key}/${record?.id || 'nuevo'}`;
    const isForm = key === 'formularios';
    if (!demo.builders.has(id)) {
        demo.builders.set(id, {
            id, key, isForm, name: record?.name || '', slug: record?.slug || '', category: record?.category || 'Soporte',
            published: record?.status === 'Publicado', destination: record ? `https://soporte.example.test/${isForm ? 'incidencias' : 'resumen'}` : '',
            method: isForm ? 'POST' : 'GET', credential: record ? (demo.role === 'editor' ? 'personal' : 'gateway') : '', refresh: '60', filters: '', redirect: '', success: 'Incidencia registrada.',
            items: !record ? [] : isForm ? [
                { type: 'text', label: 'Asunto', name: 'asunto', required: true },
                { type: 'select', label: 'Categoría', name: 'categoria', required: true },
                { type: 'textarea', label: 'Descripción', name: 'descripcion', required: true },
            ] : [
                { type: 'kpi', title: 'Incidencias recibidas', key: 'stats.received' },
                { type: 'line', title: 'Evolución semanal', key: 'series.week' },
                { type: 'table', title: 'Últimas incidencias', key: 'tickets' },
            ],
        });
    }
    return demo.builders.get(id);
}

function componentTitle(item, isForm) {
    return (isForm ? item.label : item.title) || 'Componente sin título';
}

function builderDesign(model) {
    const tools = model.isForm ? formTools : dashboardTools;
    const current = model.items[demo.selected];
    const controls = `<div class="editor-tools">${tools.map(([type, label]) => control(`<span aria-hidden="true">＋</span> ${label}`, 'add-item', 'compact', `data-type="${type}"`)).join('')}</div>`;
    const canvas = model.items.length ? model.items.map((item, index) => `<div class="builder-row ${index === demo.selected ? 'active' : ''}">
        <button type="button" class="builder-item" data-action="select-item" data-index="${index}" aria-pressed="${index === demo.selected}"><strong>${escapeHTML(componentTitle(item, model.isForm))}</strong><small>${escapeHTML(tools.find(tool => tool[0] === item.type)?.[1] || item.type)}</small></button>
        <div class="row" style="gap:.25rem"><button type="button" class="keycap" data-action="shift-item" data-index="${index}" data-step="-1" aria-label="Subir ${escapeHTML(componentTitle(item, model.isForm))}" ${index ? '' : 'disabled'}>↑</button><button type="button" class="keycap" data-action="shift-item" data-index="${index}" data-step="1" aria-label="Bajar ${escapeHTML(componentTitle(item, model.isForm))}" ${index === model.items.length - 1 ? 'disabled' : ''}>↓</button></div></div>`).join('')
        : empty('Aún no hay componentes', 'Elige un componente para empezar.');
    const editor = current ? `<div class="stack">${inputField('Etiqueta', model.isForm ? 'label' : 'title', componentTitle(current, model.isForm), { attributes: 'data-item-property' })}
        ${model.isForm ? inputField('Nombre del campo', 'name', current.name, { attributes: 'data-item-property' }) : inputField('Ruta de los datos', 'key', current.key, { hint: 'Ej. stats.received', attributes: 'data-item-property' })}
        ${model.isForm ? `<label class="check"><input type="checkbox" name="required" data-item-property ${current.required ? 'checked' : ''}>Campo obligatorio</label>` : ''}
        ${control('Quitar componente', 'remove-item', 'compact danger')}</div>` : '<p class="muted small">Elige un componente para editar sus propiedades.</p>';
    return `<div class="editor-grid">${cardSection(model.isForm ? 'Campos' : 'Widgets', 'Añade componentes.', controls)}${cardSection('Composición', 'Selecciona un componente y usa las flechas para reordenarlo.', `<div class="builder-canvas">${canvas}</div>`)}${cardSection('Propiedades', '', editor)}</div>`;
}

function builderConnection(model) {
    const options = [['', 'Sin credencial'], ...visibleRecords('credenciales').filter(item => item.active).map(item => [item.id, `${item.name} · ${item.scope}`])];
    if (demo.role === 'editor') options.push(['delegada', 'Gateway de soporte · Delegada para POST']);
    return `<div class="split">${cardSection('Destino y autenticación', 'Configura dónde enviará datos la página.', `<div class="field-grid">
        ${inputField('URL del servicio', 'destination', model.destination, { type: 'url', full: true, placeholder: 'https://servicio.example.test/ruta', attributes: 'data-model-property' })}
        ${selectField('Método HTTP', 'method', model.isForm ? ['POST'] : ['GET', 'POST'], model.method, 'data-model-property')}
        ${selectField('Credencial', 'credential', options, model.credential, 'data-model-property')}
        ${model.isForm ? inputField('Mensaje de éxito', 'success', model.success, { full: true, attributes: 'data-model-property' }) + inputField('Redirección tras el envío', 'redirect', model.redirect, { type: 'url', full: true, placeholder: 'https://portal.example.test', attributes: 'data-model-property' }) : selectField('Intervalo de actualización', 'refresh', [['0', 'Manual'], ['30', 'Cada 30 segundos'], ['60', 'Cada minuto']], model.refresh, 'data-model-property') + inputField('Filtros de respuesta', 'filters', model.filters, { placeholder: 'stats, series, tickets', attributes: 'data-model-property' })}
    </div>`)}${cardSection('Prueba de conexión', 'Comprueba la configuración antes de publicar.', `<p class="muted small">El resultado de esta prueba pertenece a la demostración.</p>${control('Probar conexión', 'test-connection', 'primary')}<div class="callout" data-connection-feedback role="status" hidden></div>`)}</div>`;
}

function builderPublication(model) {
    return `<div class="split">${cardSection('Identidad de la página', 'Define el nombre y la dirección que usarán las personas con acceso.', `<div class="field-grid">
        ${inputField('Nombre', 'name', model.name, { full: true, attributes: 'data-model-property' })}
        ${inputField('Identificador de URL', 'slug', model.slug, { full: true, hint: 'Ej. registro-incidencias', attributes: 'data-model-property' })}
        ${demo.role === 'admin' ? selectField('Categoría', 'category', categories.map(item => item.name), model.category, 'data-model-property') : ''}</div>`)}
        ${cardSection('Visibilidad', 'El acceso a una página publicada sigue dependiendo de sus permisos.', `<label class="check"><input type="checkbox" name="published" data-model-property ${model.published ? 'checked' : ''}>Publicar la página</label><p class="hint">Los borradores no aparecen en el portal.</p>`)}</div>`;
}

function builderAccess() {
    return cardSection('Permisos sobre la página', 'El acceso efectivo suma los permisos directos y los heredados de grupos y categorías.', permissionsGrid([['Soporte · grupo', true, false, 'Heredado'], ['Diego Ríos · editor', true, true, 'Directo'], ['Lucía Torres · usuario', true, false, 'Directo']]));
}

function builderJson(model) {
    const items = model.items;
    const formatted = JSON.stringify({ title: model.name, [model.isForm ? 'fields' : 'widgets']: items }, null, 2);
    return cardSection('Configuración JSON', 'Edita la estructura de la demostración y vuelve a la vista de diseño.', `${textField('Contenido JSON', 'config', formatted, '', 'class="code-area" data-builder-json spellcheck="false"')}
        <div class="row">${control('Aplicar JSON', 'apply-json', 'primary')}<span data-json-feedback class="hint" role="status"></span></div>`);
}

function builderView(key, record) {
    const item = catalog[key];
    const model = builderFor(key, record);
    const tabs = [['diseno', 'Diseño'], ['conexion', 'Conexión'], ...(demo.role === 'admin' ? [['acceso', 'Acceso']] : []), ['publicacion', 'Publicación'], ['json', 'JSON']];
    const active = tabs.some(([code]) => code === demo.currentTab) ? demo.currentTab : 'diseno';
    const title = record ? model.name || record.name : `Nuevo ${item.singular}`;
    const content = { diseno: builderDesign, conexion: builderConnection, acceso: builderAccess, publicacion: builderPublication, json: builderJson }[active](model);
    const actions = `${control('Vista previa ↗', 'page-preview')}${control('Guardar cambios', 'save-page', 'primary')}`;
    return `${crumb(key, item.title, record ? 'Editar' : 'Crear')}${heading(title, record ? `/${model.slug}` : 'Configura el contenido, la conexión y la publicación.', actions)}
        <div class="stack"><div class="row space-between"><div class="tabs" role="tablist" aria-label="Configuración de página">${tabs.map(([code, label]) => `<button type="button" class="tab" role="tab" id="tab-${code}" aria-controls="editor-panel" aria-selected="${code === active}" tabindex="${code === active ? 0 : -1}" data-action="editor-tab" data-tab="${code}">${label}</button>`).join('')}</div>${statusBadge(model.published ? 'Publicado' : 'Borrador')}</div>
        <div id="editor-panel" role="tabpanel" aria-labelledby="tab-${active}" tabindex="0">${content}</div>${record ? `<div class="row">${control('Eliminar página', 'delete-record', 'compact danger', `data-key="${key}" data-id="${record.id}"`)}</div>` : ''}</div>`;
}

function membershipFields(items, chosen, label) {
    return `<fieldset style="border:0;padding:0;margin:0"><legend class="sr-only">${label}</legend>${items.map(item => `<label class="check"><input type="checkbox" name="membership" value="${escapeHTML(item)}" ${chosen.includes(item) ? 'checked' : ''}>${escapeHTML(item)}</label>`).join('')}</fieldset>`;
}

function recordForm(key, record) {
    const item = catalog[key];
    const primary = inputField('Nombre', 'name', record?.name, { required: true });
    let fields = primary;
    let details = '';

    if (key === 'usuarios') {
        fields = `${primary}${inputField('Correo electrónico', 'email', record?.email, { type: 'email', required: true })}${selectField('Rol', 'role', Object.entries(roleLabels), record?.role || 'user')}
            ${inputField('Contraseña', 'password', '', { type: 'password', required: !record, hint: record ? 'Deja este campo vacío para mantenerla.' : 'Usa una contraseña ficticia en la demostración.', attributes: 'autocomplete="new-password"' })}
            ${inputField('Confirmar contraseña', 'confirmation', '', { type: 'password', required: !record, attributes: 'autocomplete="new-password"' })}`;
    } else {
        fields = `${primary}${textField('Descripción', 'description', record?.description)}`;
        if (record && key === 'grupos') {
            details = `${cardSection('Miembros del grupo', 'Elige las personas que pertenecen a este grupo.', membershipFields(people.map(person => person.name), record.people, 'Miembros'))}${cardSection('Permisos del grupo', 'Los miembros heredan las opciones de este grupo.', permissionsGrid([['Registro de incidencias · página', true, false, 'Grupo'], ['Operaciones · categoría', false, false, 'Grupo']], 'Página o categoría'))}`;
        }
        if (record && key === 'categorias') {
            details = `${cardSection('Páginas de la categoría', 'Elige las páginas vinculadas a esta categoría.', membershipFields(pages.map(page => page.name), pages.filter(page => page.category === record.name).map(page => page.name), 'Páginas'))}${cardSection('Acceso a la categoría', 'Los permisos se aplican a sus páginas.', permissionsGrid([['Soporte · grupo', true, false, 'Categoría'], ['Diego Ríos · editor', true, true, 'Directo']], 'Persona o grupo'))}`;
        }
    }

    const create = `Crear ${item.singular}`;
    return `${crumb(key, item.title, record ? 'Editar' : 'Crear')}${heading(record?.name || create, '', key === 'usuarios' && record ? button('Permisos', `usuarios/permisos/${record.id}`) : '')}
        <form class="stack form-panel" data-submit="record" data-key="${key}" data-id="${record?.id || ''}">${cardSection('Información básica', '', `<div class="field-grid">${fields}</div>`)}${details}${actionBar(record ? 'Guardar cambios' : create, key)}</form>
        ${record ? `<div class="row subdivide form-panel">${control(`Eliminar ${item.singular}`, 'delete-record', 'compact danger', `data-key="${key}" data-id="${record.id}"`)}</div>` : ''}`;
}

function userPermissions(person) {
    const rows = [ ['Registro de incidencias', true, false, 'Heredado'], ['Seguimiento de soporte', true, false, 'Heredado'], ['Operaciones · categoría', false, false, 'Directo'], ['Centro de operaciones', false, false, 'Directo'] ];
    return `${crumb('usuarios', 'Usuarios', 'Permisos')}${heading(`Permisos de ${person.name}`, 'Revisa la pertenencia a grupos y el acceso asignado directamente.', button('Editar usuario', `usuarios/editar/${person.id}`))}
        ${person.role === 'admin' ? cardSection('Acceso de administración', '', '<p class="muted">Esta cuenta tiene acceso administrativo a todo el panel.</p>') : `<form class="stack form-panel" data-submit="permissions" data-id="${person.id}">${cardSection('Grupos', 'La pertenencia al grupo concede el acceso que este tenga asignado.', membershipFields(groups.map(group => group.name), person.groups, 'Grupos'))}${cardSection('Acceso a páginas y categorías', 'Puedes añadir permisos directos. Los permisos heredados se gestionan en el grupo o categoría de origen.', permissionsGrid(rows, 'Página o categoría'))}${actionBar('Guardar permisos', 'usuarios')}</form>`}`;
}

function credentialForm(record) {
    const scope = record?.scope || (demo.role === 'editor' ? 'Personal' : 'Compartida');
    const type = record?.protocol || 'Cabecera';
    const personal = scope === 'Personal';
    const basic = type === 'Básica';
    const jwt = type === 'JWT / Bearer';
    const status = record?.active ? 'Activa' : 'Inactiva';
    const linkScope = personal ? 'Tu credencial personal se puede usar al ejecutar las páginas configuradas con ella, según el acceso que cada persona tenga a la página.' : 'Los editores con delegación pueden usar la credencial para el método y destino concedidos.';
    const granters = delegations.filter(grant => grant.credential === record?.id);
    return `${crumb('credenciales', 'Credenciales', record ? 'Editar' : 'Crear')}${heading(record?.name || 'Nueva credencial', 'Configura cómo se autentican las páginas con el servicio de destino.', record ? statusBadge(status) : badge(scope, personal ? 'iris' : 'blue'))}
        <div class="${record ? 'split' : 'form-panel'}"><form class="stack" data-submit="record" data-key="credenciales" data-id="${record?.id || ''}">${cardSection('Tipo de conexión', '', `<div class="field-grid">
        ${inputField('Nombre', 'name', record?.name, { required: true })}${selectField('Tipo', 'protocol', ['Cabecera', 'Básica', 'JWT / Bearer'], type, 'data-credential-type')}
        <div ${jwt ? 'hidden' : ''} data-credential-key>${inputField(basic ? 'Usuario' : 'Nombre de la cabecera', 'auth_key', !record ? '' : basic ? 'cuenta-demo' : 'X-API-Key', { placeholder: 'X-API-Key' })}</div>
        ${inputField('Secreto', 'secret', '', { type: 'password', required: !record, hint: record ? 'Déjalo vacío para conservar el valor guardado.' : 'Usa un valor ficticio en esta demostración.', attributes: 'autocomplete="new-password"' })}
        <div class="full" ${jwt ? '' : 'hidden'} data-credential-jwt><details><summary>Configuración JWT avanzada</summary><div class="field-grid" style="margin-top:.65rem">${selectField('Modo de firma', 'jwt-key', ['HMAC', 'Clave PEM'], 'HMAC')}${inputField('Emisor', 'issuer', '', { placeholder: 'servicio-demo' })}</div></details></div>
        ${textField(`Dominios permitidos${personal ? ' · obligatorio' : ''}`, 'domains', record?.domains, 'Escribe un dominio por línea.', personal ? 'required' : '')}</div><div class="callout">${linkScope}</div>`)}${actionBar(record ? 'Guardar credencial' : 'Crear credencial', 'credenciales')}</form>
        ${record ? `<aside class="stack">${personal ? cardSection('Estado de la credencial', 'Puedes desactivar el uso de esta credencial en tus páginas.', control(record.active ? 'Desactivar credencial' : 'Activar credencial', 'toggle-credential', '', `data-id="${record.id}"`)) : `<section class="card">${cardHead('Delegaciones', 'Cada acceso se limita a un editor, método y destino.', control('Añadir delegación', 'add-delegation', 'compact', `data-id="${record.id}"`))}
        ${granters.length ? `<ul class="list">${granters.map(grant => `<li class="list-item">${tile('key', 'amber')}<div class="item-text"><strong>${escapeHTML(grant.editor)}</strong><small>${escapeHTML(grant.method)} · ${escapeHTML(grant.destination)}</small></div>${control('Revocar', 'revoke-delegation', 'compact danger', `data-delegation-index="${delegations.indexOf(grant)}"`)}</li>`).join('')}</ul>` : empty('Sin delegaciones', 'Añade una para dar acceso a un editor.')}</section>`}<div class="row">${control('Eliminar credencial', 'delete-record', 'compact danger', `data-key="credenciales" data-id="${record.id}"`)}</div></aside>` : ''}</div>`;
}

function profileView() {
    const user = demoUser();
    return `${crumb(demo.role === 'user' ? 'portal' : 'panel', demo.role === 'user' ? 'Mis aplicaciones' : 'Panel', 'Mi perfil')}${heading('Mi perfil', 'Actualiza tu cuenta, idioma y preferencias de interfaz.')}
        <div class="split"><form class="stack" data-submit="profile">${cardSection('Datos de la cuenta', '', `<div class="field-grid">${inputField('Nombre', 'name', user.name, { required: true })}${inputField('Correo electrónico', 'email', user.email, { type: 'email', required: true })}${selectField('Idioma', 'locale', [['es', 'Español'], ['en', 'English']], user.locale || 'es')}
        <details class="full"><summary>Cambiar contraseña</summary><div class="field-grid" style="margin-top:.65rem">${inputField('Contraseña nueva', 'password', '', { type: 'password', attributes: 'autocomplete="new-password"' })}${inputField('Confirmar contraseña', 'confirmation', '', { type: 'password', attributes: 'autocomplete="new-password"' })}</div></details></div><div class="form-actions"><button class="button primary" type="submit">Guardar perfil</button></div>`)}</form>
        ${cardSection('Apariencia', 'Selecciona el tema de la interfaz.', `<div class="theme-options">${[['light', 'Claro'], ['dark', 'Oscuro'], ['glass', 'Glass']].map(([key, label]) => `<label class="theme-option"><span class="theme-sample ${key}" aria-hidden="true"></span><span class="row" style="gap:.32rem"><input type="radio" name="theme" value="${key}" data-theme-choice ${demo.theme === key ? 'checked' : ''}>${label}</span></label>`).join('')}</div>`)}</div>`;
}
