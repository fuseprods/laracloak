const app = document.querySelector('#app');
const dialog = document.querySelector('#modal');
const toast = document.querySelector('#toast');
let toastTimer;
let confirmAction;
let routeNotice;
let disposeDashboard;

function showNotice(message) {
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.hidden = true; }, 4000);
}

function roleOptions() {
    return Object.entries(roleLabels).map(([key, text]) => `<option value="${key}" ${demo.role === key ? 'selected' : ''}>${text}</option>`).join('');
}

function navLink(label, route, symbol) {
    const active = demo.route === route || demo.route.startsWith(`${route}/`);
    return `<a class="nav-link" href="#${route}" ${active ? 'aria-current="page"' : ''}>${icon(symbol)}${label}</a>`;
}

function sidebar() {
    const sections = [
        ['Espacio de trabajo', [['Resumen', 'panel', 'grid'], ['Formularios', 'formularios', 'form'], ['Dashboards', 'dashboards', 'chart']]],
        ['Administración', [['Usuarios', 'usuarios', 'users'], ['Grupos', 'grupos', 'group'], ['Categorías', 'categorias', 'folder']]],
        ['Integraciones', [['Credenciales', 'credenciales', 'key']]],
    ];
    const navigation = sections.map(([title, links]) => {
        const visible = links.filter(([, path]) => audienceAllows(catalog[path]?.audience || 'staff'));
        return visible.length ? `<div class="nav-section"><p class="nav-label">${title}</p>${visible.map(link => navLink(...link)).join('')}</div>` : '';
    }).join('');
    return `<aside class="sidebar" id="sidebar">${brand(demo.role === 'user' ? 'portal' : 'panel')}<nav aria-label="Secciones del panel">${navigation}</nav>
        <div class="sidebar-end">${navLink('Abrir portal', 'portal', 'arrow')}${navLink('Mapa de pantallas', 'mapa', 'map')}</div></aside>`;
}

function panelShell(content) {
    return `<div class="shell">${sidebar()}<button type="button" class="nav-shade" data-action="close-nav" aria-label="Cerrar navegación" tabindex="-1"></button><div class="workspace">
        <header class="topbar"><div class="row"><button type="button" class="button icon-button menu-toggle" data-action="toggle-nav" aria-controls="sidebar" aria-expanded="false" aria-label="Abrir navegación">${icon('menu')}</button><span class="top-kicker">Propuesta de interfaz</span></div>
        <div class="row">${control(`${icon('search')}<span>Buscar pantalla</span><kbd class="shortcut">Ctrl K</kbd>`, 'open-search', 'search-trigger', 'aria-label="Buscar pantalla"')}<label><span class="sr-only">Rol para la demostración</span><select class="role-select" data-role>${roleOptions()}</select></label><a href="#perfil" aria-label="Mi perfil" title="Mi perfil">${personMark(demoUser())}</a></div></header>
        <main class="content" id="contenido" tabindex="-1">${content}</main></div></div>`;
}

function pageFor(route) {
    const [key, subpage, id] = route.split('/');

    if (key === 'inicio') return landingView();
    if (key === 'acceso') return loginView();
    if (key === 'portal') return portalView();
    if (key === 'error') return errorView(subpage || '404');
    if (key === 'mapa') return panelShell(mapView());
    if (key === 'perfil') return demo.role === 'user'
        ? `${publicBar(true)}<main class="public-wrap front-content" id="contenido" tabindex="-1">${profileView()}</main>`
        : panelShell(profileView());
    if (key === 'panel') return audienceAllows('staff') ? panelShell(summaryView()) : errorView('403');

    if (key === 'uso') {
        const page = pages.find(item => item.id === subpage);
        if (!page || page.status !== 'Publicado') return errorView('404');
        if (!visiblePages().includes(page)) return errorView('403');
        return page.kind === 'formularios' ? publicFormView(page) : publicDashboardView(page);
    }

    if (!catalog[key]) return errorView('404');
    if (!audienceAllows(catalog[key].audience)) return errorView('403');
    if (!subpage) return panelShell(directoryView(key));

    const entry = visibleRecords(key).find(record => record.id === id);
    if (subpage !== 'nuevo' && !entry) return errorView('404');
    if (key === 'usuarios' && subpage === 'permisos') return panelShell(userPermissions(entry));
    if (subpage !== 'editar' && subpage !== 'nuevo') return errorView('404');
    if (key === 'formularios' || key === 'dashboards') return panelShell(builderView(key, entry));
    if (key === 'credenciales') return panelShell(credentialForm(entry));
    return panelShell(recordForm(key, entry));
}

