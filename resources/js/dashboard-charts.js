import { init, use } from 'echarts/core';
import { BarChart, GaugeChart, LineChart, PieChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { CanvasRenderer } from 'echarts/renderers';

use([BarChart, GaugeChart, LineChart, PieChart, GridComponent, LegendComponent, TooltipComponent, CanvasRenderer]);

const text = value => ['string', 'number', 'boolean'].includes(typeof value) ? String(value) : '';
const number = value => ['string', 'number'].includes(typeof value) && value !== '' && Number.isFinite(Number(value)) ? Number(value) : null;
const point = item => ({
    label: text(Array.isArray(item) ? item[0] : item?.x),
    value: number(Array.isArray(item) ? item[1] : item?.y ?? item),
});

function chartData(config, data) {
    const type = config.type === 'chart' ? config.subtype || 'line' : config.type;
    const label = text(config.label) || 'Data';
    const categories = (Array.isArray(data?.categories) ? data.categories : Array.isArray(data?.labels) ? data.labels : []).map(text);
    let series;

    if (type === 'gauge') {
        series = [{ name: label, data: [data?.value ?? data] }];
    } else if (type === 'sparkline' || Array.isArray(data)) {
        series = [{ name: label, data: Array.isArray(data) ? data : data?.history }];
    } else if (Array.isArray(data?.series)) {
        series = data.series.every(item => !item || typeof item !== 'object')
            ? [{ name: label, data: data.series }]
            : data.series;
    } else {
        series = [];
    }

    return {
        type,
        categories,
        series: series.map((entry, index) => ({
            name: text(entry?.name) || (series.length === 1 ? label : `${label} ${index + 1}`),
            points: Array.isArray(entry?.data) ? entry.data.map(point) : [],
        })).filter(entry => entry.points.length),
    };
}

function labelsFor(data) {
    const length = Math.max(data.categories.length, ...data.series.map(series => series.points.length));
    return Array.from({ length }, (_, index) => data.categories[index] || data.series.find(series => series.points[index]?.label)?.points[index].label || String(index + 1));
}

function dataTable(labels, series) {
    const table = document.createElement('table');
    const heading = table.createTHead().insertRow();
    for (const name of ['', ...series.map(entry => entry.name)]) {
        const cell = document.createElement('th');
        cell.scope = 'col';
        cell.textContent = name;
        heading.append(cell);
    }
    const body = table.createTBody();
    labels.forEach((label, index) => {
        const row = body.insertRow();
        const category = document.createElement('th');
        category.scope = 'row';
        category.textContent = label;
        row.append(category);
        series.forEach(entry => { row.insertCell().textContent = entry.points[index]?.value ?? '—'; });
    });
    return table;
}

function optionsFor(config, data, labels, root) {
    const style = getComputedStyle(root);
    const foreground = style.getPropertyValue('--text-main').trim();
    const muted = style.getPropertyValue('--text-muted').trim();
    const line = style.getPropertyValue('--border').trim();
    const options = {
        animation: !matchMedia('(prefers-reduced-motion: reduce)').matches,
        color: ['#9867e3', '#218d76', '#d48520', '#4b78c7', '#b63e71'],
        tooltip: { renderMode: 'richText', confine: true, trigger: 'axis' },
        textStyle: { color: foreground, fontFamily: 'system-ui, sans-serif' },
    };
    const { type, series } = data;

    if (type === 'gauge') {
        const value = series[0]?.points[0]?.value;
        return { ...options, tooltip: { ...options.tooltip, trigger: 'item' }, series: [{
            type: 'gauge', progress: { show: true }, detail: { color: foreground, formatter: val => `${val}${text(config.units)}` },
            data: value === null || value === undefined ? [] : [{ value, name: series[0].name }],
        }] };
    }

    if (type === 'pie' || type === 'donut') {
        return { ...options, tooltip: { ...options.tooltip, trigger: 'item' }, legend: { type: 'scroll', bottom: 0, textStyle: { color: muted } }, series: [{
            type: 'pie', radius: type === 'donut' ? ['36%', '67%'] : '67%', center: ['50%', '45%'],
            label: { show: false },
            data: labels.map((name, index) => ({ name, value: series[0]?.points[index]?.value })),
        }] };
    }

    const compact = type === 'sparkline';
    const legend = !compact && series.length > 1;
    return {
        ...options,
        grid: compact ? { top: 4, bottom: 4, left: 3, right: 3 } : { top: 18, bottom: legend ? 53 : 30, left: 48, right: 18 },
        legend: { show: legend, type: 'scroll', bottom: 0, textStyle: { color: muted } },
        xAxis: { type: 'category', data: labels, show: !compact, axisLabel: { color: muted, hideOverlap: true } },
        yAxis: { type: 'value', show: !compact, axisLabel: { color: muted }, splitLine: { lineStyle: { color: line, type: 'dashed' } } },
        series: series.map(entry => ({
            name: entry.name, type: type === 'bar' ? 'bar' : 'line', smooth: type !== 'bar', showSymbol: false,
            areaStyle: type === 'area' ? { opacity: .14 } : undefined,
            data: entry.points.map(item => item.value),
        })),
    };
}

export function mountChart(body, config, sample) {
    const graph = document.createElement('div');
    graph.setAttribute('aria-hidden', 'true');
    const stat = document.createElement('strong');
    stat.className = 'stat-value';
    const details = document.createElement('details');
    details.className = 'chart-accessible table-container';
    const summary = document.createElement('summary');
    summary.textContent = body.closest('[data-chart-data-label]')?.dataset.chartDataLabel || 'Chart data';
    details.append(summary);
    body.replaceChildren(stat, graph, details);

    let chart;
    const resize = new ResizeObserver(() => chart?.resize());
    resize.observe(graph);

    function update(widget, raw) {
        const data = chartData(widget, raw);
        const labels = labelsFor(data);
        stat.hidden = data.type !== 'sparkline' || raw?.value === undefined;
        stat.textContent = text(raw?.value);
        const height = data.type === 'sparkline' ? 65 : Math.min(800, Math.max(100, Number(widget.height) || 250));
        graph.style.height = `${height}px`;
        details.querySelector('table')?.remove();
        details.append(dataTable(labels, data.series));
        if (!chart) chart = init(graph);
        chart.setOption(optionsFor(widget, data, labels, body), { notMerge: true });
    }

    try {
        update(config, sample);
    } catch (error) {
        resize.disconnect();
        chart?.dispose();
        details.open = true;
        graph.hidden = true;
        return { update: () => {}, dispose: () => {} };
    }

    return {
        update,
        dispose() {
            resize.disconnect();
            chart.dispose();
        },
    };
}
