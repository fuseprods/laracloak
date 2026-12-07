/**
 * Laracloak Frontend Engine (Interaction Layer)
 * Handles AJAX interactions for server-rendered components.
 */
function textElement(tag, value, className = '') {
    const element = document.createElement(tag);
    element.textContent = value ?? '';
    element.className = className;
    return element;
}

function safeChartLabel(value) {
    return textElement('span', value).innerHTML.replaceAll('"', '&quot;').replaceAll("'", '&#39;');
}

function chartPoint(point) {
    if (Array.isArray(point)) return point.map(chartPoint);
    if (point && typeof point === 'object') {
        return { x: chartPoint(point.x), y: chartPoint(point.y) };
    }
    return typeof point === 'string' ? safeChartLabel(point) : point;
}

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
            // Try to parse error as JSON
            try {
                const error = await response.json();
                throw new Error(error.error || `Error ${response.status}`);
            } catch (e) {
                throw new Error(e.message || `Error ${response.status}`);
            }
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
            this.slug = form.dataset.slug;
            this.attachEvents();
        }
    }

    attachEvents() {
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
            const hasFiles = Array.from(this.form.querySelectorAll('input[type="file"]')).some(input => input.files.length > 0);

            const data = hasFiles ? formData : Object.fromEntries(formData.entries());

            try {
                const result = await Api.post(`/front/${this.slug}/action`, data);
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
                        ? textElement('pre', 'Response: ' + JSON.stringify(value, null, 2))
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
                        if (mediaTag === 'img') media.alt = 'Upstream response';
                        content.append(media);
                    } else {
                        const link = textElement('a', 'Download File', 'btn btn-primary');
                        link.href = this.objectUrl;
                        link.download = 'upstream-response';
                        content.append(link);
                    }
                }

                if (canRedirect) content.append(textElement('p', 'Redireccionando...', 'mt-4'));
                successBox.replaceChildren(content);
                successBox.style.display = 'block';
                this.form.reset();

                if (canRedirect) setTimeout(() => location.assign(redirect.href), 2000);

            } catch (err) {
                console.error(err);
                errorBox.textContent = err.message || "An error occurred while communicating with the service.";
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

// --- WIDGET RENDERER ENGINE ---
class WidgetRenderer {
    constructor(container) {
        this.container = container;
        this.chartInstance = null;
    }

    render(config, data) {
        const type = config.type || 'unknown';

        switch (type) {
            case 'kpi':
            case 'stat-card':
                this.renderKPI(config, data);
                break;
            case 'sparkline':
                this.renderChart(config, data);
                break;
            case 'progress-card':
                this.renderProgress(config, data);
                break;
            case 'alert-card':
                this.renderAlert(config, data);
                break;
            case 'chart':
            case 'line':
            case 'bar':
            case 'area':
            case 'donut':
            case 'pie':
            case 'gauge':
                this.renderChart(config, data);
                break;
            case 'table':
            case 'leaderboard':
                this.renderTable(config, data);
                break;
            case 'timeline':
                this.renderTimeline(config, data);
                break;
            case 'log-stream':
                this.renderLogs(config, data);
                break;
            case 'html-card':
                this.renderHTML(config, data);
                break;
            default:
                console.warn(`Unknown widget type: ${type}`);
        }
    }

    // 1. KPI / Stat Card (Enhanced)
    renderKPI(config, data) {
        const body = this.container.querySelector('.widget-body');
        const stat = textElement('div', data && typeof data === 'object' ? (data.value ?? '--') : data, 'stat-value');
        stat.style.cssText = 'display:flex; align-items:baseline;';

        if (data?.delta) {
            const colors = { success: '#10b981', danger: '#ef4444', warning: '#f59e0b', neutral: '#94a3b8' };
            const delta = textElement('span', data.delta.value);
            delta.style.cssText = 'font-size:0.8rem; margin-left:8px;';
            delta.style.color = Object.hasOwn(colors, data.delta.color) ? colors[data.delta.color] : colors.neutral;
            stat.append(delta);
        }
        body.replaceChildren(stat);
        if (config.desc) body.append(textElement('div', config.desc, 'stat-desc'));
    }

    renderAlert(config, data) {
        const status = data?.status || config.status || 'info';
        const colors = { info: 'var(--info)', success: 'var(--success)', warning: 'var(--warning)', danger: 'var(--danger)' };
        this.container.style.borderLeft = '4px solid ' + (Object.hasOwn(colors, status) ? colors[status] : colors.info);
        const title = textElement('div', typeof data === 'string' ? data : (data?.title ?? '--'), 'stat-value');
        title.style.fontSize = '1.2rem';
        const body = this.container.querySelector('.widget-body');
        body.replaceChildren(title);
        if (data?.time) body.append(textElement('div', data.time, 'stat-desc'));
    }

    // 3. Progress Card
    renderProgress(config, data) {
        // Data: 75 (number)
        const percent = Math.min(100, Math.max(0, parseFloat(data) || 0));

        const html = `
            <div style="margin-top: 1rem;">
                <div style="display:flex; justify-content:space-between; margin-bottom:4px; font-weight:bold; font-size:1.5rem;">
                    <span>${percent}%</span>
                </div>
                <div style="height: 8px; background: rgba(255,255,255,0.1); border-radius: 4px; overflow: hidden;">
                    <div style="width: ${percent}%; height: 100%; background: var(--primary); transition: width 0.5s ease;"></div>
                </div>
            </div>
        `;
        this.container.querySelector('.widget-body').innerHTML = html;
    }

    // 4. Charts (ApexCharts Wrapper)
    renderChart(config, data) {
        const body = this.container.querySelector('.widget-body');

        // Prepare Series & Options
        // Data expectation: { series: [], categories: [] } OR just simple series array

        let series = [];
        let categories = [];

        if (Array.isArray(data)) {
            // Simple array [10, 20, 30] -> Assume single series
            series = [{ name: safeChartLabel(config.label || 'Data'), data: data.map(chartPoint) }];
        } else if (data && typeof data === 'object') {
            series = Array.isArray(data.series) ? data.series.map(entry => {
                if (!entry || typeof entry !== 'object') return chartPoint(entry);
                return { name: safeChartLabel(entry.name), data: chartPoint(entry.data) };
            }) : [];
            categories = Array.isArray(data.categories) ? data.categories.map(safeChartLabel) : [];
        }

        // Determine Chart Type
        let chartType = config.subtype || 'line';
        if (config.type === 'bar' || config.type === 'area' || config.type === 'donut' || config.type === 'pie' || config.type === 'gauge') {
            chartType = config.type === 'gauge' ? 'radialBar' : config.type;
        }

        // Resolve Theme Colors from CSS Variables
        const getStyle = (name) => getComputedStyle(document.body).getPropertyValue(name).trim();
        const textMuted = getStyle('--text-muted') || '#94a3b8';
        const borderColor = getStyle('--border') || '#334155';
        const textMain = getStyle('--text-main') || '#f8fafc';

        // Detect Mode: If text-main is darker than mid-grey, it's a Light theme
        const isLight = (color) => {
            const hex = color.replace('#', '');
            const r = parseInt(hex.substr(0, 2), 16);
            return r < 128; // Simple heuristic for dark text
        };
        const themeMode = isLight(textMain) ? 'light' : 'dark';

        // Build Options
        let options = {
            series: series,
            chart: {
                type: chartType,
                height: config.height || 250,
                background: 'transparent',
                toolbar: { show: false },
                animations: { enabled: true },
                foreColor: textMuted
            },
            theme: { mode: themeMode, palette: 'palette1' },
            stroke: { curve: 'smooth', width: 2 },
            dataLabels: { enabled: false },
            xaxis: {
                categories: categories,
                labels: { style: { colors: textMuted } },
                axisBorder: { show: false },
                axisTicks: { show: false }
            },
            yaxis: {
                labels: { style: { colors: textMuted } }
            },
            grid: {
                borderColor: borderColor,
                strokeDashArray: 4
            },
            colors: ['#7c3aed', '#10b981', '#f59e0b', '#ef4444'],
            tooltip: { theme: themeMode }
        };

        // Specific overrides
        if (config.type === 'sparkline') {
            options.chart.sparkline = { enabled: true };
            options.chart.height = 60;
            options.stroke.width = 2;

            if (Array.isArray(data?.history)) {
                series = [{ name: safeChartLabel(config.label || 'Data'), data: data.history.map(chartPoint) }];
                options.series = series;

                // Stabilize DOM for Sparkline (Don't destroy container on every update)
                let valEl = body.querySelector('.stat-value');
                let chartContainer = body.querySelector('.sparkline-container');

                if (!valEl) {
                    body.innerHTML = `<div class="stat-value"></div><div class="sparkline-container"></div>`;
                    valEl = body.querySelector('.stat-value');
                    chartContainer = body.querySelector('.sparkline-container');
                }

                valEl.textContent = data.value ?? '';

                // Render or Update
                try {
                    if (!this.chartInstance || !chartContainer.querySelector('.apexcharts-canvas')) {
                        if (this.chartInstance) this.chartInstance.destroy();
                        this.chartInstance = new ApexCharts(chartContainer, options);
                        this.chartInstance.render();
                    } else {
                        this.chartInstance.updateOptions(options);
                    }
                } catch (e) {
                    console.error('Sparkline Render Error:', e);
                }
                return;
            }
        }

        if (chartType === 'radialBar' && config.type === 'gauge') {
            options.plotOptions = {
                radialBar: {
                    startAngle: -135,
                    endAngle: 135,
                    dataLabels: {
                        name: { show: false },
                        value: { offsetY: 10, fontSize: '24px', color: '#f8fafc', formatter: (val) => val + safeChartLabel(config.units || '') }
                    }
                }
            };
            // Gauge usually expects a single number in series array [75]
            if (typeof data === 'number' || (data && typeof data === 'object' && data.value !== undefined)) {
                const val = (typeof data === 'number') ? data : data.value;
                options.series = [Number(val) || 0];
            }
        }

        // Render or Update Generic Charts
        try {
            if (!this.chartInstance || !body.querySelector('.apexcharts-canvas')) {
                body.innerHTML = ''; // Clear spinner or placeholders
                this.chartInstance = new ApexCharts(body, options);
                this.chartInstance.render();
            } else {
                this.chartInstance.updateOptions(options);
            }
        } catch (e) {
            console.error('Chart Render Error:', e, config);
        }
    }

    renderTable(tableConfig, data) {
        const rows = Array.isArray(data) ? data : [];
        const body = this.container.querySelector('.widget-body');
        if (rows.length === 0) {
            body.replaceChildren(textElement('div', 'No data available', 'text-center text-muted p-4'));
            return;
        }

        const columns = tableConfig.columns?.length
            ? tableConfig.columns
            : Object.keys(rows[0] ?? {}).map(key => ({ key, label: key }));
        const wrapper = textElement('div', '', 'table-responsive');
        const table = textElement('table', '', 'datatable');
        const head = table.createTHead().insertRow();
        columns.forEach(column => head.append(textElement('th', column.label || column.key)));

        const tbody = table.createTBody();
        rows.forEach((row, index) => {
            const tr = tbody.insertRow();
            columns.forEach(column => {
                let value = row?.[column.key] ?? '-';
                if (tableConfig.type === 'leaderboard' && column.key === '#') {
                    const rank = row?.rank ?? index + 1;
                    value = ['🥇', '🥈', '🥉'][rank - 1] ?? rank;
                }
                tr.insertCell().textContent = value;
            });
        });
        wrapper.append(table);
        body.replaceChildren(wrapper);
    }

    renderTimeline(config, data) {
        const timeline = document.createElement('div');
        timeline.style.cssText = 'display:flex; flex-direction:column; gap:1rem; padding-left:0.5rem;';
        for (const event of Array.isArray(data) ? data : []) {
            const row = document.createElement('div');
            row.style.cssText = 'display:flex; gap:1rem; align-items:flex-start;';
            const time = textElement('span', event?.time, 'text-muted');
            time.style.cssText = 'min-width:60px; text-align:right;';
            const dot = document.createElement('span');
            dot.style.cssText = 'min-width:10px; height:10px; border-radius:50%; margin-top:5px;';
            dot.style.backgroundColor = event?.type === 'error' ? '#ef4444' : (event?.type === 'success' ? '#10b981' : '#94a3b8');
            const detail = document.createElement('div');
            detail.append(textElement('strong', event?.title));
            if (event?.desc) detail.append(textElement('div', event.desc, 'text-muted'));
            row.append(time, dot, detail);
            timeline.append(row);
        }
        this.container.querySelector('.widget-body').replaceChildren(timeline);
    }

    renderLogs(config, data) {
        const stream = document.createElement('div');
        stream.style.cssText = 'background:#0f172a; padding:1rem; border-radius:6px; font-family:monospace; font-size:0.8rem; max-height:300px; overflow-y:auto;';
        for (const log of Array.isArray(data) ? data : []) {
            const row = document.createElement('div');
            row.style.cssText = 'margin-bottom:4px; border-bottom:1px solid #1e293b; padding-bottom:2px;';
            const level = textElement('strong', '[' + String(log?.level || 'info').toUpperCase() + '] ');
            level.style.color = log?.level === 'error' ? '#f87171' : (log?.level === 'warn' ? '#fbbf24' : '#94a3b8');
            row.append(textElement('span', (log?.time ?? '') + ' ', 'text-muted'), level, textElement('span', log?.message));
            stream.append(row);
        }
        this.container.querySelector('.widget-body').replaceChildren(stream);
    }

    renderHTML(config, data) {
        // Disabled by default for security, but implemented if needed securely or specific widgets
        this.container.querySelector('.widget-body').innerHTML =
            `<div class="alert alert-warning">HTML Widget disabled for security reasons.</div>`;
    }
}


class DashboardHandler {
    constructor() {
        this.container = document.querySelector('.dashboard-container');
        if (!this.container) return;

        this.slug = this.container.dataset.slug;
        this.renderers = new Map();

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
                this.renderers.set(key, {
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

        this.timerLabel.textContent = `${val}${unit} ago`;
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

            const response = await Api.post(`/front/${this.slug}/action`, {}, { signal: controller.signal });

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
        this.renderers.forEach((handler, key) => {
            try {
                const value = this.getNestedValue(data, key);
                if (value !== undefined) {
                    handler.renderer.render(handler.config, value);
                } else {
                    console.debug(`No data found for widget "${key}"`);
                    // Optional: remove spinner and show empty state
                    const body = handler.element.querySelector('.widget-body');
                    if (body && body.querySelector('.spinner')) {
                        body.innerHTML = '<div class="text-muted-foreground text-sm">--</div>';
                    }
                }
            } catch (e) {
                console.error(`Error updating widget "${key}":`, e);
                const body = handler.element.querySelector('.widget-body');
                if (body) body.innerHTML = `<div class="text-danger text-sm">Render Error</div>`;
            }
        });
    }

    getNestedValue(obj, key) {
        if (!obj) return undefined;

        // Handle n8n common response: [{...}] instead of {...}
        let root = obj;
        if (Array.isArray(obj) && obj.length > 0) {
            root = obj[0];
        }

        return key.split('.').reduce((o, i) => (o ? o[i] : undefined), root);
    }
}

// Main App
document.addEventListener('DOMContentLoaded', () => {
    console.log('🏁 DOM Content Loaded - Initializing Laracloak Handlers');
    // Auto-detect components based on DOM presence
    new FormHandler();
    const dashboard = new DashboardHandler();

    if (dashboard.container) {
        console.log(`📊 Dashboard detected with ${dashboard.renderers.size} widgets.`);
    }
});