function render(focus = false) {
    disposeDashboard?.();
    app.innerHTML = pageFor(demo.route);
    document.documentElement.dataset.theme = demo.theme;
    const dashboard = app.querySelector('[data-dashboard-preview]');
    disposeDashboard = dashboard ? mountDashboardPreview(dashboard) : undefined;
    const title = app.querySelector('h1')?.textContent || 'Propuesta de interfaz';
    document.title = `${title} · Laracloak`;
    if (focus) document.querySelector('#contenido')?.focus({ preventScroll: true });
}

function navigate(route, message) {
    if (location.hash === `#${route}`) {
        render(true);
        if (message) showNotice(message);
        return;
    }
    routeNotice = message;
    location.hash = route;
}

function readRoute(focus = false) {
    closeSidebar();
    demo.route = location.hash.slice(1) || 'panel';
    demo.currentTab = 'diseno';
    demo.selected = 0;
    clearTimeout(toastTimer);
    toast.hidden = true;
    render(focus);
    window.scrollTo(0, 0);
    if (routeNotice) showNotice(routeNotice);
    routeNotice = undefined;
}

function activeBuilder() {
    const [key, , id] = demo.route.split('/');
    const item = catalog[key]?.records.find(record => record.id === id);
    return builderFor(key, item);
}

function openDialog(title, body, wide = false) {
    dialog.classList.toggle('dialog-wide', wide);
    dialog.innerHTML = `<div class="row space-between" style="margin-bottom:.75rem"><h2 id="dialog-title">${escapeHTML(title)}</h2>${control('✕', 'close-dialog', 'compact icon-button', 'aria-label="Cerrar"')}</div>${body}`;
    if (!dialog.open) dialog.showModal();
    dialog.querySelector('[data-dialog-focus]')?.focus();
}

function openSearch() {
    openDialog('Buscar pantalla', `<label class="field"><span class="sr-only">Nombre de pantalla</span><input type="search" placeholder="Ej. Credenciales" data-search-all data-dialog-focus></label><div class="search-results" data-search-results></div>`);
    searchAll('');
}

function normalize(query) {
    return query.trim().toLocaleLowerCase('es').normalize('NFD').replace(/\p{Diacritic}/gu, '');
}

function searchAll(query) {
    const all = map.flatMap(section => section.entries).filter(([, , route]) => {
        const [key] = route.split('/');
        return audienceAllows(catalog[key]?.audience || (key === 'panel' ? 'staff' : 'any'));
    });
    const matches = all.filter(([title, uri]) => normalize(`${title} ${uri}`).includes(normalize(query)));
    dialog.querySelector('[data-search-results]').innerHTML = matches.length ? matches.map(([title, uri, route]) => `<a href="#${route}">${title}<small>${uri}</small></a>`).join('') : empty('Sin coincidencias', 'Prueba con el nombre de una sección.');
}

function filterList(scope) {
    const query = normalize(scope.querySelector('[data-filter-text]')?.value || '');
    const filter = scope.querySelector('[data-filter-tag]')?.value || '';
    const items = [...scope.querySelectorAll('[data-find-item]')];
    const count = items.filter(item => {
        const match = normalize(item.dataset.search).includes(query) && (!filter || item.dataset.tags === filter);
        item.hidden = !match;
        return match;
    }).length;
    scope.querySelector('[data-filter-empty]').hidden = count !== 0;
    const table = scope.querySelector('[data-filter-body]');
    if (table) table.hidden = count === 0;
    const summary = scope.querySelector('[data-filter-count]');
    if (summary) summary.textContent = `${count} ${count === 1 ? 'resultado' : 'resultados'}`;
}

function closeSidebar() {
    document.body.classList.remove('nav-open');
    app.querySelector('[data-action="toggle-nav"]')?.setAttribute('aria-expanded', 'false');
}

function openSidebar() {
    document.body.classList.add('nav-open');
    app.querySelector('[data-action="toggle-nav"]').setAttribute('aria-expanded', 'true');
    app.querySelector('#sidebar a')?.focus();
}

function focusAction(action, extra = '') {
    app.querySelector(`[data-action="${action}"]${extra}`)?.focus();
}

