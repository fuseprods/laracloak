export function textElement(tag, value, className = '') {
    const element = document.createElement(tag);
    element.textContent = value && typeof value === 'object' ? JSON.stringify(value) : value ?? '';
    element.className = className;
    return element;
}


export function readDashboardValue(data, key) {
    if (typeof key !== 'string' || !key) return undefined;
    const root = Array.isArray(data) ? data[0] : data;
    return key.split('.').reduce((value, part) => (
        value && typeof value === 'object' && Object.hasOwn(value, part) ? value[part] : undefined
    ), root);
}

export class WidgetRenderer {
    constructor(container) {
        this.container = container;
        this.chartInstance = null;
        this.pendingChart = null;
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
        const stat = textElement('div', data && typeof data === 'object' ? (data.value ?? '--') : data, 'stat-value widget-stat-row');

        if (data?.delta) {
            const delta = textElement('span', data.delta.value, 'widget-delta');
            if (['success', 'warning', 'danger'].includes(data.delta.color)) delta.dataset.status = data.delta.color;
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

    // Load the chart library only when a chart is rendered.
    renderChart(config, data) {
        if (this.chartInstance) {
            this.chartInstance.update(config, data);
            return;
        }

        this.pendingChart = { config, data };
        if (this.loadingChart) return;

        this.loadingChart = import('./dashboard-charts.js').then(({ mountChart }) => {
            if (!this.pendingChart || !this.container.isConnected) return;
            const sample = this.pendingChart;
            this.chartInstance = mountChart(this.container.querySelector('.widget-body'), sample.config, sample.data);
        }).catch(() => {
            const body = this.container.querySelector('.widget-body');
            body.textContent = this.container.closest('[data-chart-error]')?.dataset.chartError || 'Chart unavailable';
        }).finally(() => {
            this.loadingChart = null;
            this.pendingChart = null;
        });
    }

    dispose() {
        this.pendingChart = null;
        this.chartInstance?.dispose();
        this.chartInstance = null;
    }

    renderTable(tableConfig, data) {
        const rows = Array.isArray(data) ? data : [];
        const body = this.container.querySelector('.widget-body');
        if (rows.length === 0) {
            const label = this.container.closest('[data-empty-label]')?.dataset.emptyLabel || 'No data available';
            body.replaceChildren(textElement('div', label, 'text-center text-muted p-4'));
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


