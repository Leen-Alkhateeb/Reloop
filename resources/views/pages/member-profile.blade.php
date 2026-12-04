@extends('layouts.app')
@section('title', $user->display_name.' · Community')
@section('content')
<section class="max-w-5xl mx-auto px-4 py-12">
    <article class="rounded-3xl border border-zinc-200 bg-white p-6 sm:p-9">
        <div class="flex flex-wrap items-center gap-5">
            <x-user-avatar :user="$user" size="h-24 w-24" text-size="text-3xl" />
            <div class="min-w-0 flex-1"><span class="section-kicker">RELOOP · {{ __('ui.member') }}</span><h1 class="mt-1 text-3xl font-bold">{{ $user->display_name }}</h1><p class="mt-2 text-sm text-zinc-600">{{ __('ui.level_'.$user->profile?->level) }} {{ __('ui.member') }}</p></div>
            @if(auth()->check() && auth()->user()->role==='user' && $user->id!==auth()->id())
                @if($friendship?->status==='accepted')<a href="{{ route('user.community.contact',$user) }}" class="member-profile-message"><span class="material-symbols-outlined" aria-hidden="true">chat</span>{{ __('ui.message_about_services') }}</a>
                @elseif($friendship?->status==='pending')<span class="member-profile-message">{{ $friendship->requester_id===auth()->id()?__('ui.friend_request_sent'):__('ui.friend_request_pending') }}</span><a href="{{ route('user.community.contact',$user) }}" class="member-profile-message"><span class="material-symbols-outlined" aria-hidden="true">chat</span>{{ __('ui.message_about_services') }}</a>
                @else<form method="POST" action="{{ route('user.friends.store') }}">@csrf<input type="hidden" name="recipient_id" value="{{ $user->id }}"><button class="member-profile-message" type="submit">{{ __('ui.add_friend') }}</button></form>@endif
            @elseif(!auth()->check())<a href="{{ route('login') }}" class="member-profile-message">{{ __('ui.connect_login') }}</a>@endif
        </div>
        @if($user->profile?->bio)<p class="mt-6 max-w-3xl whitespace-pre-wrap leading-7 text-zinc-700">{{ $user->profile->bio }}</p>@endif
    </article>
    <section class="member-review-section" aria-labelledby="member-review-heading">
        <div class="member-review-heading"><div><span class="section-kicker">{{ __('ui.service_reviews') }}</span><h2 id="member-review-heading">{{ __('ui.member_service_reviews', ['name' => $user->display_name]) }}</h2></div><span>{{ $memberReviews->total() }}</span></div>
        <div data-lazy-list="member-reviews" aria-busy="false">
        @forelse($memberReviews as $review)
            <article class="member-review-card" id="review-{{ $review->id }}">
                <div class="member-review-meta"><span class="community-service-pill">{{ __('ui.service_'.$review->service) }}</span><span class="community-review-stars" role="img" aria-label="{{ __('ui.rating_out_of', ['rating' => $review->rating]) }}">@for($star=1;$star<=5;$star++)<span class="{{ $star <= $review->rating ? 'is-filled' : '' }}" aria-hidden="true">★</span>@endfor</span><time>{{ $review->created_at->diffForHumans() }}</time></div>
                <p>{{ $review->localized_body }}</p>
                <div class="member-review-actions"><a href="{{ route('community') }}#post-{{ $review->id }}">{{ __('ui.open_review') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>@if(auth()->check() && auth()->user()->role==='user' && $user->id!==auth()->id() && in_array($friendship?->status,['pending','accepted'],true))<a href="{{ route('user.community.contact',$user) }}">{{ __('ui.start_chat') }}<span class="material-symbols-outlined" aria-hidden="true">chat</span></a>@endif</div>
            </article>
        @empty
            <div class="member-review-empty">{{ __('ui.no_service_reviews') }}</div>
        @endforelse
        </div>
        @if($memberReviews->hasPages())<div class="member-review-pagination" data-lazy-pagination="member-reviews">{{ $memberReviews->links() }}</div>@endif
    </section>
    <div class="mt-9 flex items-end justify-between"><div><span class="section-kicker">{{ __('ui.public_listings') }}</span><h2 class="mt-1 text-2xl font-bold">{{ __('ui.member_devices',['name'=>$user->name]) }}</h2></div></div>
    @if($listings->count())
        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-lazy-list="member-listings" aria-busy="false">@foreach($listings as $product)<a href="{{ route('marketplace.product',$product) }}" class="overflow-hidden rounded-2xl border border-zinc-200 bg-white">@if($product->images->first())<img src="{{ $product->images->first()->url }}" alt="{{ $product->localized_name }}" loading="lazy" decoding="async" class="h-52 w-full object-cover">@endif<div class="p-4"><h3 class="font-bold">{{ $product->localized_name }}</h3><p class="mt-2 text-sm text-zinc-600">{{ __('ui.condition_'.$product->condition) }} · {{ number_format($product->price,2) }} {{ __('ui.jod') }}</p></div></a>@endforeach</div><div data-lazy-pagination="member-listings">{{ $listings->links() }}</div>
    @else<div class="mt-5 rounded-2xl border border-dashed p-8 text-center text-zinc-500">{{ __('ui.no_active_listings') }}</div>@endif
</section>
@endsection