function savePage() {
    const model = activeBuilder();
    const key = model.key;
    const original = catalog[key].records.find(item => `${key}/${item.id}` === model.id);
    if (!model.name.trim() || !/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(model.slug.trim())) {
        demo.currentTab = 'publicacion';
        render();
        app.querySelector(`[name="${model.name.trim() ? 'slug' : 'name'}"]`)?.focus();
        showNotice('Escribe un nombre y un identificador de URL válido.');
        return;
    }
    const entry = { kind: key, name: model.name.trim(), slug: model.slug.trim(), category: model.category, status: model.published ? 'Publicado' : 'Borrador', updated: 'Ahora', description: original?.description || 'Aplicación creada en la demostración.', owner: original?.owner || demoUser().id };
    if (original) Object.assign(original, entry);
    else {
        entry.id = `pagina-${Date.now()}`;
        pages.unshift(entry);
        catalog[key].records.unshift(entry);
        demo.builders.set(`${key}/${entry.id}`, { ...model, id: `${key}/${entry.id}` });
        demo.builders.delete(model.id);
    }
    navigate(key, 'Cambios guardados en la demostración.');
}

function previewPage() {
    const model = activeBuilder();
    if (!model.isForm) return dashboardPreview(model);
    const content = model.items.length ? model.items.map(item => inputField(escapeHTML(componentTitle(item)), 'preview', '', { attributes: 'disabled' })).join('') : empty('Todavía no hay componentes', 'Añade campos desde Diseño.');
    openDialog(model.name || 'Vista previa', `<div class="stack"><p class="muted small">Vista previa de la configuración actual.</p>${content}</div>`);
}

function updateBuilder(controlElement) {
    const { action, type, step, index, tab } = controlElement.dataset;
    const model = activeBuilder();
    const currentIndex = Number(index);

    if (action === 'editor-tab') {
        demo.currentTab = tab;
        render();
        focusAction(action, `[data-tab="${tab}"]`);
        return;
    }
    if (action === 'add-item') {
        const label = formTools.find(option => option[0] === type)?.[1];
        model.items.push({ type, label, name: `campo_${model.items.length + 1}`, required: false });
        demo.selected = model.items.length - 1;
    }
    if (action === 'select-item') demo.selected = currentIndex;
    if (action === 'remove-item') {
        model.items.splice(demo.selected, 1);
        demo.selected = Math.max(0, Math.min(demo.selected, model.items.length - 1));
    }
    if (action === 'shift-item') {
        const destination = currentIndex + Number(step);
        if (destination < 0 || destination >= model.items.length) return;
        const [item] = model.items.splice(currentIndex, 1);
        model.items.splice(destination, 0, item);
        demo.selected = destination;
    }
    render();
    if (model.items.length) focusAction('select-item', `[data-index="${demo.selected}"]`);
    else focusAction('add-item');
}

function applyJson() {
    const model = activeBuilder();
    const feedback = app.querySelector('[data-json-feedback]');
    try {
        const parsed = JSON.parse(app.querySelector('[data-builder-json]').value);
        const items = parsed[model.isForm ? 'fields' : 'widgets'];
        if (!Array.isArray(items) || !items.every(item => item && typeof item.type === 'string')) throw new Error();
        if (typeof parsed.title === 'string') model.name = parsed.title;
        if (model.isForm) {
            model.items = items;
            demo.selected = 0;
        } else applyDashboardConfig(model.dashboard, items);
        feedback.textContent = 'JSON aplicado. Puedes volver a Diseño.';
    } catch {
        feedback.textContent = 'Revisa el JSON y la lista de campos o widgets.';
    }
}

function testConnection() {
    const model = activeBuilder();
    const feedback = app.querySelector('[data-connection-feedback]');
    const isHttps = /^https:\/\/[^\s]+$/i.test(model.destination);
    feedback.hidden = false;
    feedback.className = `callout ${isHttps ? 'success' : 'error'}`;
    feedback.textContent = isHttps ? 'Conexión de ejemplo correcta. Respuesta HTTP 200 simulada.' : 'Introduce una URL HTTPS válida antes de probar.';
}

function saveRecord(form, data) {
    const key = form.dataset.key;
    const collection = catalog[key].records;
    let record = collection.find(entry => entry.id === form.dataset.id);
    const creating = !record;

    if (key === 'usuarios' && data.get('password') !== data.get('confirmation')) {
        const confirmation = form.elements.confirmation;
        confirmation.setCustomValidity('Las contraseñas deben coincidir.');
        confirmation.reportValidity();
        return;
    }
    if (creating) record = { id: `demo-${Date.now()}`, groups: [], tone: 'iris' };
    record.name = data.get('name').trim();
    if (key === 'usuarios') Object.assign(record, { email: data.get('email'), role: data.get('role') });
    if (key === 'credenciales') Object.assign(record, { protocol: data.get('protocol'), scope: record.scope || (demo.role === 'editor' ? 'Personal' : 'Compartida'), domains: data.get('domains'), owner: record.owner || demoUser().id, active: record.active ?? true, pages: record.pages || 0 });
    if (['grupos', 'categorias'].includes(key)) record.description = data.get('description');
    if (key === 'grupos') record.people = data.getAll('membership');
    if (key === 'categorias' && !creating) {
        const selections = data.getAll('membership');
        pages.forEach(page => {
            if (selections.includes(page.name)) page.category = record.name;
        });
    }

    if (creating) collection.unshift(record);
    navigate(key, 'Registro guardado en la demostración.');
}

