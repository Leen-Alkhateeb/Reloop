@extends('layouts.app')
@section('title', __('admin.listings'))
@section('content')
<section class="admin-page mx-auto max-w-7xl px-4 py-8 sm:py-12" data-admin-module="listings">
    <a href="{{ route('admin.dashboard') }}" class="admin-back mb-5"><span class="material-symbols-outlined">arrow_back</span>{{ __('admin.dashboard') }}</a>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><span class="section-kicker">{{ __('admin.control') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.listing_devices') }}</h1></div>
        <button type="button" class="rounded-xl bg-gray-900 px-4 py-2 font-semibold text-white" data-admin-create>{{ __('admin.create_listing') }}</button>
    </div>
    <div class="mt-6 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]">
        <input type="search" name="q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-admin-search>
        <select name="status" aria-label="{{ __('admin.status') }}" data-admin-filter="status">
            <option value="all">{{ __('admin.all_statuses') }}</option><option value="draft">{{ __('admin.status_draft') }}</option><option value="available">{{ __('admin.status_available') }}</option><option value="sold_out">{{ __('admin.status_sold_out') }}</option>
        </select>
        <select name="category_id" aria-label="{{ __('admin.category') }}" data-admin-filter="category_id"><option value="">{{ __('admin.all_categories') }}</option></select>
        <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-admin-search-button>{{ __('admin.filter') }}</button>
    </div>
    <div class="mt-3" data-admin-message role="status" aria-live="polite"></div>
    <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3" data-admin-results aria-busy="true"></div>
    <nav class="mt-5 flex items-center justify-between gap-3" data-admin-pagination aria-label="{{ __('admin.pagination') }}"></nav>
    <dialog class="w-[calc(100%-2rem)] max-w-3xl rounded-2xl border border-zinc-200 p-0 shadow-2xl backdrop:bg-black/50" data-admin-dialog>
        <form class="space-y-4 p-5 sm:p-7" data-admin-editor>
            <div class="flex items-center justify-between gap-3"><h2 class="text-2xl font-bold" data-admin-dialog-title></h2><button type="button" class="rounded-lg border px-3 py-1.5" data-admin-cancel>{{ __('admin.cancel') }}</button></div>
            <div class="grid gap-4 sm:grid-cols-2" data-admin-form-fields></div>
            <div data-admin-form-errors class="text-sm text-red-700" role="alert"></div>
            <button type="submit" class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white" data-admin-submit>{{ __('admin.save') }}</button>
        </form>
    </dialog>
</section>
@include('admin.partials.api-config')
@endsection
