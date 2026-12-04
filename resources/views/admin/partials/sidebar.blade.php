@php($adminNavItems = [
    ['admin.dashboard', 'admin.dashboard', 'space_dashboard'],
    ['admin.users', 'admin.users_roles', 'group'],
    ['admin.inspections', 'admin.inspections', 'document_scanner'],
    ['admin.orders', 'admin.orders_sales', 'receipt_long'],
    ['admin.products', 'admin.listings', 'devices'],
    ['admin.categories.index', 'admin.categories', 'category'],
    ['admin.hubs.index', 'admin.drop_off_hubs', 'location_on'],
    ['admin.rewards', 'admin.rewards', 'redeem'],
    ['admin.reports', 'admin.community_reports', 'flag'],
    ['admin.community.violations', 'admin.community_safety', 'shield'],
])
<aside class="admin-left-nav" aria-label="{{ __('admin.control') }}">
    <a class="admin-left-brand" href="{{ route('admin.dashboard') }}"><span class="material-symbols-outlined" aria-hidden="true">admin_panel_settings</span><span>{{ __('admin.control') }}</span></a>
    <span class="admin-left-label">{{ __('admin.dashboard') }}</span>
    <nav>
        @foreach($adminNavItems as [$routeName, $label, $icon])
            @php($active = request()->routeIs($routeName) || ($routeName === 'admin.categories.index' && request()->routeIs('admin.categories.*')) || ($routeName === 'admin.hubs.index' && request()->routeIs('admin.hubs.*')))
            <a href="{{ route($routeName) }}" title="{{ __($label) }}" @if($active) aria-current="page" @endif class="admin-left-link {{ $active ? 'is-active' : '' }}"><span class="material-symbols-outlined" aria-hidden="true">{{ $icon }}</span><span>{{ __($label) }}</span></a>
        @endforeach
    </nav>
    <button type="button" class="admin-left-collapse" data-admin-global-collapse aria-label="Collapse sidebar" aria-expanded="true"><span class="material-symbols-outlined" aria-hidden="true">left_panel_close</span><span data-admin-collapse-label>Collapse</span></button>
</aside>