function confirm(title, text, action) {
    confirmAction = action;
    openDialog(title, `<div class="stack"><p class="muted">${text}</p><div class="row">${control('Cancelar', 'close-dialog', '', 'data-dialog-focus')}${control('Confirmar', 'confirm', 'danger')}</div></div>`);
}

function deleteRecord(key, id) {
    const collection = catalog[key].records;
    const record = collection.find(item => item.id === id);
    confirm(`Eliminar ${record.name}`, 'Se eliminará de los datos de la demostración.', () => {
        collection.splice(collection.indexOf(record), 1);
        if (record.kind) pages.splice(pages.indexOf(record), 1);
        navigate(key, 'Registro eliminado de la demostración.');
    });
}

function delegationDialog(source) {
    openDialog('Añadir delegación', `<form class="stack" data-submit="delegation" data-id="${source.dataset.id}">
        ${selectField('Editor', 'editor', people.filter(person => person.role === 'editor').map(person => person.name))}
        ${inputField('Destino exacto', 'destination', '', { type: 'url', required: true, placeholder: 'https://soporte.example.test/incidencias', attributes: 'data-dialog-focus' })}
        ${selectField('Método HTTP', 'method', ['POST', 'GET'], 'POST')}
        <div class="row"><button type="submit" class="button primary">Conceder acceso</button>${control('Cancelar', 'close-dialog', 'ghost')}</div></form>`);
}

const actions = {
    'toggle-nav': () => document.body.classList.contains('nav-open') ? closeSidebar() : openSidebar(),
    'close-nav': closeSidebar,
    'open-search': openSearch,
    'close-dialog': () => dialog.close(),
    'open-screenshot': source => {
        const screenshot = landingScreenshots.find(item => item.id === source.dataset.screenshot);
        if (screenshot) openDialog(screenshot.title, `<img class="dialog-screenshot" src="${screenshot.src}" alt="${escapeHTML(screenshot.alt)}" width="1440" height="960">`, true);
    },
    'editor-tab': updateBuilder,
    'select-item': updateBuilder,
    'shift-item': updateBuilder,
    'add-item': updateBuilder,
    'remove-item': updateBuilder,
    'apply-json': applyJson,
    'test-connection': testConnection,
    'save-page': savePage,
    'page-preview': previewPage,
    'delete-record': source => deleteRecord(source.dataset.key, source.dataset.id),
    'add-delegation': delegationDialog,
    'revoke-delegation': source => {
        confirm('Revocar delegación', 'El editor perderá el uso de esta credencial para el método y destino indicados.', () => {
            delegations.splice(Number(source.dataset.delegationIndex), 1);
            render();
            showNotice('Delegación revocada en la demostración.');
        });
    },
    'toggle-credential': source => {
        const credential = credentials.find(item => item.id === source.dataset.id);
        credential.active = !credential.active;
        render();
        focusAction('toggle-credential');
        showNotice(credential.active ? 'Credencial activada.' : 'Credencial desactivada.');
    },
    'confirm': () => {
        const action = confirmAction;
        dialog.close();
        action?.();
    },
};

document.addEventListener('click', event => {
    const action = event.target.closest('[data-action]');
    if (action) {
        const name = action.dataset.action;
        if (Object.hasOwn(dashboardActions, name)) dashboardActions[name](activeBuilder(), action);
        else actions[name]?.(action);
    }
    if (event.target.closest('.dialog a[href^="#"]')) dialog.close();
    if (event.target.closest('.skip-link')) {
        event.preventDefault();
        app.querySelector('#contenido')?.focus();
    }
});

