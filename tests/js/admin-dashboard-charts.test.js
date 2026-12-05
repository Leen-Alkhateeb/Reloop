import test from 'node:test';
import assert from 'node:assert/strict';
import { formatAxisCurrency, formatCurrency, formatMonth } from '../../resources/js/features/admin-dashboard-charts.js';

test('formats dashboard currency as JOD with two decimal places', () => {
    const formatted = formatCurrency(289, 'en-US');
    assert.match(formatted, /JOD.*289\.00|289\.00.*JOD/);
});

test('formats chart axis amounts compactly above one thousand', () => {
    assert.match(formatAxisCurrency(300, 'en-US'), /300 JOD/);
    assert.match(formatAxisCurrency(0.5, 'en-US'), /0\.5 JOD/);
    assert.match(formatAxisCurrency(1200, 'en-US'), /1\.2K JOD/);
});

test('formats API month abbreviations using the selected locale', () => {
    assert.equal(formatMonth('Nov', 'en-US'), 'Nov');
    assert.equal(formatMonth('not-a-month', 'en-US'), 'not-a-month');
});
