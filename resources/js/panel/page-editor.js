import { PageBuilder } from './page-builder.js';

const form = document.querySelector('[data-page-editor]');
const target = form.querySelector('#visual-builder-container');
const textarea = form.elements.config;
const jsonPanel = form.querySelector('#dashboard-json');
const toggle = form.querySelector('[data-toggle-dashboard-json]');
const jsonStatus = form.querySelector('[data-json-status]');
const status = form.querySelector('[data-test-status]');
const test = form.querySelector('[data-test-connection]');
const connectionFields = ['destination_url', 'upstream_method', 'credential_id', 'response_filters'];
const pageType = form.dataset.pageEditor;
const configKey = pageType === 'form' ? 'fields' : 'widgets';
let controller;

function parseConfig() {
    const config = JSON.parse(textarea.value);
    if (!config || typeof config !== 'object' || Array.isArray(config)
        || (configKey in config && (!Array.isArray(config[configKey]) || config[configKey].some(item => typeof item?.type !== 'string')))) {
        throw new Error(form.dataset.invalidJson);
    }
    return config;
}

function setJsonMode(active) {
    target.hidden = active;
    jsonPanel.hidden = !active;
    toggle.setAttribute('aria-pressed', String(active));
    if (active) textarea.focus();
}

let config;
try {
    config = parseConfig();
} catch {
    config = {};
    setJsonMode(true);
}
const builder = new PageBuilder(target, {
    pageType,
    config,
    translations: window.pageBuilderTranslations,
    onConfigChange: updated => { textarea.value = JSON.stringify(updated, null, 2); },
});
if (!jsonPanel.hidden) showInvalidConfig();

function showInvalidConfig() {
    setJsonMode(true);
    textarea.setAttribute('aria-invalid', 'true');
    jsonStatus.textContent = form.dataset.invalidJson;
    jsonStatus.hidden = false;
}

toggle.addEventListener('click', () => {
    if (jsonPanel.hidden) {
        textarea.value = JSON.stringify(builder.getConfig(), null, 2);
        setJsonMode(true);
        return;
    }
    try {
        builder.loadConfig(parseConfig());
        setJsonMode(false);
    } catch {
        showInvalidConfig();
    }
});

textarea.addEventListener('input', () => {
    textarea.removeAttribute('aria-invalid');
    jsonStatus.hidden = true;
});

form.addEventListener('submit', event => {
    if (jsonPanel.hidden) textarea.value = JSON.stringify(builder.getConfig(), null, 2);
    try {
        parseConfig();
    } catch {
        event.preventDefault();
        showInvalidConfig();
    }
});

for (const name of connectionFields) {
    form.elements[name].addEventListener('change', () => {
        controller?.abort();
        builder.setAvailableInput(null);
        status.hidden = true;
    });
}

test.addEventListener('click', async () => {
    if (!form.elements.destination_url.reportValidity()) return;
    controller?.abort();
    const request = new AbortController();
    controller = request;
    test.disabled = true;
    status.hidden = false;
    status.textContent = form.dataset.testing;

    try {
        const response = await fetch(form.dataset.testUrl, {
            method: 'POST',
            signal: request.signal,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.elements._token.value },
            body: JSON.stringify(Object.fromEntries(connectionFields.map(name => [name, form.elements[name].value || null]))),
        });
        const result = await response.json();
        if (request.signal.aborted) return;
        if (!response.ok || !result.ok) throw new Error();
        status.textContent = `${result.message} (HTTP ${result.status})`;
        builder.setAvailableInput(result.payload ?? null);
    } catch {
        if (!request.signal.aborted) {
            status.textContent = form.dataset.testFailed;
            builder.setAvailableInput(null);
        }
    } finally {
        if (controller === request) {
            test.disabled = false;
            controller = null;
        }
    }
});

if (form.elements['categories[]'] && window.TomSelect) {
    new window.TomSelect(form.elements['categories[]'], { plugins: ['remove_button'] });
}
