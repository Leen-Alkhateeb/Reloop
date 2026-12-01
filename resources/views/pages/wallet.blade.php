@extends('layouts.app')
@section('title', __('ui.eco_wallet'))
@section('content')
<section class="mx-auto max-w-7xl px-4 py-12">
    <span class="section-kicker">{{ __('ui.eco_wallet') }}</span>
    <h1 class="mt-2 text-4xl font-bold">{{ __('ui.eco_wallet_title') }}</h1>
    @if(session('status'))<p class="mt-4 rounded-xl border border-lime-200 bg-lime-50 px-4 py-3 text-sm font-semibold text-lime-900" role="status">{{ session('status') }}</p>@endif
    @if($errors->has('redeem'))<p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">{{ $errors->first('redeem') }}</p>@endif
    <div class="mt-7 rounded-2xl bg-gray-900 p-7 text-white"><span class="text-lime-300">{{ __('ui.balance') }}</span><strong class="block text-5xl">{{ number_format($profile->points_balance) }} {{ __('ui.points_short') }}</strong></div>
    <h2 class="mt-10 text-2xl font-bold">{{ __('ui.available_rewards') }}</h2>
    @if($rewards->count())<div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">@foreach($rewards as $reward)<article class="rounded-2xl border border-zinc-200 bg-white p-5"><h3 class="font-bold">{{ $reward->localized_name }}</h3><p class="mt-2 text-sm text-zinc-600">{{ $reward->localized_description }}</p><form method="POST" action="{{ route('user.rewards.redeem',$reward) }}" class="mt-4" data-redeem-form>@csrf<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><button type="submit" class="w-full rounded-xl border px-3 py-2 text-sm font-semibold" data-redeem-submit>{{ $reward->points_cost }} {{ __('ui.points_short') }} · {{ __('ui.redeem') }}</button></form></article>@endforeach</div>@else<div class="mt-5 rounded-2xl border border-dashed p-8 text-center text-zinc-500">{{ __('ui.no_rewards') }}</div>@endif
    <h2 class="mt-10 text-2xl font-bold">{{ __('ui.transaction_history') }}</h2><div class="mt-4 overflow-x-auto rounded-2xl border bg-white">@if($transactions->count())<table class="w-full text-sm"><thead class="text-left text-zinc-500"><tr><th class="p-4">{{ __('ui.type') }}</th><th class="p-4">{{ __('ui.points') }}</th><th class="p-4">{{ __('ui.balance') }}</th><th class="p-4">{{ __('ui.date') }}</th></tr></thead><tbody>@foreach($transactions as $t)<tr class="border-t"><td class="p-4">{{ __('ui.transaction_'.$t->type) }}</td><td class="p-4">{{ $t->points }}</td><td class="p-4">{{ $t->balance_after }}</td><td class="p-4">{{ $t->created_at->diffForHumans() }}</td></tr>@endforeach</tbody></table>{{ $transactions->links() }}@else<p class="p-6 text-zinc-500">{{ __('ui.no_transactions') }}</p>@endif</div>
</section>
@endsection
@push('scripts')<script>document.querySelectorAll('[data-redeem-form]').forEach(form=>form.addEventListener('submit',()=>{const button=form.querySelector('[data-redeem-submit]');if(button){button.disabled=true;button.setAttribute('aria-busy','true');button.textContent='Processing…';}}));</script>@endpush
