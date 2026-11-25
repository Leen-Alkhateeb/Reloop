@extends('layouts.app')
@section('title', __('admin.community_reports'))
@section('content')
<section class="mx-auto max-w-7xl px-4 py-8 sm:py-10" data-admin-module="reports">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><span class="section-kicker">{{ __('admin.control') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.community_reports') }}</h1><p class="mt-2 text-sm text-zinc-600">{{ __('admin.report_review_notice') }}</p></div>
        <a href="{{ route('admin.dashboard') }}" class="rounded-xl border px-4 py-2 font-semibold">{{ __('admin.dashboard') }}</a>
    </div>
    <div class="mt-6 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_14rem_auto]">
        <input type="search" name="q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-admin-search>
        <select name="status" aria-label="{{ __('admin.status') }}" data-admin-filter="status"><option value="all">{{ __('admin.all_statuses') }}</option><option value="open">{{ __('admin.open') }}</option><option value="resolved">{{ __('admin.resolved') }}</option><option value="dismissed">{{ __('admin.dismissed') }}</option></select>
        <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-admin-search-button>{{ __('admin.filter') }}</button>
    </div>
    <div class="mt-3" data-admin-message role="status" aria-live="polite"></div>
    <div class="mt-5 space-y-4" data-admin-results aria-busy="true"></div>
    <nav class="mt-5 flex items-center justify-between gap-3" data-admin-pagination aria-label="{{ __('admin.pagination') }}"></nav>
</section>
@include('admin.partials.api-config')
@endsection
