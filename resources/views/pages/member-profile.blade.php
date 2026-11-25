@extends('layouts.app')
@section('title', $user->name.' · Community')
@section('content')
<section class="max-w-5xl mx-auto px-4 py-12">
    <article class="rounded-3xl border border-zinc-200 bg-white p-6 sm:p-9">
        <div class="flex flex-wrap items-center gap-5">
            <x-user-avatar :user="$user" size="h-24 w-24" text-size="text-3xl" />
            <div class="min-w-0 flex-1"><span class="section-kicker">RELOOP · {{ __('ui.member') }}</span><h1 class="mt-1 text-3xl font-bold">{{ $user->name }} @if($user->is_demo)<span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-900">{{ __('ui.development_demo') }}</span>@endif</h1><p class="mt-2 text-sm text-zinc-600">{{ __('ui.level_'.$user->profile?->level) }} {{ __('ui.member') }}</p></div>
            @if(auth()->check() && auth()->user()->role==='user')
                @if($user->id!==auth()->id())
                    @if($friendship?->status==='accepted')<a href="{{ route('user.conversations') }}" class="rounded-xl border px-4 py-2 font-semibold">{{ __('ui.friends_messages') }}</a>
                    @elseif($friendship?->status==='pending')<span class="rounded-xl border px-4 py-2 text-sm">{{ $friendship->requester_id===auth()->id()?__('ui.request_pending'):__('ui.incoming_requests') }}</span>
                    @else<form method="POST" action="{{ route('user.friends.store') }}">@csrf<input type="hidden" name="recipient_id" value="{{ $user->id }}"><button class="rounded-xl bg-gray-900 px-4 py-2 font-semibold text-white">{{ __('ui.send_friend_request') }}</button></form>@endif
                @endif
            @elseif(!auth()->check())<a href="{{ route('login') }}" class="rounded-xl border px-4 py-2 font-semibold">{{ __('ui.connect_login') }}</a>@endif
        </div>
        @if($user->profile?->bio)<p class="mt-6 max-w-3xl whitespace-pre-wrap leading-7 text-zinc-700">{{ $user->profile->bio }}</p>@endif
    </article>
    <div class="mt-9 flex items-end justify-between"><div><span class="section-kicker">{{ __('ui.public_listings') }}</span><h2 class="mt-1 text-2xl font-bold">{{ __('ui.member_devices',['name'=>$user->name]) }}</h2></div></div>
    @if($listings->count())
        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">@foreach($listings as $product)<a href="{{ route('marketplace.product',$product) }}" class="overflow-hidden rounded-2xl border border-zinc-200 bg-white">@if($product->images->first())<img src="{{ $product->images->first()->url }}" alt="{{ $product->localized_name }}" class="h-52 w-full object-cover">@endif<div class="p-4"><h3 class="font-bold">{{ $product->localized_name }}</h3><p class="mt-2 text-sm text-zinc-600">{{ __('ui.condition_'.$product->condition) }} · {{ number_format($product->price,2) }} {{ __('ui.jod') }}</p></div></a>@endforeach</div>{{ $listings->links() }}
    @else<div class="mt-5 rounded-2xl border border-dashed p-8 text-center text-zinc-500">{{ __('ui.no_active_listings') }}</div>@endif
</section>
@endsection
