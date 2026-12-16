export function formatChartAmount(value) {
    const magnitude = Math.abs(value);
    const [divisor, suffix] = magnitude >= 1e9 ? [1e9, 'M']
        : magnitude >= 1e6 ? [1e6, 'jt']
            : magnitude >= 1e3 ? [1e3, 'rb'] : [1, ''];

    return 'Rp' + (value / divisor).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + suffix;
}

export const chartValues = {
    id: 'public-values',
    beforeInit(chart) {
        if (!chart.canvas.hasAttribute('data-show-values')) return;

        if (chart.config.type === 'bar') {
            chart.options.scales.y.grace = '45%';
        } else if (chart.config.type === 'doughnut') {
            const generateLabels = chart.options.plugins.legend.labels.generateLabels;
            chart.options.plugins.legend.labels.generateLabels = (instance) => generateLabels(instance).map((item) => ({
                ...item,
                text: `${item.text}: ${formatChartAmount(Number(instance.data.datasets[0].data[item.index]))}`,
            }));
        }
    },
    afterDatasetsDraw(chart) {
        if (!chart.canvas.hasAttribute('data-show-values') || chart.config.type !== 'bar') return;

        const { ctx, chartArea } = chart;
        const datasets = chart.getSortedVisibleDatasetMetas();
        const slotWidth = (chartArea.right - chartArea.left) / Math.max(1, chart.data.labels.length * datasets.length);
        const vertical = slotWidth < 65;
        ctx.save();
        ctx.font = `600 ${slotWidth < 24 ? 9 : 11}px sans-serif`;
        ctx.fillStyle = '#334155';
        ctx.strokeStyle = '#ffffff';
        ctx.lineWidth = 3;
        ctx.lineJoin = 'round';
        ctx.textAlign = vertical ? 'left' : 'center';
        ctx.textBaseline = vertical ? 'middle' : 'bottom';

        for (const meta of datasets) {
            meta.data.forEach((bar, index) => {
                const value = Number(chart.data.datasets[meta.index].data[index]);
                if (!Number.isFinite(value) || value === 0) return;
                const label = formatChartAmount(value);
                const { x, y } = bar.tooltipPosition();
                ctx.save();
                ctx.translate(x, Math.max(chartArea.top + (vertical ? ctx.measureText(label).width : 12), y - 6));
                if (vertical) ctx.rotate(-Math.PI / 2);
                ctx.strokeText(label, 0, 0);
                ctx.fillText(label, 0, 0);
                ctx.restore();
            });
        }
        ctx.restore();
    },
};
