import './bootstrap';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import {
    Chart,
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
} from 'chart.js';

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    Tooltip,
);

Chart.defaults.font.family = "'Inter Variable', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.font.size = 12;
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.tooltip.backgroundColor = '#0f172a';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 8;
Chart.defaults.plugins.tooltip.boxPadding = 4;

const numberTr = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 2 });

Alpine.data('chart', (config) => ({
    instance: null,
    init() {
        const { type, labels, datasets, unit = '', stacked = false, legend = false, horizontal = false, integer = false } = config;
        const valueTicks = { callback: (v) => numberTr.format(v), ...(integer ? { precision: 0 } : {}) };
        const isCircular = type === 'doughnut';

        this.instance = new Chart(this.$refs.canvas, {
            type,
            data: { labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: horizontal ? 'y' : 'x',
                cutout: isCircular ? '72%' : undefined,
                interaction: { mode: isCircular ? 'nearest' : 'index', intersect: isCircular },
                plugins: {
                    legend: {
                        display: legend,
                        position: 'bottom',
                        labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 16 },
                    },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => {
                                const v = isCircular ? ctx.parsed : horizontal ? ctx.parsed.x : ctx.parsed.y;
                                const name = isCircular ? ctx.label : ctx.dataset.label;
                                return ` ${name}: ${numberTr.format(v)} ${unit}`.trimEnd();
                            },
                        },
                    },
                },
                scales: isCircular
                    ? {}
                    : {
                          x: {
                              stacked,
                              grid: { display: horizontal, color: '#f1f5f9' },
                              border: { display: false },
                              ticks: horizontal ? valueTicks : {},
                          },
                          y: {
                              stacked,
                              beginAtZero: true,
                              grid: { display: !horizontal, color: '#f1f5f9' },
                              border: { display: false },
                              ticks: horizontal ? {} : valueTicks,
                          },
                      },
            },
        });
    },
    destroy() {
        this.instance?.destroy();
    },
}));

Alpine.plugin(collapse);
Alpine.plugin(focus);

window.Alpine = Alpine;
Alpine.start();