document.addEventListener('input', event => {
    const element = event.target;
    if (element.matches('[data-filter-text]')) filterList(element.closest('[data-filter-scope]'));
    if (element.matches('[data-search-all]')) searchAll(element.value);
    if (element.matches('[data-item-property]')) {
        const item = activeBuilder().items[demo.selected];
        item[element.name] = element.type === 'checkbox' ? element.checked : element.value;
        const title = app.querySelector('.builder-row.active strong');
        if (title && ['label', 'title'].includes(element.name)) title.textContent = element.value || 'Componente sin título';
    }
    if (element.matches('[data-model-property]')) activeBuilder()[element.name] = element.type === 'checkbox' ? element.checked : element.value;
    if (element.matches('input[data-dashboard-property]')) dashboardChangeProperty(activeBuilder(), element);
    if (element.matches('[name="confirmation"]')) element.setCustomValidity('');
    if (element.matches('[data-submit="delegation"] [name="destination"]')) element.setCustomValidity('');
});

document.addEventListener('change', event => {
    const element = event.target;
    if (element.matches('[data-dashboard-layout]')) changeDashboardLayout(activeBuilder(), element);
    if (element.matches('select[data-dashboard-property]')) dashboardChangeProperty(activeBuilder(), element);
    if (element.matches('[data-filter-tag]')) filterList(element.closest('[data-filter-scope]'));
    if (element.matches('[data-permission]')) demo.permissions.set(element.dataset.permission, element.checked);
    if (element.matches('[data-role]')) {
        demo.role = element.value;
        const [key, , id] = demo.route.split('/');
        if ((key === 'panel' && demo.role === 'user') || !audienceAllows(catalog[key]?.audience)) navigate('portal');
        else if (catalog[key] && id && !visibleRecords(key).some(item => item.id === id)) navigate(key);
        else render();
        app.querySelector('[data-role]')?.focus();
    }
    if (element.matches('[data-theme-choice]')) {
        demo.theme = element.value;
        document.documentElement.dataset.theme = demo.theme;
        showNotice('Tema aplicado a la propuesta.');
    }
    if (element.matches('[data-credential-type]')) {
        const key = app.querySelector('[data-credential-key]');
        const label = key.querySelector('label');
        label.firstChild.textContent = element.value === 'Básica' ? 'Usuario' : 'Nombre de la cabecera';
        key.hidden = element.value === 'JWT / Bearer';
        app.querySelector('[data-credential-jwt]').hidden = element.value !== 'JWT / Bearer';
    }
});

document.addEventListener('submit', event => {
    const form = event.target;
    event.preventDefault();
    const data = new FormData(form);
    const kind = form.dataset.submit;

    if (kind === 'login') { demo.role = data.get('role'); navigate('portal'); }
    if (kind === 'record') saveRecord(form, data);
    if (kind === 'send') { form.reset(); form.querySelector('[data-form-feedback]').hidden = false; }
    if (kind === 'dashboard-payload') dashboardImportPayload(form, data);
    if (kind === 'permissions') {
        people.find(person => person.id === form.dataset.id).groups = data.getAll('membership');
        navigate('usuarios', 'Permisos guardados en la demostración.');
    }
    if (kind === 'delegation') {
        const destination = new URL(data.get('destination'));
        if (destination.protocol !== 'https:' || destination.username || destination.password) {
            const input = form.elements.destination;
            input.setCustomValidity('Indica una URL HTTPS sin credenciales.');
            input.reportValidity();
            return;
        }
        delegations.push({ credential: form.dataset.id, editor: data.get('editor'), method: data.get('method'), destination: destination.href });
        dialog.close();
        render();
        showNotice('Delegación añadida en la demostración.');
    }
    if (kind === 'profile') {
        if (data.get('password') !== data.get('confirmation')) {
            form.elements.confirmation.setCustomValidity('Las contraseñas deben coincidir.');
            form.elements.confirmation.reportValidity();
            return;
        }
        demo.profile[demoUser().id] = { name: data.get('name'), email: data.get('email'), locale: data.get('locale') };
        showNotice('Perfil guardado en la demostración.');
    }
});

document.addEventListener('keydown', event => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        openSearch();
    }
    if (event.key === 'Escape' && document.body.classList.contains('nav-open')) {
        closeSidebar();
        focusAction('toggle-nav');
    }
    const key = event.key;
    const tabs = event.target.closest('[role="tablist"]');
    if (tabs && ['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(key)) {
        event.preventDefault();
        const options = [...tabs.querySelectorAll('[role="tab"]')];
        const current = options.indexOf(event.target);
        const index = key === 'Home' ? 0 : key === 'End' ? options.length - 1 : (current + (key === 'ArrowLeft' ? -1 : 1) + options.length) % options.length;
        options[index].click();
    }
});

document.querySelector('link[rel="icon"]').href = `favicon-laracloak-${brandVersion}.png`;
window.addEventListener('hashchange', () => readRoute(true));
readRoute();
