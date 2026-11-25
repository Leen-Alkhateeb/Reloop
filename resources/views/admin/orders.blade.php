@extends('layouts.app')
@section('title', __('admin.orders_sales'))
@section('content')
<section class="admin-page mx-auto max-w-7xl px-4 py-8 sm:py-12" data-admin-module="orders">
    <a href="{{ route('admin.dashboard') }}" class="admin-back mb-5"><span class="material-symbols-outlined">arrow_back</span>{{ __('admin.dashboard') }}</a>
    <span class="section-kicker">{{ __('admin.finance') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.orders_sales') }}</h1>
    <section class="mt-7">
        <h2 class="text-xl font-bold">{{ __('admin.orders') }}</h2>
        <div class="mt-4 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_14rem_auto]">
            <input type="search" name="q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-admin-search>
            <select name="status" aria-label="{{ __('admin.status') }}" data-admin-filter="status"><option value="all">{{ __('admin.all_statuses') }}</option><option value="pending">{{ __('admin.status_pending') }}</option><option value="paid">{{ __('admin.status_paid') }}</option><option value="completed">{{ __('admin.status_completed') }}</option><option value="cancelled">{{ __('admin.status_cancelled') }}</option></select>
            <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-admin-search-button>{{ __('admin.filter') }}</button>
        </div>
        <div class="mt-3" data-admin-message role="status" aria-live="polite"></div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2" data-admin-results aria-busy="true"></div>
        <nav class="mt-5 flex items-center justify-between gap-3" data-admin-pagination aria-label="{{ __('admin.pagination') }}"></nav>
    </section>
    <section class="mt-10">
        <h2 class="text-xl font-bold">{{ __('admin.immutable_sales') }}</h2>
        <p class="mt-2 text-sm text-zinc-600">{{ __('admin.financial_immutability_notice') }}</p>
        <div class="mt-4 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_auto]">
            <input type="search" name="sales_q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-sales-search>
            <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-sales-search-button>{{ __('admin.filter') }}</button>
        </div>
        <div class="mt-3" data-sales-message role="status" aria-live="polite"></div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2" data-sales-results aria-busy="true"></div>
        <nav class="mt-5 flex items-center justify-between gap-3" data-sales-pagination aria-label="{{ __('admin.pagination') }}"></nav>
    </section>
    <dialog class="w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-zinc-200 p-0 shadow-2xl backdrop:bg-black/50" data-sale-adjustment-dialog>
        <form class="space-y-4 p-5 sm:p-7" data-sale-adjustment-form>
            <div class="flex items-center justify-between gap-3"><h2 class="text-2xl font-bold">{{ __('admin.record_sale_adjustment') }}</h2><button type="button" class="rounded-lg border px-3 py-1.5" data-sale-adjustment-cancel>{{ __('admin.cancel') }}</button></div>
            <p class="text-sm text-zinc-600">{{ __('admin.sale_adjustment_notice') }}</p>
            <label class="block text-sm font-semibold">{{ __('admin.sale_delta') }}<input type="number" name="sale_delta" step="0.01" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.commission_delta') }}<input type="number" name="commission_delta" step="0.01" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.seller_net_delta') }}<input type="number" name="seller_net_delta" step="0.01" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.reason') }}<textarea name="reason" maxlength="500" required rows="3" class="mt-1 w-full rounded-xl border-zinc-300"></textarea></label>
            <div data-sale-adjustment-errors class="text-sm text-red-700" role="alert"></div>
            <button type="submit" class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('admin.save_adjustment') }}</button>
        </form>
    </dialog>
</section>
@include('admin.partials.api-config')
@endsection
