@extends('layouts.app')
@section('title', __('admin.dashboard'))
@section('content')
<section class="bg-zinc-50">
    <div class="mx-auto min-h-[calc(100vh-64px)] max-w-[1440px]">
        <div class="grid lg:grid-cols-[230px_minmax(0,1fr)]">
            <aside class="border-b border-zinc-200 bg-white p-4 lg:min-h-[calc(100vh-64px)] lg:border-b-0 lg:border-r">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 rounded-xl bg-gray-900 px-3 py-3 text-white">
                    <span class="material-symbols-outlined text-lime-300">dashboard</span><strong>{{ __('admin.dashboard') }}</strong>
                </a>
                <nav class="mt-3 grid grid-cols-2 gap-1 lg:grid-cols-1">
                    <a class="admin-nav" href="{{ route('admin.users') }}"><span class="material-symbols-outlined">group</span><span>{{ __('admin.users_roles') }}</span></a>
                    <a class="admin-nav" href="{{ route('admin.inspections') }}"><span class="material-symbols-outlined">document_scanner</span><span>{{ __('admin.inspections') }}</span></a>
                    <a class="admin-nav" href="{{ route('admin.orders') }}"><span class="material-symbols-outlined">receipt_long</span><span>{{ __('admin.orders_sales') }}</span></a>
                    <a class="admin-nav" href="{{ route('admin.products') }}"><span class="material-symbols-outlined">devices</span><span>{{ __('admin.listings') }}</span></a>
                    <a class="admin-nav" href="{{ route('admin.categories.index') }}"><span class="material-symbols-outlined">category</span><span>{{ __('admin.categories') }}</span></a>
                    <a class="admin-nav" href="{{ route('admin.hubs.index') }}"><span class="material-symbols-outlined">location_on</span><span>{{ __('admin.drop_off_hubs') }}</span></a>
                    <a class="admin-nav" href="{{ route('admin.rewards') }}"><span class="material-symbols-outlined">redeem</span><span>{{ __('admin.rewards') }}</span></a>
                    <a class="admin-nav" href="{{ route('admin.reports') }}"><span class="material-symbols-outlined">flag</span><span>{{ __('admin.community_reports') }}</span></a>
                </nav>
            </aside>
            <main class="p-4 sm:p-6 lg:p-8" data-admin-module="dashboard">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div><span class="section-kicker">{{ __('admin.control') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.dashboard') }}</h1></div>
                    <a href="{{ route('home') }}" class="admin-back"><span class="material-symbols-outlined">open_in_new</span>{{ __('admin.view_site') }}</a>
                </div>
                <div class="mt-4" data-admin-message role="status" aria-live="polite"></div>
                <div class="mt-7 grid gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4" data-dashboard-stats aria-busy="true">
                    @for($i = 0; $i < 8; $i++)
                        <article class="admin-stat animate-pulse"><span class="h-4 w-24 rounded bg-zinc-200"></span><span class="h-8 w-16 rounded bg-zinc-200"></span></article>
                    @endfor
                </div>
                <div class="mt-5 grid gap-4 md:grid-cols-3" data-dashboard-financial aria-busy="true">
                    @for($i = 0; $i < 3; $i++)
                        <article class="admin-money animate-pulse"><span class="h-4 w-28 rounded bg-zinc-200"></span><span class="h-6 w-36 rounded bg-zinc-200"></span></article>
                    @endfor
                </div>
                <div class="mt-6 grid gap-5 xl:grid-cols-2">
                    <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white">
                        <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4">
                            <h2 class="font-bold">{{ __('admin.recent_inspections') }}</h2>
                            <a class="text-sm font-bold text-lime-700" href="{{ route('admin.inspections') }}">{{ __('admin.view_all') }}</a>
                        </div>
                        <div class="divide-y divide-zinc-100" data-dashboard-inspections aria-busy="true"></div>
                    </section>
                    <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white">
                        <div class="border-b border-zinc-100 px-5 py-4"><h2 class="font-bold">{{ __('admin.recent_activity') }}</h2></div>
                        <div class="divide-y divide-zinc-100" data-dashboard-activity aria-busy="true"></div>
                    </section>
                </div>
            </main>
        </div>
    </div>
</section>
@include('admin.partials.api-config')
@endsection
