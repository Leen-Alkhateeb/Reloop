@extends('layouts.app')
@section('title', __('ui.eco_wallet'))
@section('content')
@php($isMember = auth()->check() && auth()->user()->role === 'user')
@php($current = (int) ($profile?->points_balance ?? 0))
@php($progress = $rewardProgress)
<section class="eco-page mx-auto max-w-7xl px-4 py-8 lg:px-6 lg:py-12">
    <header class="eco-page-heading"><div><span class="eco-eyebrow"><span class="material-symbols-outlined" aria-hidden="true">eco</span>{{ __('ui.eco_wallet') }}</span><h1>{{ __('ui.available_rewards') }}</h1><p>{{ __('ui.eco_wallet_intro') }}</p></div><span class="eco-heading-mark material-symbols-outlined" aria-hidden="true">redeem</span></header>

    @if(session('status'))<p class="eco-status" role="status">{{ session('status') }}</p>@endif
    @if($errors->has('redeem'))<p class="eco-error" role="alert">{{ $errors->first('redeem') }}</p>@endif

    @if($isMember)
        <section class="eco-balance-panel">
            <div class="eco-balance-copy"><span>{{ __('ui.available_points') }}</span><strong>{{ number_format($current) }} <small>{{ __('ui.points_short') }}</small></strong>@if($profile?->membership_tier)<span class="eco-membership-badge">{{ __('ui.membership_member', ['tier' => __('ui.membership_'.$profile->membership_tier)]) }}</span>@endif @if($progress['available'])<p>{{ $progress['complete'] ? __('ui.reward_available_to_redeem') : __('ui.points_until_milestone', ['count' => $progress['remaining']]) }}</p>@endif<a href="{{ route('user.wallet') }}">{{ __('ui.eco_wallet_title') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></div>
            @if($progress['available'])
                <div class="eco-progress-ring" role="progressbar" aria-label="{{ __('ui.reward_cycle_progress') }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percent'] }}" style="--eco-progress:{{ $progress['percent'] }}%"><div><strong>{{ number_format($progress['current']) }}</strong><span>/ {{ number_format($progress['target']) }} {{ __('ui.points_short') }}</span></div></div>
                <div class="eco-progress-copy"><span class="material-symbols-outlined" aria-hidden="true">trending_up</span><p>{{ $progress['complete'] ? __('ui.reward_available_to_redeem') : __('ui.reward_cycle_progress') }}</p></div>
            @endif
        </section>
    @elseif(!auth()->check())
        <section class="eco-guest-card"><span class="material-symbols-outlined" aria-hidden="true">account_balance_wallet</span><p>{{ __('ui.login_to_wallet') }}</p><a href="{{ route('login') }}">{{ __('ui.login') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></section>
    @endif

    <div class="eco-section-heading"><div><span class="eco-eyebrow">{{ __('ui.eco_wallet') }}</span><h2>{{ __('ui.available_rewards') }}</h2></div><span>{{ $rewards->total() }}</span></div>
    @if($rewards->count())
        <div class="eco-reward-grid" data-lazy-list="rewards" aria-busy="false">
            @foreach($rewards as $reward)
                <article class="eco-reward-card"><span class="eco-reward-art"><span class="material-symbols-outlined" aria-hidden="true">redeem</span><i></i></span><div class="eco-reward-info"><span class="eco-reward-label">{{ __('ui.eco_reward_label') }}</span>@if($reward->discount_percent)<span class="eco-discount-badge">{{ __('ui.discount_badge', ['percent' => $reward->discount_percent]) }}</span>@endif<h3>{{ $reward->localized_name }}</h3><p>{{ $reward->localized_description }}</p><div class="eco-reward-footer"><strong>{{ number_format($reward->points_cost) }} <small>{{ __('ui.points_short') }}</small></strong>
                    @if($isMember)<form method="POST" action="{{ route('user.rewards.redeem',$reward) }}" data-redeem-form>@csrf<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button type="submit" data-redeem-submit {{ $current < $reward->points_cost ? 'disabled' : '' }}>{{ __('ui.redeem') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></button></form>@endif
                </div></div></article>
            @endforeach
        </div>
        <div class="eco-pagination" data-lazy-pagination="rewards">{{ $rewards->links() }}</div>
    @else
        <div class="eco-empty"><span class="material-symbols-outlined" aria-hidden="true">redeem</span><p>{{ __('ui.no_rewards_available') }}</p></div>
    @endif

    @if($isMember)
        <section class="eco-history-section"><div class="eco-section-heading"><div><span class="eco-eyebrow">{{ __('ui.eco_wallet_title') }}</span><h2>{{ __('ui.transaction_history') }}</h2></div><span class="material-symbols-outlined" aria-hidden="true">history</span></div>
            <div class="eco-history-list" data-lazy-list="transactions" aria-busy="false">
                @forelse($transactions as $transaction)
                    <article class="eco-history-row"><span class="eco-history-icon {{ $transaction->points < 0 ? 'is-debit' : 'is-credit' }}"><span class="material-symbols-outlined" aria-hidden="true">{{ $transaction->points < 0 ? 'south_west' : 'north_east' }}</span></span><span class="eco-history-main"><strong>{{ __('ui.transaction_'.$transaction->type) }}</strong><small>{{ $transaction->created_at->format('M j, Y') }}</small>@if($transaction->reward_code)<small class="block">{{ __('ui.repair_reward_voucher', ['code' => $transaction->reward_code]) }}</small>@endif</span><strong class="eco-history-points {{ $transaction->points < 0 ? 'is-debit' : 'is-credit' }}">{{ $transaction->points > 0 ? '+' : '' }}{{ number_format($transaction->points) }} <small>{{ __('ui.points_short') }}</small></strong><span class="eco-history-balance">{{ __('ui.balance') }} <strong>{{ number_format($transaction->balance_after) }}</strong></span></article>
                @empty
                    <p class="eco-history-empty">{{ __('ui.no_transactions') }}</p>
                @endforelse
            </div>
            @if($transactions->hasPages())<div class="eco-pagination" data-lazy-pagination="transactions">{{ $transactions->links() }}</div>@endif
        </section>
    @endif
</section>
@endsection
@push('scripts')
<script>document.querySelectorAll('[data-redeem-form]').forEach(form=>form.addEventListener('submit',()=>{const button=form.querySelector('[data-redeem-submit]');if(button){button.disabled=true;button.setAttribute('aria-busy','true');}}));</script>
@endpush
