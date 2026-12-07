const dashboardIntervals = [[5, '5 s'], [10, '10 s'], [30, '30 s'], [60, '1 min'], [300, '5 min'], [900, '15 min'], [1800, '30 min'], [3600, '1 h'], [0, 'Desactivada']];
const dashboardDays = ['Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom', 'Lun'];
const dashboardTypes = ['Acceso', 'Integraciones', 'Otros'];
let apexChartsLoading;

function loadDashboardCharts() {
    if (typeof window.ApexCharts === 'function') return Promise.resolve(window.ApexCharts);
    apexChartsLoading ??= new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/apexcharts@8.10.0/dist/apexcharts.min.js';
        script.integrity = 'sha384-cJlvWpbmoXz6e0KOjuGvRvPAmpbT2/pv/487Wnp9XYCilJSYY343+MEW4+Ivil2k';
        script.crossOrigin = 'anonymous';

        const failed = () => {
            script.remove();
            apexChartsLoading = undefined;
            reject(new Error('ApexCharts no está disponible.'));
        };
        script.addEventListener('load', () => {
            if (typeof window.ApexCharts === 'function') resolve(window.ApexCharts);
            else failed();
        }, { once: true });
        script.addEventListener('error', failed, { once: true });
        document.head.append(script);
    });
    return apexChartsLoading;
}

function dashboardSample(revision) {
    const received = [42, 67, 53, 79, 63, 91, 72 + 2 * revision];
    const resolved = [24, 45, 38, 58, 47, 67, 50 + revision];
    const active = [9 + revision % 4, 6 + Math.floor(revision / 4) % 4, 3];
    const sum = values => values.reduce((total, value) => total + value, 0);
    return {
        received, resolved, active,
        metrics: { received: sum(received), resolved: sum(resolved), active: sum(active), important: 4 + revision % 3 },
        series: [{ name: 'Recibidas', data: received }, { name: 'Resueltas', data: resolved }],
    };
}

function dashboardChartOptions(sample) {
    const colors = ['#7c3aed', '#10b981', '#f59e0b'];
    const themeMode = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
    const styles = getComputedStyle(document.documentElement);
    const muted = styles.getPropertyValue('--muted').trim();
    const options = {
        colors,
        theme: { mode: themeMode, palette: 'palette1' },
        dataLabels: { enabled: false },
        legend: { position: 'bottom', labels: { colors: muted }, onItemClick: { toggleDataSeries: true } },
        tooltip: { theme: themeMode },
    };
    const chart = {
        height: 270,
        background: 'transparent',
        toolbar: { show: false },
        animations: { enabled: !matchMedia('(prefers-reduced-motion: reduce)').matches },
        foreColor: muted,
    };
    return [
        {
            ...options,
            chart: { ...chart, type: 'bar' },
            series: sample.series,
            xaxis: { categories: dashboardDays, axisBorder: { show: false }, axisTicks: { show: false } },
            yaxis: { min: 0, forceNiceScale: true },
            grid: { borderColor: styles.getPropertyValue('--line').trim(), strokeDashArray: 4 },
            plotOptions: { bar: { columnWidth: '60%', borderRadius: 3 } },
            tooltip: { ...options.tooltip, shared: true, intersect: false },
        },
        {
            ...options,
            chart: { ...chart, type: 'donut' },
            labels: dashboardTypes,
            series: sample.active,
            stroke: { width: 0 },
            plotOptions: { pie: { donut: { size: '68%' } } },
        },
    ];
}

