export const chartTokens = Object.freeze({
    primary: '#6CB41F',
    primaryDark: '#1B3326',
    teal: '#0F766E',
    sage: '#829B76',
    olive: '#587C3D',
    slateBlue: '#647C91',
    grid: '#E8EDE6',
    muted: '#68776D',
    series: Object.freeze({
        users: '#6CB41F',
        listings: '#1B3326',
        orders: '#0F766E',
        inspections: '#829B76',
    }),
    categories: Object.freeze(['#6CB41F', '#0F766E', '#829B76', '#587C3D', '#647C91', '#A3B987', '#436159']),
});

export function formatCurrency(value, locale = 'en-US') {
    const amount = Number(value);
    const safeAmount = Number.isFinite(amount) ? amount : 0;
    const formatted = new Intl.NumberFormat(locale || 'en-US', {
        style: 'currency',
        currency: 'JOD',
        currencyDisplay: 'code',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(safeAmount);

    return formatted.replace(/\s+/g, ' ').trim();
}

export function formatAxisCurrency(value, locale = 'en-US') {
    const amount = Number(value);
    const safeAmount = Number.isFinite(amount) ? amount : 0;
    const compact = Math.abs(safeAmount) >= 1000
        ? new Intl.NumberFormat(locale || 'en-US', { notation: 'compact', maximumFractionDigits: 1 }).format(safeAmount)
        : new Intl.NumberFormat(locale || 'en-US', { maximumFractionDigits: Number.isInteger(safeAmount) ? 0 : 1 }).format(safeAmount);

    return `${compact} JOD`;
}

export function formatMonth(label, locale = 'en-US') {
    const parsed = Date.parse(`${String(label ?? '').trim()} 1, 2000`);
    if (!Number.isFinite(parsed)) return String(label ?? '');
    return new Intl.DateTimeFormat(locale || 'en-US', { month: 'short' }).format(new Date(parsed));
}

export function createChartTooltip(className = '') {
    const tooltip = document.createElement('div');
    tooltip.className = `admin-chart-tooltip ${className}`.trim();
    tooltip.setAttribute('role', 'status');
    tooltip.setAttribute('aria-live', 'polite');
    tooltip.hidden = true;
    return tooltip;
}

export function createEmptyState(message, icon = 'query_stats') {
    const state = document.createElement('div');
    state.className = 'admin-chart-empty-state';
    state.setAttribute('role', 'status');
    state.setAttribute('aria-live', 'polite');
    state.innerHTML = `<span class="material-symbols-outlined" aria-hidden="true">${icon}</span><p></p>`;
    state.querySelector('p').textContent = message;
    return state;
}

export function createErrorState(message, retryLabel, onRetry) {
    const state = createEmptyState(message, 'error_outline');
    state.classList.add('is-error');
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.className = 'admin-chart-retry';
    retry.textContent = retryLabel;
    retry.addEventListener('click', onRetry);
    state.append(retry);
    return state;
}

export function createLegendButton(label, series, color) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'admin-chart-legend-button';
    button.dataset.chartSeries = series;
    button.setAttribute('aria-pressed', 'true');
    button.innerHTML = `<i style="--legend-color:${color}" aria-hidden="true"></i><span></span>`;
    button.querySelector('span').textContent = label;
    return button;
}
