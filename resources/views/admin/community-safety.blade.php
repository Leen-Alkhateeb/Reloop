@extends('layouts.app')
@section('title', __('admin.community_safety'))
@section('content')
<section class="admin-workspace-page admin-page mx-auto max-w-6xl px-4 py-8 sm:py-12">
    <header>
        <span class="section-kicker">{{ __('admin.control') }}</span>
        <h1 class="mt-2 text-3xl font-bold">{{ __('admin.community_safety') }}</h1>
        <p class="mt-2 max-w-3xl text-sm text-zinc-600">{{ __('admin.community_safety_intro') }}</p>
    </header>

    <p class="mt-4 hidden rounded-xl border p-3 text-sm font-semibold" data-safety-message role="status" aria-live="polite">{{ session('status') }}</p>

    <section class="mt-6 rounded-2xl border border-zinc-200 bg-white p-5" aria-labelledby="commission-settings-title">
        <h2 id="commission-settings-title" class="text-xl font-bold">{{ __('admin.commission_settings') }}</h2>
        <form method="POST" action="{{ route('admin.commission.update') }}" class="mt-4 flex flex-wrap items-end gap-3" data-safety-commission-form>
            @csrf @method('PUT')
            <label class="font-semibold">{{ __('admin.commission_rate_percent') }}
                <input name="commission_rate" type="number" min="0" max="50" step="0.01" value="{{ $rate }}" required class="mt-1 block rounded-xl border-zinc-300">
            </label>
            <button class="rounded-xl bg-gray-900 px-5 py-2.5 font-semibold text-white">{{ __('admin.save_commission_rate') }}</button>
        </form>
    </section>

    <section class="mt-10" aria-labelledby="due-commissions-title">
        <h2 id="due-commissions-title" class="text-2xl font-bold">{{ __('admin.due_commissions') }}</h2>
        <div class="mt-4 overflow-x-auto rounded-2xl border border-zinc-200 bg-white">
            <table class="w-full text-start text-sm">
                <thead><tr class="border-b border-zinc-200">
                    <th class="p-3">{{ __('admin.sale_order') }}</th><th class="p-3">{{ __('admin.sale_seller') }}</th><th class="p-3">{{ __('admin.sale_amount') }}</th><th class="p-3">{{ __('admin.sale_commission_rate') }}</th><th class="p-3">{{ __('admin.sale_commission_amount') }}</th>
                </tr></thead>
                <tbody data-lazy-list="admin-commissions" aria-busy="false">
                    @forelse($commissions as $sale)
                        <tr class="border-b border-zinc-100"><td class="p-3">{{ $sale->order?->order_number }}</td><td class="p-3">{{ $sale->seller?->name }}</td><td class="p-3">{{ number_format($sale->sale_amount, 2) }} JOD</td><td class="p-3">{{ $sale->commission_rate }}٪</td><td class="p-3">{{ number_format($sale->commission_amount, 2) }} JOD</td></tr>
                    @empty
                        <tr><td class="p-4 text-zinc-500" colspan="5">{{ __('admin.no_commissions') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3" data-lazy-pagination="admin-commissions">{{ $commissions->links() }}</div>
    </section>

    <section class="mt-10" aria-labelledby="conversation-violations-title">
        <h2 id="conversation-violations-title" class="text-2xl font-bold">{{ __('admin.conversation_violations') }}</h2>
        <div class="mt-4 space-y-3" data-lazy-list="admin-violations" aria-busy="false">
            @forelse($violations as $violation)
                <article class="rounded-2xl border border-zinc-200 bg-white p-4">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div><strong>{{ $violation->sender?->name }}</strong><time class="ms-2 text-sm text-zinc-500">{{ $violation->created_at->format('Y-m-d H:i') }}</time><p class="mt-2 whitespace-pre-wrap">{{ $violation->body }}</p></div>
                        @if($violation->sender?->is_active)
                            <form method="POST" action="{{ route('admin.community.violations.ban',$violation) }}" data-safety-ban-form>@csrf @method('PATCH')<button class="rounded-xl bg-red-700 px-4 py-2 font-semibold text-white">{{ __('admin.ban_user') }}</button></form>
                        @else
                            <span class="font-semibold text-red-700">{{ __('admin.user_banned') }}</span>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-xl border border-dashed p-6 text-zinc-500">{{ __('admin.no_conversation_violations') }}</p>
            @endforelse
        </div>
        <div class="mt-3" data-lazy-pagination="admin-violations">{{ $violations->links() }}</div>
    </section>
</section>
@endsection
