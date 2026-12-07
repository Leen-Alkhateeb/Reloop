@extends('layouts.app')
@section('title', __('admin.dashboard'))
@section('content')
<div class="admin-shell" data-admin-shell>
    <aside class="admin-sidebar" data-admin-sidebar aria-label="{{ __('admin.control') }}">
        <div class="admin-sidebar-brand"><span class="material-symbols-outlined">admin_panel_settings</span><span data-sidebar-label>{{ __('admin.control') }}</span></div>
        <p class="admin-nav-heading" data-sidebar-label>{{ __('admin.dashboard') }}</p>
        <nav class="admin-nav-list">
            <a href="{{ route('admin.dashboard') }}" class="admin-nav is-active" title="{{ __('admin.dashboard') }}"><span class="material-symbols-outlined">space_dashboard</span><span data-sidebar-label>{{ __('admin.dashboard') }}</span></a>
        </nav>
        <p class="admin-nav-heading" data-sidebar-label>{{ __('admin.control') }}</p>
        <nav class="admin-nav-list">
            <a class="admin-nav" href="{{ route('admin.users') }}" title="{{ __('admin.users_roles') }}"><span class="material-symbols-outlined">group</span><span data-sidebar-label>{{ __('admin.users_roles') }}</span></a>
            <a class="admin-nav" href="{{ route('admin.inspections') }}" title="{{ __('admin.inspections') }}"><span class="material-symbols-outlined">document_scanner</span><span data-sidebar-label>{{ __('admin.inspections') }}</span></a>
            <a class="admin-nav" href="{{ route('admin.orders') }}" title="{{ __('admin.orders_sales') }}"><span class="material-symbols-outlined">receipt_long</span><span data-sidebar-label>{{ __('admin.orders_sales') }}</span></a>
            <a class="admin-nav" href="{{ route('admin.products') }}" title="{{ __('admin.listings') }}"><span class="material-symbols-outlined">devices</span><span data-sidebar-label>{{ __('admin.listings') }}</span></a>
            <a class="admin-nav" href="{{ route('admin.categories.index') }}" title="{{ __('admin.categories') }}"><span class="material-symbols-outlined">category</span><span data-sidebar-label>{{ __('admin.categories') }}</span></a>
            <a class="admin-nav" href="{{ route('admin.hubs.index') }}" title="{{ __('admin.drop_off_hubs') }}"><span class="material-symbols-outlined">location_on</span><span data-sidebar-label>{{ __('admin.drop_off_hubs') }}</span></a>
            <a class="admin-nav" href="{{ route('admin.rewards') }}" title="{{ __('admin.rewards') }}"><span class="material-symbols-outlined">redeem</span><span data-sidebar-label>{{ __('admin.rewards') }}</span></a>
            <a class="admin-nav" href="{{ route('admin.reports') }}" title="{{ __('admin.community_reports') }}"><span class="material-symbols-outlined">flag</span><span data-sidebar-label>{{ __('admin.community_reports') }}</span></a>
        </nav>
        <button type="button" class="admin-collapse" data-admin-collapse aria-label="Collapse sidebar" aria-expanded="true"><span class="material-symbols-outlined">left_panel_close</span><span data-sidebar-label data-admin-collapse-label>Collapse</span></button>
    </aside>
    <main class="admin-main" data-admin-module="dashboard">
        <div class="admin-topbar"><button type="button" class="admin-mobile-toggle" data-admin-mobile-toggle aria-label="Open navigation"><span class="material-symbols-outlined">menu</span></button><label class="admin-search"><input type="search" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-admin-global-search></label><div class="admin-topbar-actions"><a href="{{ route('home') }}" class="admin-back"><span class="material-symbols-outlined">open_in_new</span>{{ __('admin.view_site') }}</a><a href="{{ route('admin.reports') }}" class="admin-icon-button" aria-label="{{ __('admin.community_reports') }}"><span class="material-symbols-outlined">notifications</span></a></div></div>
        <div class="admin-content">
            <div class="admin-page-hero flex flex-wrap items-end justify-between gap-4"><div><span class="admin-dashboard-kicker">{{ __('admin.control') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.dashboard') }}</h1><p class="mt-2 text-sm text-zinc-500">{{ __('admin.dashboard_intro') }}</p></div><a href="{{ route('admin.inspections') }}" class="admin-primary-action"><span class="material-symbols-outlined">fact_check</span>{{ __('admin.inspections') }}</a><span class="admin-hero-orbit" aria-hidden="true"><i></i><i></i><b class="material-symbols-outlined">monitoring</b></span></div>
            <div class="mt-4" data-admin-message role="status" aria-live="polite"></div>
            <div class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-dashboard-stats aria-busy="true">@for($i = 0; $i < 4; $i++)<article class="admin-stat animate-pulse"><span class="h-4 w-24 rounded bg-zinc-200"></span><span class="h-8 w-16 rounded bg-zinc-200"></span></article>@endfor</div>
            <div class="mt-5 grid gap-5 xl:grid-cols-[1.45fr_1fr]">
                <x-admin.chart-card :title="__('admin.sales_performance')" :description="__('admin.monthly_sales_description')" class-name="admin-sales-card">
                    <div class="admin-chart admin-chart-sales" aria-label="{{ __('admin.monthly_sales_description') }}" data-dashboard-sales-plot aria-busy="true">
                        <svg data-dashboard-chart viewBox="0 0 720 190" role="img" aria-label="{{ __('admin.sales_performance') }}" aria-describedby="dashboard-sales-summary" preserveAspectRatio="none"><title>{{ __('admin.sales_performance') }}</title></svg>
                    </div>
                    <div class="admin-chart-months" data-dashboard-chart-labels></div><p id="dashboard-sales-summary" class="sr-only" data-dashboard-sales-summary></p>
                    <div class="admin-chart-foot"><span>{{ __('admin.gross_sales') }}</span><strong data-dashboard-sales-total>—</strong></div>
                </x-admin.chart-card>
                <section class="admin-panel"><div class="admin-panel-heading"><div><h2>{{ __('admin.financial_summary') }}</h2><p>{{ __('admin.financial_summary_description') }}</p></div></div><div class="admin-financial-grid" data-dashboard-financial aria-busy="true">@for($i = 0; $i < 3; $i++)<article class="admin-money animate-pulse"><span class="h-4 w-28 rounded bg-zinc-200"></span><span class="h-6 w-36 rounded bg-zinc-200"></span></article>@endfor</div></section>
            </div>
            <div class="admin-dashboard-activity-grid mt-5 grid gap-5 xl:grid-cols-[1.45fr_1fr]">
                <x-admin.chart-card :title="__('admin.platform_activity')" :description="__('admin.platform_activity_description')" class-name="admin-activity-card">
                    <x-slot:actions><label class="admin-period-select-label"><span class="sr-only">{{ __('admin.chart_period') }}</span><select class="admin-period-select" data-dashboard-activity-period aria-label="{{ __('admin.chart_period') }}"><option value="3">{{ __('admin.chart_last_three_months') }}</option><option value="6" selected>{{ __('admin.chart_last_six_months') }}</option><option value="12" disabled>{{ __('admin.chart_last_twelve_unavailable') }}</option></select></label></x-slot:actions>
                    <div class="admin-chart-legend" data-dashboard-activity-legend role="group" aria-label="{{ __('admin.platform_activity') }}"></div>
                    <div class="admin-activity-chart-wrap" data-dashboard-activity-wrap aria-busy="true"><svg class="admin-activity-chart" data-dashboard-activity-chart viewBox="0 0 720 224" role="img" aria-label="{{ __('admin.platform_activity') }}" aria-describedby="dashboard-activity-summary" preserveAspectRatio="none"><title>{{ __('admin.platform_activity') }}</title></svg><p id="dashboard-activity-summary" class="sr-only" data-dashboard-activity-summary></p><div class="admin-activity-tooltip-slot" data-dashboard-activity-tooltip></div></div>
                </x-admin.chart-card>
                <x-admin.chart-card :title="__('admin.inventory_by_category')" :description="__('admin.listings_by_device_type')" class-name="admin-category-card">
                    <div class="admin-breakdown-list" data-dashboard-categories aria-busy="true"><div class="admin-chart-skeleton"></div><div class="admin-chart-skeleton"></div><div class="admin-chart-skeleton"></div></div>
                </x-admin.chart-card>
            </div>
            <div class="mt-5 grid gap-5 xl:grid-cols-3">
                <section class="admin-panel"><div class="admin-panel-heading"><div><h2>{{ __('admin.order_pipeline') }}</h2><p>{{ __('admin.orders_by_status') }}</p></div><span class="material-symbols-outlined admin-panel-mark" aria-hidden="true">receipt_long</span></div><div class="admin-breakdown-list" data-dashboard-order-status aria-busy="true"><div class="admin-chart-skeleton"></div><div class="admin-chart-skeleton"></div></div></section>
                <section class="admin-panel"><div class="admin-panel-heading"><div><h2>{{ __('admin.inspection_pipeline') }}</h2><p>{{ __('admin.inspections_by_status') }}</p></div><span class="material-symbols-outlined admin-panel-mark" aria-hidden="true">fact_check</span></div><div class="admin-breakdown-list" data-dashboard-inspection-status aria-busy="true"><div class="admin-chart-skeleton"></div><div class="admin-chart-skeleton"></div></div></section>
                <section class="admin-panel"><div class="admin-panel-heading"><div><h2>{{ __('admin.orders_by_governorate') }}</h2><p>{{ __('admin.orders_by_governorate_description') }}</p></div><span class="material-symbols-outlined admin-panel-mark" aria-hidden="true">location_on</span></div><div class="admin-breakdown-list" data-dashboard-governorates aria-busy="true">@for($i = 0; $i < 4; $i++)<div class="admin-chart-skeleton"></div>@endfor</div></section>
            </div>
            <div class="admin-dashboard-recent-grid mt-5 grid gap-5 xl:grid-cols-2"><section class="admin-panel overflow-hidden p-0"><div class="admin-panel-heading border-b border-zinc-100 px-5 py-4"><div><h2>{{ __('admin.recent_inspections') }}</h2><p>Latest submissions awaiting review</p></div><a class="text-sm font-bold text-lime-700" href="{{ route('admin.inspections') }}">{{ __('admin.view_all') }}</a></div><div class="divide-y divide-zinc-100" data-dashboard-inspections aria-busy="true"></div></section><section class="admin-panel overflow-hidden p-0"><div class="admin-panel-heading border-b border-zinc-100 px-5 py-4"><div><h2>{{ __('admin.recent_activity') }}</h2><p>Recent changes by your team</p></div></div><div class="divide-y divide-zinc-100" data-dashboard-activity aria-busy="true"></div></section></div>
        </div>
    </main>
</div>
@include('admin.partials.api-config')
@push('scripts')
<script>
(() => {
    const target = document.querySelector('[data-dashboard-governorates]');
    const configNode = document.getElementById('admin-api-config');
    if (!target || !configNode) return;

    const retryLabel = @json(__('admin.retry'));
    const errorLabel = @json(__('admin.load_failed'));

    const showError = (error) => {
        console.error('Unable to load governorate order statistics.', error);
        const message = document.createElement('p');
        message.className = 'admin-governorate-error';
        message.setAttribute('role', 'alert');
        message.textContent = errorLabel;
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'admin-chart-retry';
        retry.textContent = retryLabel;
        retry.addEventListener('click', load);
        target.replaceChildren(message, retry);
        target.setAttribute('aria-busy', 'false');
    };

    const load = async () => {
        target.setAttribute('aria-busy', 'true');
        try {
            const config = JSON.parse(configNode.textContent);
            const response = await fetch(config.paths.dashboard, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (!response.ok) throw new Error(`Dashboard API returned ${response.status}.`);
            const payload = await response.json();
            const items = payload?.data?.orders_by_governorate;
            if (!Array.isArray(items)) throw new Error('Dashboard API did not return governorate statistics.');

            const maximum = Math.max(1, ...items.map((item) => Number(item.count) || 0));
            const rows = items.map((item) => {
                const count = Math.max(0, Number(item.count) || 0);
                const row = document.createElement('div');
                row.className = 'admin-governorate-row';
                const heading = document.createElement('div');
                heading.className = 'admin-governorate-heading';
                const label = document.createElement('span');
                label.textContent = item.label;
                const total = document.createElement('strong');
                total.textContent = new Intl.NumberFormat(document.documentElement.lang || 'en').format(count);
                heading.append(label, total);
                const track = document.createElement('div');
                track.className = 'admin-governorate-track';
                track.setAttribute('role', 'progressbar');
                track.setAttribute('aria-label', item.label);
                track.setAttribute('aria-valuemin', '0');
                track.setAttribute('aria-valuemax', String(maximum));
                track.setAttribute('aria-valuenow', String(count));
                const fill = document.createElement('span');
                fill.className = 'admin-governorate-fill';
                fill.style.width = `${(count / maximum) * 100}%`;
                track.append(fill);
                row.append(heading, track);
                return row;
            });
            target.replaceChildren(...rows);
            target.setAttribute('aria-busy', 'false');
        } catch (error) {
            showError(error);
        }
    };

    load();
})();
</script>
@endpush
@endsection
