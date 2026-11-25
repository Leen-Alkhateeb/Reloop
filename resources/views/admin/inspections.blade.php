@extends('layouts.app')
@section('title', __('admin.inspections'))
@section('content')
<section class="admin-page mx-auto max-w-7xl px-4 py-8 sm:py-12" data-admin-module="inspections">
    <a href="{{ route('admin.dashboard') }}" class="admin-back mb-5"><span class="material-symbols-outlined">arrow_back</span>{{ __('admin.dashboard') }}</a>
    <span class="section-kicker">{{ __('admin.review') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.inspections') }}</h1>
    <div class="mt-6 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_14rem_auto]">
        <input type="search" name="q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-admin-search>
        <select name="status" aria-label="{{ __('admin.status') }}" data-admin-filter="status">
            <option value="all">{{ __('admin.all_statuses') }}</option><option value="pending_admin">{{ __('admin.status_pending_admin') }}</option><option value="completed">{{ __('admin.status_completed') }}</option><option value="rejected">{{ __('admin.status_rejected') }}</option>
        </select>
        <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-admin-search-button>{{ __('admin.filter') }}</button>
    </div>
    <div class="mt-3" data-admin-message role="status" aria-live="polite"></div>
    <div class="mt-5 space-y-4" data-admin-results aria-busy="true"></div>
    <nav class="mt-5 flex items-center justify-between gap-3" data-admin-pagination aria-label="{{ __('admin.pagination') }}"></nav>
</section>
@include('admin.partials.api-config')
@endsection
