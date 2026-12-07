@extends('layouts.app')
@section('title',__('ui.orders_title'))
@section('content')
<section class="max-w-7xl mx-auto px-4 py-12"><span class="section-kicker">{{ __('ui.purchases_sales') }}</span><h1 class="mt-2 text-4xl font-bold">{{ __('ui.orders_title') }}</h1>
@if(session('status'))<p class="mt-4 rounded-xl border border-lime-200 bg-lime-50 px-4 py-3 text-sm font-semibold text-lime-900" role="status">{{ session('status') }}</p>@endif
@if($orders->count())
    <div class="mt-7 space-y-4" data-lazy-list="user-orders" aria-busy="false">
        @foreach($orders as $order)
            <article class="flex flex-wrap items-center gap-4 rounded-2xl border border-zinc-200 bg-white p-5">
                <a href="{{ route('user.orders.show',$order) }}" class="flex min-w-0 flex-1 flex-wrap items-center justify-between gap-4">
                    <div>
                        <span class="font-mono text-xs text-zinc-500">{{ $order->order_number }}</span>
                        <h2 class="mt-1 font-bold">{{ $order->product->localized_name }}</h2>
                    </div>
                    <div class="text-right">
                        <strong>{{ number_format($order->total,2) }} {{ __('ui.jod') }}</strong>
                        <p class="mt-1 text-sm uppercase text-lime-700">{{ $order->status === 'pending' && $order->approved_at ? __('ui.status_approved') : __('ui.status_'.$order->status) }}</p>
                    </div>
                </a>
                @if($order->user_id===auth()->id()&&$order->status==='pending'&&!$order->approved_at)
                    <form method="POST" action="{{ route('user.orders.destroy',$order) }}" data-order-delete-form>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-50">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>{{ __('ui.delete_order') }}
                        </button>
                    </form>
                @endif
            </article>
        @endforeach
    </div>
    <div data-lazy-pagination="user-orders">{{ $orders->links() }}</div>
@else
    <div class="mt-7 rounded-2xl border border-dashed p-10 text-center text-zinc-500">{{ __('ui.no_orders') }}</div>
@endif
</section>
@include('components.order-delete-confirmation')
@endsection
