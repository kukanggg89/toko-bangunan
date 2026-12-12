import { formatRupiah } from '../lib/format';
import { afterNextPaint, prefersReducedMotion } from '../lib/motion';

const token = (name) => getComputedStyle(document.documentElement).getPropertyValue(`--color-${name}`).trim();
const RANGE_CAPTIONS = { '7d': '7 hari terakhir', '30d': '30 hari terakhir', '12m': '12 bulan terakhir' };
const compactNumber = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });

const sum = (values) => values.reduce((total, value) => total + value, 0);

const crosshair = {
    id: 'crosshair',
    beforeDatasetsDraw(chart) {
        const active = chart.tooltip?.getActiveElements() ?? [];
        if (!active.length) return;

        const { ctx, chartArea } = chart;
        ctx.save();
        ctx.strokeStyle = '#d4d4d8';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(active[0].element.x, chartArea.top);
        ctx.lineTo(active[0].element.x, chartArea.bottom);
        ctx.stroke();
        ctx.restore();
    },
};

function tooltipElement(frame) {
    let element = frame.querySelector('[data-chart-tooltip]');
    if (element) return element;

    element = document.createElement('div');
    element.dataset.chartTooltip = '';
    element.className = 'pointer-events-none absolute left-0 top-0 z-10 min-w-48 rounded-xl bg-canvas px-3 py-2.5 text-xs text-ink shadow-overlay transition-opacity duration-100';
    element.innerHTML = `
        <p data-title class="font-medium"></p>
        <div class="mt-2 grid grid-cols-[auto_1fr_auto] items-center gap-x-2 gap-y-1.5">
            <span class="size-2 rounded-full bg-series-1"></span><span class="text-ink-muted">Online</span><span data-online class="text-right font-medium tabular-nums"></span>
            <span class="size-2 rounded-full bg-series-2"></span><span class="text-ink-muted">Offline</span><span data-store class="text-right font-medium tabular-nums"></span>
            <span></span><span class="text-ink-muted">Total</span><span data-total class="text-right font-medium tabular-nums"></span>
        </div>`;
    frame.appendChild(element);

    return element;
}

function showTooltip(frame, series, { chart, tooltip }) {
    const element = tooltipElement(frame);
    if (tooltip.opacity === 0 || !tooltip.dataPoints?.length) {
        element.style.opacity = '0';
        return;
    }

    const index = tooltip.dataPoints[0].dataIndex;
    const online = series.online[index];
    const store = series.store[index];
    element.querySelector('[data-title]').textContent = series.titles[index];
    element.querySelector('[data-online]').textContent = formatRupiah(online);
    element.querySelector('[data-store]').textContent = formatRupiah(store);
    element.querySelector('[data-total]').textContent = formatRupiah(online + store);

    const gap = 12;
    const width = element.offsetWidth;
    const fitsRight = tooltip.caretX + gap + width <= frame.clientWidth;
    const left = Math.max(0, fitsRight ? tooltip.caretX + gap : tooltip.caretX - gap - width);
    element.style.transform = `translate(${left}px, ${chart.chartArea.top}px)`;
    element.style.opacity = '1';
}

function areaGradient(color) {
    let cached = null;
    let cachedArea = '';

    return ({ chart }) => {
        const { ctx, chartArea } = chart;
        if (!chartArea) return 'transparent';

        const area = `${chartArea.top}:${chartArea.bottom}`;
        if (area !== cachedArea) {
            cached = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
            cached.addColorStop(0, `${color}2e`);
            cached.addColorStop(1, `${color}00`);
            cachedArea = area;
        }

        return cached;
    };
}

function lineDataset(label, color, values, filled = true) {
    return {
        label,
        data: values,
        borderColor: color,
        backgroundColor: filled ? areaGradient(color) : 'transparent',
        pointBackgroundColor: color,
        fill: filled ? 'origin' : false,
        borderWidth: 2,
        cubicInterpolationMode: 'monotone',
        pointRadius: 0,
        pointHoverRadius: 6,
        pointHoverBorderWidth: 3,
        pointHoverBorderColor: '#ffffff',
    };
}

export default (seriesByRange, initialRange = '30d') => {
    let chart = null;
    const rawSeries = (range) => seriesByRange[range];

    return {
        range: initialRange,

        get series() {
            return seriesByRange[this.range];
        },

        get totals() {
            return { online: sum(this.series.online), store: sum(this.series.store) };
        },

        get caption() {
            return `Penjualan ${RANGE_CAPTIONS[this.range]}: online ${formatRupiah(this.totals.online)}, offline ${formatRupiah(this.totals.store)}`;
        },

        rupiah: formatRupiah,

        async init() {
            const { Chart, LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip, Filler } = await import('chart.js');
            Chart.register(LineController, LineElement, PointElement, LinearScale, CategoryScale, Tooltip, Filler);
            await document.fonts.ready;

            Chart.defaults.font.family = '"DM Sans", ui-sans-serif, system-ui, sans-serif';
            Chart.defaults.font.size = 12;
            Chart.defaults.color = '#52525b';

            chart = new Chart(this.$refs.canvas, {
                type: 'line',
                data: {
                    labels: rawSeries(this.range).labels,
                    datasets: [
                        lineDataset('Online', token('series-1'), rawSeries(this.range).online),
                        lineDataset('Offline', token('series-2'), rawSeries(this.range).store, false),
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    animation: prefersReducedMotion() ? false : { duration: 500, easing: 'easeOutQuart' },
                    normalized: true,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { color: '#e4e4e7' },
                            ticks: { maxRotation: 0, autoSkipPadding: 16, maxTicksLimit: 8 },
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#f4f4f5' },
                            ticks: { maxTicksLimit: 5, padding: 8, callback: (value) => `Rp ${compactNumber.format(value)}` },
                        },
                    },
                    plugins: {
                        tooltip: { enabled: false, external: (context) => showTooltip(this.$refs.frame, rawSeries(this.range), context) },
                    },
                },
                plugins: [crosshair],
            });

            this.$watch('range', (range) => this.redraw(range));
        },

        redraw(range) {
            if (!chart) return;

            afterNextPaint(() => {
                const series = rawSeries(range);
                chart.data.labels = series.labels;
                chart.data.datasets[0].data = series.online;
                chart.data.datasets[1].data = series.store;
                chart.update();
            });
        },

        destroy() {
            chart?.destroy();
        },
    };
};
