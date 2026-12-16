import { test } from 'node:test';
import assert from 'node:assert/strict';
import { chartValues, formatChartAmount } from '../../resources/js/chart-values.js';

test('formats chart amounts in compact Indonesian rupiah', () => {
    for (const [value, expected] of [[0, 'Rp0'], [500, 'Rp500'], [25000, 'Rp25rb'], [1500000, 'Rp1,5jt'], [2500000000, 'Rp2,5M']]) {
        assert.equal(formatChartAmount(value), expected);
    }
});

test('keeps admin charts unchanged and adds amounts to public doughnut legends', () => {
    const chart = {
        canvas: { hasAttribute: () => false },
        config: { type: 'doughnut' },
        options: { plugins: { legend: { labels: { generateLabels: () => [{ text: 'Wakaf', index: 0, hidden: true }] } } } },
        data: { datasets: [{ data: [1500000] }] },
    };
    chartValues.beforeInit(chart);
    assert.equal(chart.options.plugins.legend.labels.generateLabels(chart)[0].text, 'Wakaf');
    chart.canvas.hasAttribute = () => true;
    chartValues.beforeInit(chart);
    assert.deepEqual(chart.options.plugins.legend.labels.generateLabels(chart), [{ text: 'Wakaf: Rp1,5jt', index: 0, hidden: true }]);
});

test('draws visible nonzero bar amounts without hover and rotates crowded labels', () => {
    const drawn = [];
    const rotations = [];
    const ctx = {
        save() {}, restore() {}, translate() {}, strokeText() {},
        rotate(angle) { rotations.push(angle); },
        fillText(text) { drawn.push(text); },
        measureText: () => ({ width: 50 }),
    };
    const chart = {
        canvas: { hasAttribute: () => true }, config: { type: 'bar' }, ctx,
        options: { scales: { y: {} } },
        chartArea: { left: 0, right: 120, top: 0 },
        data: { labels: ['Jan', 'Feb', 'Mar'], datasets: [{ data: [1500000, 0, null] }, { data: [900] }] },
        getSortedVisibleDatasetMetas: () => [{ index: 0, data: Array.from({ length: 3 }, () => ({ tooltipPosition: () => ({ x: 30, y: 60 }) })) }],
    };
    chartValues.beforeInit(chart);
    assert.equal(chart.options.scales.y.grace, '45%');
    chartValues.afterDatasetsDraw(chart);
    assert.deepEqual(drawn, ['Rp1,5jt']);
    assert.deepEqual(rotations, [-Math.PI / 2]);
    chart.canvas.hasAttribute = () => false;
    chartValues.afterDatasetsDraw(chart);
    assert.equal(drawn.length, 1);
});
