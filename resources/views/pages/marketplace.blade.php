@extends('layouts.app')
@section('title', __('ui.marketplace'))
@section('content')
<section class="mx-auto max-w-7xl px-4 py-10 lg:px-6 lg:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <span class="section-kicker">{{ __('ui.second_life_tech') }}</span>
            <h1 class="mt-2 text-4xl font-bold tracking-tight">{{ __('ui.marketplace') }}</h1>
        </div>
        @auth
            @if(auth()->user()->role === 'user')
                <a href="{{ route('user.products.create') }}" class="rounded-xl bg-gray-900 px-5 py-3 font-semibold text-white">{{ __('ui.list_device') }}</a>
            @endif
        @else
            <a href="{{ route('login') }}" class="rounded-xl bg-gray-900 px-5 py-3 font-semibold text-white">{{ __('ui.login_to_list') }}</a>
        @endauth
    </div>

    <form id="marketplace-filter" class="marketplace-filter mt-7 grid gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5" method="GET" action="{{ route('marketplace') }}">
        <input name="search" value="{{ request('search') }}" placeholder="{{ __('ui.search_devices') }}" aria-label="{{ __('ui.search_devices') }}" class="min-w-0 rounded-xl border-zinc-300">
        <select name="category" aria-label="{{ __('ui.category') }}" class="min-w-0 rounded-xl border-zinc-300">
            <option value="">{{ __('ui.all_types') }}</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(request('category') == $category->id)>{{ $category->localized_name }}</option>
            @endforeach
        </select>
        <select name="condition" aria-label="{{ __('ui.condition') }}" class="min-w-0 rounded-xl border-zinc-300">
            <option value="">{{ __('ui.all_conditions') }}</option>
            @foreach(['new', 'excellent', 'good', 'fair', 'poor'] as $condition)
                <option value="{{ $condition }}" @selected(request('condition') == $condition)>{{ __('ui.condition_'.$condition) }}</option>
            @endforeach
        </select>
        <div class="grid min-w-0 grid-cols-2 gap-2">
            <input type="number" name="min_price" min="0" value="{{ request('min_price') }}" placeholder="{{ __('ui.min') }}" aria-label="{{ __('ui.min') }}" class="min-w-0 rounded-xl border-zinc-300">
            <input type="number" name="max_price" min="0" value="{{ request('max_price') }}" placeholder="{{ __('ui.max') }}" aria-label="{{ __('ui.max') }}" class="min-w-0 rounded-xl border-zinc-300">
        </div>
        <button class="filter-button rounded-xl border border-zinc-300 font-semibold">{{ __('ui.apply_filters') }}</button>
    </form>

    @if($loadError ?? false)
        <div class="marketplace-load-error mt-7 rounded-2xl border border-red-200 bg-red-50 p-6 sm:p-8" role="alert">
            <span class="material-symbols-outlined text-3xl text-red-700" aria-hidden="true">cloud_off</span>
            <h2 class="mt-3 text-xl font-bold text-red-950">{{ __('ui.marketplace_load_error_title') }}</h2>
            <p class="mt-2 text-sm text-red-900">{{ __('ui.marketplace_load_error_text') }}</p>
            <a href="{{ request()->fullUrl() }}" class="mt-5 inline-flex rounded-xl bg-gray-900 px-4 py-2.5 font-semibold text-white">{{ __('ui.retry') }}</a>
        </div>
    @elseif($products->isNotEmpty())
        <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($products as $product)
                <article class="device-card overflow-hidden rounded-2xl border border-zinc-200 bg-white">
                    <div class="marketplace-image-shell" data-marketplace-image data-error-label="{{ __('ui.image_unavailable') }}">
                        @if($product->primaryImage)
                            <a class="marketplace-image-link" href="{{ route('marketplace.product', $product) }}" aria-label="{{ $product->localized_name }}">
                                <span class="marketplace-image-skeleton" aria-hidden="true"></span>
                                <img src="{{ $product->primaryImage->url }}" data-original-src="{{ $product->primaryImage->url }}" alt="{{ $product->localized_name }}" class="marketplace-product-photo" loading="lazy" decoding="async">
                                <span class="marketplace-image-error" hidden>
                                    <span class="material-symbols-outlined" aria-hidden="true">broken_image</span>
                                    <span>{{ __('ui.image_unavailable') }}</span>
                                </span>
                            </a>
                            <button type="button" class="marketplace-image-retry" data-image-retry hidden>{{ __('ui.retry_image') }}</button>
                        @else
                            <a class="marketplace-image-link marketplace-image-empty" href="{{ route('marketplace.product', $product) }}" aria-label="{{ $product->localized_name }}">
                                <span class="material-symbols-outlined" aria-hidden="true">devices</span>
                            </a>
                        @endif
                    </div>
                    <div class="p-5">
                        <span class="text-xs font-bold uppercase text-lime-700">{{ __('ui.condition_'.$product->condition) }}</span>
                        <p class="mt-2 text-xs text-zinc-500">{{ $product->category?->localized_name }}</p>
                        <h2 class="mt-1 font-bold"><a href="{{ route('marketplace.product', $product) }}">{{ $product->localized_name }}</a></h2>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <strong>{{ number_format($product->price, 2) }} {{ __('ui.jod') }}</strong>
                            @if($product->seller)
                                <a class="text-sm text-zinc-500 underline" href="{{ route('community.member', $product->seller) }}">{{ $product->seller->name }}</a>
                            @else
                                <span class="text-sm text-zinc-500">{{ __('ui.seller') }}</span>
                            @endif
                            @if($product->seller?->is_demo)
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">{{ __('ui.development_demo') }}</span>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-6">{{ $products->links() }}</div>
    @else
        <div class="mt-7 rounded-2xl border border-dashed border-zinc-300 p-10 text-center text-zinc-600">
            {{ request()->hasAny(['search', 'category', 'condition', 'min_price', 'max_price']) ? __('ui.no_matching_devices') : __('ui.marketplace_empty') }}
        </div>
    @endif
</section>
@push('scripts')
<script>
document.querySelectorAll('#marketplace-filter input, #marketplace-filter select').forEach(function (control) {
    control.addEventListener('change', function () {
        this.closest('form').classList.add('is-filtering');
    });
});
</script>
@endpush
@endsection
