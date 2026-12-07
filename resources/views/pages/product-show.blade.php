@extends('layouts.app')
@section('title',$product->localized_name)
@section('content')
<section class="max-w-5xl mx-auto px-4 py-8 sm:py-10">
  @php($canInteract=auth()->check() && auth()->user()->role==='user')
  @php($photo=$product->images->first())
  <div class="grid gap-8 lg:grid-cols-2"><div>@if($photo)<img src="{{ $photo->url }}" alt="{{ $product->localized_name }}" decoding="async" class="h-96 w-full rounded-2xl object-cover">@else<div class="grid h-96 place-items-center rounded-2xl bg-zinc-100"><span class="material-symbols-outlined text-7xl text-zinc-400">devices</span></div>@endif</div>
  <div>
    <span class="section-kicker">{{ __('ui.condition_'.$product->condition) }} · {{ $product->category?->localized_name }}</span>
    <h1 class="mt-2 text-4xl font-bold">{{ $product->localized_name }}</h1>
    <p class="mt-3 leading-7 text-zinc-600">{{ $product->localized_description }}</p>
    <strong class="mt-4 block text-3xl">{{ number_format($product->price,2) }} {{ __('ui.jod') }}</strong>
    <p class="mt-1 text-sm text-zinc-500">{{ __('ui.listed_by') }} {{ $product->seller?->display_name ?? 'RELOOP' }}</p>

    <div class="mt-4 rounded-2xl border border-zinc-200 bg-white p-4">
      <h2 class="text-sm font-bold">{{ __('ui.purchase_process') }}</h2>
      <ol class="mt-3 space-y-2 text-sm">
        @foreach([
          ['add_shopping_cart','ui.purchase_step_cart'],
          ['receipt_long','ui.purchase_step_review'],
          ['support_agent','ui.purchase_step_admin'],
        ] as $index => [$icon,$step])
          <li class="flex items-center gap-2.5 text-zinc-600">
            <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-lime-100 text-[#1b3326]"><span class="material-symbols-outlined text-base" aria-hidden="true">{{ $icon }}</span></span>
            <span><span class="me-1 font-bold text-zinc-900">{{ $index + 1 }}.</span>{{ __($step) }}</span>
          </li>
        @endforeach
      </ol>
    </div>
    @if($canInteract)
      @if($product->seller_id!==auth()->id())
        @if($product->status==='available'&&$product->stock>0)
          <form method="POST" action="{{ route('user.cart.store',$product) }}" class="mt-3">
            @csrf
            <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white transition hover:bg-gray-800">
              <span class="material-symbols-outlined" aria-hidden="true">add_shopping_cart</span>{{ __('ui.add_to_cart') }}
            </button>
          </form>
        @else
          <p class="mt-3 rounded-xl bg-zinc-100 p-3 text-sm font-semibold text-zinc-600">{{ __('ui.listing_unavailable') }}</p>
        @endif
      @else
        <p class="mt-3 rounded-xl bg-lime-50 p-4 text-sm font-semibold">{{ __('ui.your_listing') }}</p>
      @endif
    @elseif(!auth()->check())
      <a href="{{ route('login') }}" class="mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gray-900 px-5 py-3 font-semibold text-white">
        <span class="material-symbols-outlined" aria-hidden="true">login</span>{{ __('ui.login_purchase') }}
      </a>
    @endif
  </div></div>
  <section id="listing-comments" class="mt-8 rounded-2xl border border-zinc-200 bg-white p-5"><h2 class="text-xl font-bold">{{ __('ui.listing_discussion') }} <span class="text-sm font-normal text-zinc-500">({{ $product->comments->count() }})</span></h2>
    @foreach($product->comments as $comment)<div class="mt-4 rounded-xl bg-zinc-50 p-3"><div class="flex items-start gap-3"><x-user-avatar :user="$comment->user" size="h-8 w-8" text-size="text-xs" /><div><a class="text-sm font-bold underline" href="{{ route('community.member',$comment->user) }}">{{ $comment->user->name }}</a><time class="ms-2 text-xs text-zinc-500">{{ $comment->created_at->diffForHumans() }}</time><p class="mt-1 text-sm">{{ $comment->body }}</p></div></div>@foreach($comment->replies as $reply)<div class="ms-5 mt-2 flex items-start gap-2 border-s-2 border-lime-300 ps-3 text-sm"><x-user-avatar :user="$reply->user" size="h-7 w-7" text-size="text-xs" /><p><a class="font-bold underline" href="{{ route('community.member',$reply->user) }}">{{ $reply->user->name }}</a>: {{ $reply->body }}</p></div>@endforeach
      @if($canInteract)<form method="POST" action="{{ route('user.products.comments.store',$product) }}" class="mt-3 flex gap-2">@csrf<input type="hidden" name="parent_comment_id" value="{{ $comment->id }}"><input name="body" required maxlength="1000" placeholder="{{ __('ui.reply_placeholder') }}" class="min-w-0 flex-1 rounded-lg border-zinc-300 text-sm"><button class="text-sm font-semibold underline">{{ __('ui.reply') }}</button></form>@endif
    </div>@endforeach
    @if($canInteract)<form method="POST" action="{{ route('user.products.comments.store',$product) }}" class="mt-4 flex gap-2">@csrf<input name="body" required maxlength="1000" placeholder="{{ __('ui.ask_comment') }}" class="min-w-0 flex-1 rounded-xl border-zinc-300"><button class="rounded-xl border px-4 font-semibold">{{ __('ui.send') }}</button></form>
      <details class="mt-4"><summary class="cursor-pointer text-sm underline">{{ __('ui.report_listing') }}</summary><form method="POST" action="{{ route('user.products.reports',$product) }}" class="mt-2 flex gap-2">@csrf<input name="reason" required maxlength="500" placeholder="{{ __('ui.report_reason') }}" class="min-w-0 rounded-lg border px-2 py-1"><button class="text-sm font-semibold">{{ __('ui.send') }}</button></form></details>
    @elseif(!auth()->check())<p class="mt-4 text-sm text-zinc-600"><a href="{{ route('login') }}" class="font-bold underline">{{ __('ui.login') }}</a> · {{ __('ui.login_to_listing') }}</p>@endif
  </section>
</section>
@endsection
