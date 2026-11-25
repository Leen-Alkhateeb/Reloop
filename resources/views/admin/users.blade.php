@extends('layouts.app')
@section('title', __('admin.users_roles'))
@section('content')
<section class="admin-page mx-auto max-w-7xl px-4 py-8 sm:py-12" data-admin-module="users">
    <a href="{{ route('admin.dashboard') }}" class="admin-back mb-5"><span class="material-symbols-outlined">arrow_back</span>{{ __('admin.dashboard') }}</a>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><span class="section-kicker">{{ __('admin.control') }}</span><h1 class="mt-2 text-3xl font-bold sm:text-4xl">{{ __('admin.users_roles') }}</h1></div>
        <button type="button" class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-950" data-wallet-adjustment-open>{{ __('admin.record_wallet_adjustment') }}</button>
    </div>
    <p class="mt-2 text-sm text-zinc-600">{{ __('admin.user_admin_fields_notice') }}</p>
    <div class="mt-6 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-[minmax(0,1fr)_12rem_12rem_auto]">
        <input type="search" name="q" placeholder="{{ __('admin.search') }}" aria-label="{{ __('admin.search') }}" data-admin-search>
        <select name="role" aria-label="{{ __('admin.role') }}" data-admin-filter="role"><option value="all">{{ __('admin.all') }}</option><option value="user">{{ __('admin.role_user') }}</option><option value="technician">{{ __('admin.role_technician') }}</option><option value="admin">{{ __('admin.role_admin') }}</option></select>
        <select name="active" aria-label="{{ __('admin.account_status') }}" data-admin-filter="active"><option value="all">{{ __('admin.all_statuses') }}</option><option value="1">{{ __('admin.active') }}</option><option value="0">{{ __('admin.inactive') }}</option></select>
        <button type="button" class="rounded-xl border border-zinc-300 px-4 py-2 font-semibold" data-admin-search-button>{{ __('admin.filter') }}</button>
    </div>
    <div class="mt-3" data-admin-message role="status" aria-live="polite"></div>
    <div class="mt-5 grid gap-4 sm:grid-cols-2" data-admin-results aria-busy="true"></div>
    <nav class="mt-5 flex items-center justify-between gap-3" data-admin-pagination aria-label="{{ __('admin.pagination') }}"></nav>
    <dialog class="w-[calc(100%-2rem)] max-w-xl rounded-2xl border border-zinc-200 p-0 shadow-2xl backdrop:bg-black/50" data-wallet-adjustment-dialog>
        <form class="space-y-4 p-5 sm:p-7" data-wallet-adjustment-form>
            <div class="flex items-center justify-between gap-3"><h2 class="text-2xl font-bold">{{ __('admin.record_wallet_adjustment') }}</h2><button type="button" class="rounded-lg border px-3 py-1.5" data-wallet-adjustment-cancel>{{ __('admin.cancel') }}</button></div>
            <p class="text-sm text-zinc-600">{{ __('admin.wallet_adjustment_notice') }}</p>
            <label class="block text-sm font-semibold">{{ __('admin.user_id') }}<input type="number" name="user_id" min="1" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.points_delta') }}<input type="number" name="points" min="-100000" max="100000" step="1" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
            <label class="block text-sm font-semibold">{{ __('admin.reason') }}<textarea name="reason" maxlength="500" required rows="3" class="mt-1 w-full rounded-xl border-zinc-300"></textarea></label>
            <div data-wallet-adjustment-errors class="text-sm text-red-700" role="alert"></div>
            <button type="submit" class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('admin.save_adjustment') }}</button>
        </form>
    </dialog>
</section>
@include('admin.partials.api-config')
@endsection
