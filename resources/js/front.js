import { readDashboardValue, textElement, WidgetRenderer } from './dashboard-widgets.js';

/**
 * Laracloak Frontend Engine (Interaction Layer)
 * Handles AJAX interactions for server-rendered components.
 */
class Api {
    static async post(url, data, requestOptions = {}) {
        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const options = {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
            }
        };

        if (requestOptions.signal) {
            options.signal = requestOptions.signal;
        }

        if (data instanceof FormData) {
            options.body = data;
            // Browser sets Content-Type automatically for FormData with boundary
        } else {
            options.headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(data);
        }

        const response = await fetch(url, options);

        const contentType = response.headers.get('content-type') || '';

        if (!response.ok) {
            const error = await response.json().catch(() => null);
            throw new Error(typeof error?.error === 'string' ? error.error : `HTTP ${response.status}`);
        }

        // Robust JSON detection (handles case-insensitivity and extra parameters)
        if (contentType.toLowerCase().includes('application/json')) {
            const payload = await response.json();
            return { type: 'json', payload: payload, headers: response.headers };
        } else {
            // Return Blob for everything else (text, images, audio)
            return { type: 'blob', payload: await response.blob(), mimeType: contentType || 'text/plain', headers: response.headers };
        }
    }
}

class FormHandler {
    constructor() {
        const form = document.getElementById('dynamic-form');
        if (form) {
            this.form = form;
            this.endpoint = form.dataset.endpoint;
            this.attachEvents();
        }
    }

    attachEvents() {
        // Keep native validation, but let the localized rating hint replace the browser popup.
        this.form.addEventListener('invalid', (event) => {
            const first = this.form.querySelector('input:invalid, select:invalid, textarea:invalid');
            if (!first?.matches('.star-rating input[required]')) return;
            event.preventDefault();
            if (event.target === first) first.focus();
        }, true);

        this.form.addEventListener('submit', async (e) => {
            e.preventDefault();

            const btn = document.getElementById('submit-btn');
            const spinner = btn.querySelector('.spinner');
            const errorBox = document.getElementById('form-error');
            const successBox = document.getElementById('form-success');

            // Reset state
            errorBox.style.display = 'none';
            successBox.style.display = 'none';
            successBox.replaceChildren();
            if (this.objectUrl) {
                URL.revokeObjectURL(this.objectUrl);
                this.objectUrl = null;
            }
            btn.disabled = true;
            spinner.style.display = 'block';

            // Gather Data
            const formData = new FormData(this.form);
            let hasFiles = false;
            for (const input of this.form.querySelectorAll('input[type="file"]')) {
                if (input.files.length) hasFiles = true;
                else formData.delete(input.name);
            }

            const data = hasFiles ? formData : Object.fromEntries(formData.entries());

            try {
                const result = await Api.post(this.endpoint, data);
                const content = document.createDocumentFragment();
                const successMessage = result.headers.get('X-Laracloak-Success');
                const redirectValue = result.headers.get('X-Laracloak-Redirect');
                const redirect = URL.canParse(redirectValue ?? '') ? new URL(redirectValue) : null;
                const canRedirect = redirect && ['http:', 'https:'].includes(redirect.protocol)
                    && !redirect.username && !redirect.password;

                if (successMessage) {
                    content.append(textElement('p', this.hex2utf8(successMessage)));
                } else if (result.type === 'json') {
                    const value = result.payload;
                    const message = value?.message ?? (typeof value?.success === 'string' ? value.success : null);
                    content.append(message == null
                        ? textElement('pre', JSON.stringify(value, null, 2))
                        : textElement('p', message));
                } else if (result.mimeType.startsWith('text/plain')) {
                    content.append(textElement('pre', await result.payload.text()));
                } else {
                    this.objectUrl = URL.createObjectURL(result.payload);
                    const [mime] = result.mimeType.split('/');
                    const mediaTag = { image: 'img', audio: 'audio', video: 'video' }[mime];

                    if (mediaTag) {
                        const media = document.createElement(mediaTag);
                        media.src = this.objectUrl;
                        media.controls = true;
                        media.style.maxWidth = '100%';
                        if (mediaTag === 'img') media.alt = this.form.dataset.responseLabel;
                        content.append(media);
                    } else {
                        const link = textElement('a', this.form.dataset.downloadLabel, 'btn btn-primary');
                        link.href = this.objectUrl;
                        link.download = 'upstream-response';
                        content.append(link);
                    }
                }

                if (canRedirect) content.append(textElement('p', this.form.dataset.redirectLabel, 'mt-4'));
                successBox.replaceChildren(content);
                successBox.style.display = 'block';
                this.form.reset();

                if (canRedirect) setTimeout(() => location.assign(redirect.href), 2000);

            } catch (err) {
                errorBox.textContent = err.message || this.form.dataset.errorLabel;
                errorBox.style.display = 'block';
            } finally {
                btn.disabled = false;
                spinner.style.display = 'none';
            }
        });
    }

