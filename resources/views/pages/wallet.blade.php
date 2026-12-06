@extends('layouts.app')
@section('title', __('ui.eco_wallet_title'))
@section('content')
@php($current = (int) ($profile?->points_balance ?? 0))
@php($cycle = $current % 100)
@php($toNext = 100 - $cycle)
@php($availableDeviceDiscounts = $profile?->availableDeviceDiscountCount() ?? 0)
<section class="eco-page mx-auto max-w-7xl px-4 py-8 lg:px-6 lg:py-12">
    <header class="eco-page-heading"><div><span class="eco-eyebrow"><span class="material-symbols-outlined" aria-hidden="true">eco</span>{{ __('ui.eco_wallet') }}</span><h1>{{ __('ui.eco_wallet_title') }}</h1><p>{{ __('ui.wallet_activity') }}</p></div><span class="eco-heading-mark material-symbols-outlined" aria-hidden="true">account_balance_wallet</span></header>
    @if(session('status'))<p class="eco-status" role="status">{{ session('status') }}</p>@endif
    @if($errors->has('redeem'))<p class="eco-error" role="alert">{{ $errors->first('redeem') }}</p>@endif

    <section class="eco-balance-panel eco-wallet-balance">
        <div class="eco-balance-copy"><span>{{ __('ui.balance') }}</span><strong>{{ number_format($current) }} <small>{{ __('ui.points_short') }}</small></strong><p>{{ __('ui.points_until_milestone', ['count' => $toNext]) }}</p><a href="{{ route('rewards') }}">{{ __('ui.available_rewards') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></div>
        <div class="eco-progress-ring" role="progressbar" aria-label="{{ __('ui.reward_cycle_progress') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $cycle }}" style="--eco-progress:{{ $cycle }}%"><div><strong>{{ $cycle }}</strong><span>/ 100</span></div></div>
        <div class="eco-progress-copy"><span class="material-symbols-outlined" aria-hidden="true">trending_up</span><p>{{ __('ui.reward_cycle_progress') }}</p></div>
        <span class="eco-balance-watermark material-symbols-outlined" aria-hidden="true">eco</span>
    </section>

    @if($availableDeviceDiscounts > 0)<p class="mt-5 rounded-2xl border border-lime-300 bg-lime-50 p-4 text-sm font-semibold text-lime-950" role="status">{{ __('ui.device_discount_available', ['count' => $availableDeviceDiscounts]) }}</p>@endif

    <div class="eco-section-heading"><div><span class="eco-eyebrow">{{ __('ui.eco_wallet') }}</span><h2>{{ __('ui.available_rewards') }}</h2></div><a href="{{ route('rewards') }}">{{ __('ui.available_rewards') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></div>
    @if($rewards->count())
        <div class="eco-reward-grid" data-lazy-list="wallet-rewards" aria-busy="false">
            @foreach($rewards as $reward)
                <article class="eco-reward-card"><span class="eco-reward-art"><span class="material-symbols-outlined" aria-hidden="true">redeem</span><i></i></span><div class="eco-reward-info"><span class="eco-reward-label">{{ __('ui.eco_reward_label') }}</span><h3>{{ $reward->localized_name }}</h3><p>{{ $reward->localized_description }}</p><div class="eco-reward-footer"><strong>{{ number_format($reward->points_cost) }} <small>{{ __('ui.points_short') }}</small></strong><form method="POST" action="{{ route('user.rewards.redeem',$reward) }}" data-redeem-form>@csrf<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button type="submit" data-redeem-submit {{ $current < $reward->points_cost ? 'disabled' : '' }}>{{ __('ui.redeem') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></button></form></div></div></article>
            @endforeach
        </div>
        @if($rewards->hasPages())<div class="eco-pagination" data-lazy-pagination="wallet-rewards">{{ $rewards->links() }}</div>@endif
    @else
        <div class="eco-empty"><span class="material-symbols-outlined" aria-hidden="true">redeem</span><p>{{ __('ui.no_rewards') }}</p></div>
    @endif

    <section class="eco-history-section"><div class="eco-section-heading"><div><span class="eco-eyebrow">{{ __('ui.eco_wallet_title') }}</span><h2>{{ __('ui.transaction_history') }}</h2></div><span class="material-symbols-outlined" aria-hidden="true">history</span></div><div class="eco-history-list" data-lazy-list="wallet-transactions" aria-busy="false">
        @forelse($transactions as $transaction)
            <article class="eco-history-row"><span class="eco-history-icon {{ $transaction->points < 0 ? 'is-debit' : 'is-credit' }}"><span class="material-symbols-outlined" aria-hidden="true">{{ $transaction->points < 0 ? 'south_west' : 'north_east' }}</span></span><span class="eco-history-main"><strong>{{ __('ui.transaction_'.$transaction->type) }}</strong><small>{{ $transaction->created_at->format('M j, Y') }}</small></span><strong class="eco-history-points {{ $transaction->points < 0 ? 'is-debit' : 'is-credit' }}">{{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points) }} <small>{{ __('ui.points_short') }}</small></strong><span class="eco-history-balance">{{ __('ui.balance') }} <strong>{{ number_format($transaction->balance_after) }}</strong></span></article>
        @empty
            <p class="eco-history-empty">{{ __('ui.no_transactions') }}</p>
        @endforelse
    </div>@if($transactions->hasPages())<div class="eco-pagination" data-lazy-pagination="wallet-transactions">{{ $transactions->links() }}</div>@endif</section>
</section>
@endsection
@push('scripts')<script>document.querySelectorAll('[data-redeem-form]').forEach(form=>form.addEventListener('submit',()=>{const button=form.querySelector('[data-redeem-submit]');if(button){button.disabled=true;button.setAttribute('aria-busy','true');}}));</script>@endpush
