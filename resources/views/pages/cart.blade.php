@extends('layouts.app')
@section('title', __('ui.shopping_cart'))
@section('content')
@php($appliedDiscountPercent = max($availableRewardDiscountPercent, $availableDiscounts > 0 ? 10 : 0))
<section class="mx-auto max-w-6xl px-4 py-8 sm:py-10">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <span class="section-kicker">{{ __('ui.shopping_cart') }}</span>
            <h1 class="mt-1 text-3xl font-bold sm:text-4xl">{{ __('ui.cart_checkout_title') }}</h1>
        </div>
        <a href="{{ route('marketplace') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-zinc-600 hover:text-gray-900">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_back</span>{{ __('ui.continue_shopping') }}
        </a>
    </header>

    @if(session('status'))
        <p class="mt-4 rounded-xl border border-lime-200 bg-lime-50 px-4 py-3 text-sm font-semibold text-lime-900" role="status">{{ session('status') }}</p>
    @endif
    @error('cart')
        <p class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800" role="alert">{{ $message }}</p>
    @enderror

    @if($products->isEmpty())
        <div class="mt-5 rounded-2xl border border-dashed border-zinc-300 bg-white px-5 py-9 text-center">
            <span class="material-symbols-outlined text-4xl text-zinc-400" aria-hidden="true">shopping_cart</span>
            <h2 class="mt-2 text-lg font-bold">{{ __('ui.cart_empty_title') }}</h2>
            <p class="mt-1 text-sm text-zinc-500">{{ __('ui.cart_empty_message') }}</p>
            <a href="{{ route('marketplace') }}" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">storefront</span>{{ __('ui.continue_shopping') }}
            </a>
        </div>
    @else
        @php($cartCanCheckout=$products->every(fn($product) => $product->status==='available' && $product->stock>0 && $product->seller_id!==auth()->id()))
        @php($cartSubtotal=$products->sum(fn($product) => (float)$product->price))
        <div class="mt-5 grid items-start gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(18rem,.75fr)]">
            <div class="space-y-3 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7rem)] lg:overflow-y-auto">
                @foreach($products as $product)
                    @php($itemAvailable=$product->status==='available' && $product->stock>0 && $product->seller_id!==auth()->id())
                    <article class="flex min-w-0 items-center gap-3 rounded-2xl border border-zinc-200 bg-white p-3 sm:gap-4 sm:p-4">
                        @if($product->images->first())
                            <img src="{{ $product->images->first()->url }}" alt="" class="h-20 w-20 shrink-0 rounded-xl bg-zinc-100 object-cover sm:h-24 sm:w-24">
                        @else
                            <span class="grid h-20 w-20 shrink-0 place-items-center rounded-xl bg-zinc-100 text-zinc-400 sm:h-24 sm:w-24"><span class="material-symbols-outlined text-3xl" aria-hidden="true">devices</span></span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate font-bold">{{ $product->localized_name }}</h2>
                            <p class="mt-0.5 truncate text-xs text-zinc-500">{{ __('ui.listed_by') }} {{ $product->seller?->display_name ?? 'RELOOP' }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs font-semibold text-zinc-600">
                                <span>{{ __('ui.listing_price') }}</span>
                                <strong class="text-sm text-gray-900">{{ number_format($product->price,2) }} {{ __('ui.jod') }}</strong>
                            </div>
                            @unless($itemAvailable)<p class="mt-1 text-xs font-semibold text-red-700">{{ __('ui.cart_item_unavailable') }}</p>@endunless
                        </div>
                        <form method="POST" action="{{ route('user.cart.destroy',$product) }}" class="shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="{{ __('ui.cart_remove') }}" class="grid h-9 w-9 place-items-center rounded-full text-zinc-500 transition hover:bg-red-50 hover:text-red-700">
                                <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>

            <form id="cart-checkout-form" method="POST" action="{{ route('user.checkout') }}" class="rounded-2xl border border-zinc-200 bg-white p-4 sm:p-5">
                @csrf
                <h2 class="text-lg font-bold">{{ __('ui.cart_order_summary') }}</h2>
                <div class="mt-3 flex items-center justify-between gap-3 border-b border-zinc-100 pb-3 text-sm">
                    <span class="text-zinc-600">{{ __('ui.cart_subtotal') }}</span>
                    <strong><span data-cart-total data-value="{{ number_format($cartSubtotal,2,'.','') }}">{{ number_format($cartSubtotal,2,'.','') }}</span> {{ __('ui.jod') }}</strong>
                </div>
                @error('agreed_prices')<p class="mt-2 text-xs text-red-700" role="alert">{{ $message }}</p>@enderror
                @if($appliedDiscountPercent > 0)
                    <p class="mt-3 rounded-xl bg-lime-50 px-3 py-2 text-xs leading-5 text-lime-900">{{ __('ui.device_discount_applied', ['percent' => $appliedDiscountPercent]) }}</p>
                @endif
                <label class="mt-4 block text-sm font-semibold">{{ __('ui.phone') }}
                    <input type="tel" name="phone" value="{{ old('phone',auth()->user()->profile?->phone) }}" required minlength="7" maxlength="30" autocomplete="tel" class="mt-1 w-full rounded-xl border-zinc-300 text-sm">
                </label>
                @error('phone')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                <label class="mt-4 block text-sm font-semibold">{{ __('ui.governorate') }}
                    <select name="governorate" required class="mt-1 w-full rounded-xl border-zinc-300 text-sm">
                        <option value="">{{ __('ui.select_governorate') }}</option>
                        @foreach(['amman', 'zarqa', 'irbid', 'balqa'] as $governorate)
                            <option value="{{ $governorate }}" @selected(old('governorate') === $governorate)>{{ __('ui.governorate_'.$governorate) }}</option>
                        @endforeach
                    </select>
                </label>
                @error('governorate')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                <label class="mt-4 block text-sm font-semibold">{{ __('ui.shipping_address') }}
                    <input form="cart-checkout-form" name="shipping_address" value="{{ old('shipping_address',auth()->user()->profile?->address) }}" required maxlength="255" class="mt-1 w-full rounded-xl border-zinc-300 text-sm">
                </label>
                @error('shipping_address')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                <p class="mt-3 rounded-xl bg-zinc-50 px-3 py-2.5 text-xs leading-5 text-zinc-600">{{ __('ui.cart_order_notice') }}</p>
                <button type="submit" @disabled(!$cartCanCheckout) class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white transition hover:bg-gray-800 disabled:cursor-not-allowed disabled:opacity-50">
                    <span class="material-symbols-outlined" aria-hidden="true">shopping_cart_checkout</span>{{ __('ui.cart_confirm_order') }}
                </button>
            </form>
        </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
    const cartTotalOutput = document.querySelector('[data-cart-total]');
    if (cartTotalOutput) {
        const total = Number(cartTotalOutput.dataset.value);
        cartTotalOutput.textContent = new Intl.NumberFormat(document.documentElement.lang || 'en', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(total);
    }
</script>
@endpush