function mountDashboardPreview(root) {
    const pause = root.querySelector('[data-dashboard-pause]');
    const select = root.querySelector('[data-dashboard-interval]');
    const refresh = root.querySelector('[data-dashboard-refresh]');
    const age = root.querySelector('[data-dashboard-age]');
    const status = root.querySelector('[data-dashboard-status]');
    const volumes = root.querySelector('[data-dashboard-series="volume"]');
    const distribution = root.querySelector('[data-dashboard-series="distribution"]');
    const ticketTime = root.querySelector('[data-dashboard-ticket-time]');
    const chartNodes = [...root.querySelectorAll('[data-dashboard-chart]')];
    const valueNodes = [...root.querySelectorAll('[data-dashboard-value]')];
    const formatter = new Intl.NumberFormat('es-ES');
    let revision = 0;
    let lastRefresh = Date.now();
    let interval = Number(select.value);
    let paused = !interval;
    let disposed = false;
    let timer;
    let pending;
    let charts = [];
    let chartsReady = false;

    function updateData(sample) {
        valueNodes.forEach(node => { node.textContent = formatter.format(sample.metrics[node.dataset.dashboardValue]); });
        volumes.innerHTML = dashboardDays.map((day, index) => `<tr><th scope="row">${day}</th><td>${sample.received[index]}</td><td>${sample.resolved[index]}</td></tr>`).join('');
        distribution.innerHTML = dashboardTypes.map((type, index) => `<tr><th scope="row">${type}</th><td>${sample.active[index]}</td></tr>`).join('');
    }

    function updateAge() {
        const seconds = Math.floor((Date.now() - lastRefresh) / 1000);
        const [divisor, suffix] = interval >= 3600 ? [3600, 'h'] : interval >= 60 ? [60, 'min'] : [1, 's'];
        age.textContent = `Hace ${Math.round(seconds / divisor)} ${suffix}`;
    }

    function destroyCharts() {
        chartsReady = false;
        charts.forEach(chart => chart.destroy());
        charts = [];
    }

    function showChartFallback() {
        if (disposed) return;
        destroyCharts();
        root.querySelector('[data-dashboard-chart-error]').hidden = false;
        chartNodes.forEach(node => { node.hidden = true; });
        root.querySelectorAll('[data-dashboard-details]').forEach(details => { details.open = true; });
    }

    function updateCharts(sample) {
        if (!chartsReady) return;
        Promise.all([charts[0].updateSeries(sample.series), charts[1].updateSeries(sample.active)]).catch(showChartFallback);
    }

    function cancelRefresh() {
        clearTimeout(pending);
        pending = undefined;
        refresh.removeAttribute('aria-busy');
    }

    function refreshData(manual = false) {
        if (pending || (paused && !manual)) return;
        refresh.setAttribute('aria-busy', 'true');
        if (manual) status.textContent = 'Actualizando datos de ejemplo.';

        pending = setTimeout(() => {
            const sample = dashboardSample(++revision);
            updateData(sample);
            updateCharts(sample);
            lastRefresh = Date.now();
            ticketTime.textContent = new Date(lastRefresh).toLocaleTimeString('es-ES', { hour: '2-digit', minute: '2-digit' });
            updateAge();
            cancelRefresh();
            if (manual) status.textContent = 'Datos de ejemplo actualizados.';
        }, 180);
    }

    function resetTimer() {
        clearInterval(timer);
        if (!paused && interval) timer = setInterval(refreshData, interval * 1000);
    }

    function updateControls() {
        pause.textContent = paused ? 'Reanudar' : 'Pausar';
        pause.disabled = interval === 0;
        updateAge();
        resetTimer();
    }

    pause.addEventListener('click', () => {
        paused = !paused;
        if (paused) cancelRefresh();
        else refreshData();
        updateControls();
    });
    select.addEventListener('change', () => {
        interval = Number(select.value);
        paused = !interval;
        if (paused) cancelRefresh();
        updateControls();
    });
    refresh.addEventListener('click', () => {
        refreshData(true);
        resetTimer();
    });

    updateData(dashboardSample(0));
    updateControls();
    const ageTimer = setInterval(updateAge, 1000);

    loadDashboardCharts().then(async ApexCharts => {
        if (disposed) return;
        const startingRevision = revision;
        charts = dashboardChartOptions(dashboardSample(revision)).map((options, index) => new ApexCharts(chartNodes[index], options));
        await Promise.all(charts.map(chart => chart.render()));
        if (disposed) return;
        chartsReady = true;
        if (revision !== startingRevision) updateCharts(dashboardSample(revision));
    }).catch(showChartFallback);

    return () => {
        disposed = true;
        clearInterval(timer);
        clearInterval(ageTimer);
        cancelRefresh();
        destroyCharts();
    };
}