    hex2utf8(hex) {
        try {
            let str = '';
            for (let i = 0; i < hex.length; i += 2) {
                str += String.fromCharCode(parseInt(hex.substr(i, 2), 16));
            }
            return decodeURIComponent(escape(str));
        } catch (e) {
            return hex;
        }
    }
}

class DashboardHandler {
    constructor() {
        this.container = document.querySelector('.dashboard-container');
        if (!this.container) return;

        this.endpoint = this.container.dataset.endpoint;
        this.renderers = [];

        // Timer state
        this.timer = null;
        this.isPaused = false;
        this.isFetching = false;
        this.activeFetchController = null;

        // Load preference or default
        // User requested: Always default to the server-provided value on load, ignoring previous session storage.
        // const savedInterval = localStorage.getItem('dashboard_interval_' + this.slug);
        // this.interval = savedInterval ? parseInt(savedInterval) : (window.DASHBOARD_REFRESH_RATE || 60);
        this.interval = (typeof window.DASHBOARD_REFRESH_RATE !== 'undefined') ? window.DASHBOARD_REFRESH_RATE : 60;

        // Bind Controls
        this.pauseBtn = document.getElementById('pause-btn');
        this.playIcon = document.getElementById('play-icon');
        this.pauseIcon = document.getElementById('pause-icon');
        this.intervalSelect = document.getElementById('interval-select');
        this.refreshBtn = document.getElementById('refresh-now-btn');
        this.timerLabel = document.getElementById('refresh-timer');

        if (this.intervalSelect) this.intervalSelect.value = this.interval;

        // Set initial UI state
        if (this.interval === 0) {
            this.isPaused = true;
        }
        this.setPausedUI(this.isPaused);

        // Last Fetch Time
        this.lastFetch = Date.now();
        this.uiTimer = null;

        this.bindEvents();

        // Initialize Renderers for each widget
        this.container.querySelectorAll('.widget-container').forEach(el => {
            const key = el.dataset.widgetKey;
            if (key) {
                this.renderers.push({
                    key,
                    element: el,
                    renderer: new WidgetRenderer(el),
                    config: JSON.parse(el.dataset.config || '{}')
                });
            }
        });

        this.init();
    }

    bindEvents() {
        if (this.refreshBtn) {
            this.refreshBtn.addEventListener('click', () => {
                this.fetchData({ allowWhenPaused: true });
                this.resetTimer();
            });
        }

        if (this.pauseBtn) {
            this.pauseBtn.addEventListener('click', () => this.togglePause());
        }

        if (this.intervalSelect) {
            this.intervalSelect.addEventListener('change', (e) => {
                this.interval = parseInt(e.target.value);
                localStorage.setItem('dashboard_interval_' + this.slug, this.interval);
                this.updateTimeLabel(); // Update immediately on change

                if (this.interval === 0) {
                    this.isPaused = true;
                    this.stopTimer();
                    this.abortActiveFetch();
                    this.setPausedUI(true);
                } else {
                    this.isPaused = false;
                    this.startTimer();
                    this.setPausedUI(false);
                }
            });
        }
    }

    async init() {
        await this.fetchData({ allowWhenPaused: true });
        this.startTimer();
        this.startUITimer();
    }

    startTimer() {
        this.stopTimer();
        if (this.interval > 0 && !this.isPaused) {
            console.log(`Auto-refresh active: ${this.interval}s`);
            this.timer = setInterval(() => this.fetchData(), this.interval * 1000);
        }
    }

    startUITimer() {
        if (this.uiTimer) clearInterval(this.uiTimer);
        this.uiTimer = setInterval(() => this.updateTimeLabel(), 1000);
        this.updateTimeLabel();
    }

    updateTimeLabel() {
        if (!this.timerLabel) return;

        const secondsSince = Math.floor((Date.now() - this.lastFetch) / 1000);

        // Determine unit based on dropdown interval
        // If interval is seconds (<60), show seconds.
        // If interval is minutes (>=60), show minutes rounded.
        // If interval is hours (>=3600), show hours rounded? Or mix?
        // User requested: "Units passed on dropdown units and rounded to integers".

        let val, unit;

        if (this.interval >= 3600) {
            val = Math.round(secondsSince / 3600);
            unit = 'h';
        } else if (this.interval >= 60) {
            val = Math.round(secondsSince / 60);
            unit = 'm';
        } else {
            val = secondsSince;
            unit = 's';
        }

        this.relativeTime ??= new Intl.RelativeTimeFormat(document.documentElement.lang || 'en', { style: 'short' });
        this.timerLabel.textContent = this.relativeTime.format(-val, { h: 'hour', m: 'minute', s: 'second' }[unit]);
    }

    stopTimer() {
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
        }
    }

    resetTimer() {
        this.stopTimer();
        this.startTimer();
    }

    togglePause() {
        this.isPaused = !this.isPaused;
        this.setPausedUI(this.isPaused);

        if (this.isPaused) {
            this.stopTimer();
            this.abortActiveFetch();
        } else {
            this.fetchData({ allowWhenPaused: true });
            this.startTimer();
        }
    }

    setPausedUI(isPaused) {
        if (!this.pauseBtn) return;

        if (isPaused) {
            this.pauseBtn.classList.remove('status-playing');
            this.pauseBtn.classList.add('status-paused');
        } else {
            this.pauseBtn.classList.remove('status-paused');
            this.pauseBtn.classList.add('status-playing');
        }
    }

    abortActiveFetch() {
        if (this.activeFetchController) {
            this.activeFetchController.abort();
            this.activeFetchController = null;
        }
    }

    async fetchData(options = {}) {
        const { allowWhenPaused = false } = options;

        if (this.isPaused && !allowWhenPaused) {
            return;
        }

        if (this.isFetching) {
            return;
        }

        const controller = new AbortController();
        this.activeFetchController = controller;
        this.isFetching = true;

        try {
            const btn = this.refreshBtn;
            if (btn) btn.classList.add('animate-spin');

            this.lastFetch = Date.now(); // Track time
            this.updateTimeLabel();

            const response = await Api.post(this.endpoint, {}, { signal: controller.signal });

            if (response.type === 'json') {
                this.updateWidgets(response.payload);
            } else {
                console.warn('Expected JSON response but received:', response.type);
            }
        } catch (err) {
            if (err.name === 'AbortError') {
                console.debug('Dashboard fetch aborted');
                return;
            }
            console.error('Dashboard Fetch Error:', err);
        } finally {
            if (this.activeFetchController === controller) {
                this.activeFetchController = null;
            }
            this.isFetching = false;
            if (this.refreshBtn) this.refreshBtn.classList.remove('animate-spin');
        }
    }

    updateWidgets(data) {
        this.renderers.forEach(handler => {
            try {
                const value = readDashboardValue(data, handler.key);
                if (value !== undefined) {
                    handler.renderer.render(handler.config, value);
                } else {
                    const body = handler.element.querySelector('.widget-body');
                    handler.renderer.dispose();
                    body.textContent = this.container.dataset.emptyLabel;
                }
            } catch {
                const body = handler.element.querySelector('.widget-body');
                if (body) body.textContent = this.container.dataset.chartError;
            }
        });
    }

}

new FormHandler();
const dashboard = new DashboardHandler();
window.addEventListener("pagehide", event => {
    if (event.persisted || !dashboard.container) return;
    dashboard.stopTimer();
    dashboard.abortActiveFetch();
    dashboard.renderers.forEach(handler => handler.renderer.dispose());
});
