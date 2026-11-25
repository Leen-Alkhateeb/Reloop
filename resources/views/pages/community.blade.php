@extends('layouts.app')
@section('title', __('ui.community'))
@section('content')
<section class="max-w-7xl mx-auto px-4 py-12">
    @php($canInteract=auth()->check() && auth()->user()->role==='user')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div><span class="section-kicker">RELOOP · {{ __('ui.community') }}</span><h1 class="mt-2 text-4xl font-bold">{{ __('ui.community') }}</h1></div>
        @if($canInteract)<a href="{{ route('user.conversations') }}" class="rounded-xl border px-4 py-2 font-semibold">{{ __('ui.messages') }}</a>@endif
    </div>
    @guest
        <div class="mt-5 rounded-2xl border border-lime-200 bg-lime-50 p-4 text-sm">{{ __('ui.community_browse',['login'=>__('ui.login'),'register'=>__('ui.get_started')]) }}</div>
    @endguest
    @if(session('status'))<div role="status" class="mt-5 rounded-xl border border-lime-200 bg-lime-50 p-3 text-sm font-semibold text-lime-900">{{ session('status') }}</div>@endif
    @if($errors->any())<div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-800">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

    @if($activities->isNotEmpty())
        <section class="mt-8 rounded-2xl border border-zinc-200 bg-white p-5">
            <h2 class="text-xl font-bold">{{ __('ui.activity') }}</h2>
            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach($activities as $activity)
                    <a href="{{ route('marketplace.product',$activity->product) }}" class="flex items-center gap-3 rounded-xl bg-zinc-50 p-3">
                        @if($activity->product?->images->first())<img src="{{ $activity->product->images->first()->url }}" alt="" class="h-14 w-14 rounded-lg object-cover">@endif
                        <span class="text-sm">{{ __('ui.purchase_activity_item',['name'=>$activity->user->name,'item'=>$activity->product?->localized_name ?? __('ui.device')]) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @if($canInteract)
        <form method="POST" action="{{ route('user.community.posts.store') }}" enctype="multipart/form-data" class="mt-7 rounded-2xl border border-zinc-200 bg-white p-5">
            @csrf
            <div class="flex gap-3"><x-user-avatar :user="auth()->user()" /><textarea name="body" rows="3" required maxlength="2000" placeholder="{{ __('ui.share_post') }}" class="min-w-0 flex-1 rounded-xl border-zinc-300"></textarea></div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3"><label class="text-sm text-zinc-600">{{ __('ui.photo') }} <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="mt-1 block"></label><button class="rounded-xl bg-gray-900 px-5 py-2.5 font-semibold text-white">{{ __('ui.publish_post') }}</button></div>
        </form>
    @endif

    @if($canInteract && $incoming->isNotEmpty())
        <h2 class="mt-8 text-xl font-bold">{{ __('ui.incoming_requests') }}</h2>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">@foreach($incoming as $friendship)<article class="rounded-2xl border bg-white p-4"><a class="font-bold underline" href="{{ route('community.member',$friendship->requester) }}">{{ $friendship->requester->name }}</a><div class="mt-3 flex gap-2">@foreach(['accept'=>__('ui.accept'),'reject'=>__('ui.reject')] as $action=>$label)<form method="POST" action="{{ route('user.friends.update',$friendship) }}">@csrf @method('PATCH')<input type="hidden" name="action" value="{{ $action }}"><button class="rounded-lg border px-3 py-2 text-sm font-semibold">{{ $label }}</button></form>@endforeach</div></article>@endforeach</div>
    @endif

    @if($canInteract && $sent->isNotEmpty())
        <h2 class="mt-6 text-xl font-bold">{{ __('ui.sent_requests') }}</h2>
        <div class="mt-3 flex flex-wrap gap-3">@foreach($sent as $friendship)<article class="rounded-xl border bg-white px-4 py-3"><span class="text-sm">{{ $friendship->recipient->name }} · {{ __('ui.pending') }}</span><form method="POST" action="{{ route('user.friends.update',$friendship) }}" class="ms-3 inline">@csrf @method('PATCH')<input type="hidden" name="action" value="cancel"><button class="text-xs underline">{{ __('ui.cancel') }}</button></form></article>@endforeach</div>
    @endif

    <h2 class="mt-9 text-2xl font-bold">{{ __('ui.posts') }}</h2>
    @if($posts->count())
        <div class="mt-5 space-y-5">
            @foreach($posts as $post)
                <article id="post-{{ $post->id }}" class="rounded-2xl border border-zinc-200 bg-white p-5">
                    <div class="flex items-center gap-3">
                        <x-user-avatar :user="$post->user" size="h-11 w-11" />
                        <div><a href="{{ route('community.member',$post->user) }}" class="font-bold hover:underline">{{ $post->user->name }}</a>@if($post->user->is_demo)<span class="ms-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">{{ __('ui.development_demo') }}</span>@endif<p class="text-xs text-zinc-500">{{ $post->created_at->diffForHumans() }}</p></div>
                    </div>
                    <p class="mt-4 whitespace-pre-wrap leading-7 text-zinc-700">{{ $post->body }}</p>
                    @if($post->image_path)<img src="{{ asset('storage/'.$post->image_path) }}" alt="Community post" class="mt-4 max-h-[420px] w-full rounded-xl object-cover">@endif
                    <div class="mt-4 flex flex-wrap items-center gap-3 border-t border-zinc-100 pt-4">
                        <a href="#comments-{{ $post->id }}" class="text-sm font-semibold underline">{{ __('ui.comments',['count'=>$post->comments_count]) }}</a>
                        @if($canInteract)
                            <form method="POST" action="{{ route('user.community.posts.likes',$post) }}">@csrf<button class="rounded-lg border px-3 py-1.5 text-sm font-semibold">{{ $post->likes_count }} · {{ $post->likes->isNotEmpty() ? __('ui.unlike') : __('ui.like') }}</button></form>
                            <details><summary class="cursor-pointer text-sm underline">{{ __('ui.report_post') }}</summary><form method="POST" action="{{ route('user.community.posts.reports',$post) }}" class="mt-2 flex gap-2">@csrf<input name="reason" required maxlength="500" placeholder="{{ __('ui.report_reason') }}" class="min-w-0 rounded-lg border px-2 py-1"><button class="text-sm font-semibold">{{ __('ui.send') }}</button></form></details>
                        @elseif(!auth()->check())
                            <span class="text-sm text-zinc-500"><a href="{{ route('login') }}" class="underline">{{ __('ui.login') }}</a> · {{ __('ui.login_to_interact') }}</span>
                        @endif
                    </div>
                    <div id="comments-{{ $post->id }}" class="mt-2 border-t border-zinc-100 pt-4">
                        @foreach($post->comments as $comment)
                            <div class="mb-3 rounded-xl bg-zinc-50 px-3 py-3">
                                <div class="flex items-start gap-3"><x-user-avatar :user="$comment->user" size="h-8 w-8" text-size="text-xs" /><div class="min-w-0 flex-1"><div class="flex flex-wrap items-baseline gap-2"><a class="text-sm font-bold underline" href="{{ route('community.member',$comment->user) }}">{{ $comment->user->name }}</a>@if($comment->user->is_demo)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">{{ __('ui.development_demo') }}</span>@endif<time class="text-xs text-zinc-500">{{ $comment->created_at->diffForHumans() }}</time></div><p class="mt-1 whitespace-pre-wrap break-words text-sm text-zinc-700">{{ $comment->body }}</p></div></div>
                                @foreach($comment->replies as $reply)<div class="ms-6 mt-3 flex items-start gap-2 border-s-2 border-lime-300 ps-3"><x-user-avatar :user="$reply->user" size="h-7 w-7" text-size="text-xs" /><div><a class="text-xs font-bold underline" href="{{ route('community.member',$reply->user) }}">{{ $reply->user->name }}</a><p class="text-sm">{{ $reply->body }}</p></div></div>@endforeach
                                @if($canInteract)<form method="POST" action="{{ route('user.community.comments.store',$post) }}" class="mt-2 flex gap-2">@csrf<input type="hidden" name="parent_comment_id" value="{{ $comment->id }}"><input name="body" maxlength="1000" required placeholder="{{ __('ui.reply_placeholder') }}" class="min-w-0 flex-1 rounded-lg border-zinc-300 text-sm"><button class="text-sm font-semibold underline">{{ __('ui.reply') }}</button></form>@endif
                            </div>
                        @endforeach
                        @if($canInteract)<form method="POST" action="{{ route('user.community.comments.store',$post) }}" class="mt-3 flex gap-2">@csrf<input name="body" maxlength="1000" required placeholder="{{ __('ui.comment_placeholder') }}" class="min-w-0 flex-1 rounded-xl border-zinc-300"><button class="rounded-xl border border-zinc-300 px-4 font-semibold">{{ __('ui.send') }}</button></form>@endif
                    </div>
                </article>
            @endforeach
        </div>{{ $posts->links() }}
    @else<div class="mt-5 rounded-2xl border border-dashed p-8 text-center text-zinc-500">{{ __('ui.no_posts') }}</div>@endif

    <form class="mt-7"><label class="sr-only" for="member-search">{{ __('ui.search_members') }}</label><input id="member-search" name="search" value="{{ request('search') }}" placeholder="{{ __('ui.search_members') }}" class="w-full rounded-xl border-zinc-300 sm:max-w-sm"></form>
    @if($members->count())
        <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($members as $member)
                @php($friendship=$friendships[$member->id]??null)
                <article class="rounded-2xl border border-zinc-200 bg-white p-5">
                    <div class="flex items-center gap-3"><x-user-avatar :user="$member" size="h-12 w-12" />
                        <div><h2 class="font-bold"><a href="{{ route('community.member',$member) }}" class="hover:underline">{{ $member->name }}</a>@if($member->is_demo)<span class="ms-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">{{ __('ui.development_demo') }}</span>@endif</h2><p class="text-sm text-zinc-500">{{ ucfirst($member->profile?->level ?? 'bronze') }} {{ __('ui.member') }}</p></div></div>
                    <p class="mt-4 min-h-12 text-sm text-zinc-600">{{ $member->profile?->bio ?: __('ui.no_bio') }}</p>
                    @if($canInteract)
                        @if($friendship?->status==='accepted')<a href="{{ route('user.conversations') }}" class="mt-4 block rounded-xl border px-3 py-2 text-center text-sm font-semibold">{{ __('ui.friends_messages') }}</a>
                        @elseif($friendship?->status==='pending' && $friendship->requester_id===auth()->id())<p class="mt-4 rounded-xl border px-3 py-2 text-center text-sm">{{ __('ui.request_pending') }}</p>
                        @elseif($friendship?->status==='pending')<form method="POST" action="{{ route('user.friends.update',$friendship) }}" class="mt-4">@csrf @method('PATCH')<input type="hidden" name="action" value="accept"><button class="w-full rounded-xl border px-3 py-2 text-sm font-semibold">{{ __('ui.accept_request') }}</button></form>
                        @else<form method="POST" action="{{ route('user.friends.store') }}" class="mt-4">@csrf<input type="hidden" name="recipient_id" value="{{ $member->id }}"><button class="w-full rounded-xl border border-zinc-300 px-3 py-2 text-sm font-semibold">{{ __('ui.send_friend_request') }}</button></form>@endif
                    @elseif(!auth()->check())<a href="{{ route('login') }}" class="mt-4 block w-full rounded-xl border px-3 py-2 text-center text-sm font-semibold">{{ __('ui.connect_login') }}</a>@endif
                </article>
            @endforeach
        </div>{{ $members->links() }}
    @else<div class="mt-7 rounded-2xl border border-dashed p-10 text-center text-zinc-500">{{ __('ui.no_members') }}</div>@endif

    <h2 class="mt-10 text-2xl font-bold">{{ __('ui.listings') }}</h2>
    @if($listings->count())
        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($listings as $listing)
                <article class="overflow-hidden rounded-2xl border border-zinc-200 bg-white">
                    <a href="{{ route('marketplace.product',$listing) }}">@if($listing->images->first())<img src="{{ $listing->images->first()->url }}" alt="{{ $listing->localized_name }}" class="h-52 w-full object-cover">@endif</a>
                    <div class="p-5"><span class="text-xs font-bold uppercase text-lime-700">{{ __('ui.condition_'.$listing->condition) }}</span><p class="mt-1 text-xs text-zinc-500">{{ $listing->category?->localized_name }}</p><h3 class="mt-1 font-bold">{{ $listing->localized_name }}</h3><p class="mt-2 line-clamp-2 text-sm text-zinc-600">{{ $listing->description }}</p>
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2"><strong>{{ number_format($listing->price,2) }} {{ __('ui.jod') }}</strong>@if($listing->seller)<a class="text-sm text-zinc-500 underline" href="{{ route('community.member',$listing->seller) }}">{{ $listing->seller->name }}</a>@else<span class="text-sm text-zinc-500">{{ __('ui.seller') }}</span>@endif @if($listing->seller?->is_demo)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">{{ __('ui.development_demo') }}</span>@endif</div>
                        <a href="{{ route('marketplace.product',$listing) }}#listing-comments" class="mt-3 inline-block text-sm font-semibold underline">{{ __('ui.comments',['count'=>$listing->comments_count ?? $listing->comments()->count()]) }}</a>
                        @if($canInteract)<form method="POST" action="{{ route('user.products.comments.store',$listing) }}" class="mt-3 flex gap-2">@csrf<input name="body" required maxlength="1000" placeholder="{{ __('ui.comment_listing') }}" class="min-w-0 flex-1 rounded-lg border-zinc-300 text-sm"><button class="text-sm font-semibold underline">{{ __('ui.send') }}</button></form>@elseif(!auth()->check())<a href="{{ route('login') }}" class="mt-3 block text-sm underline">{{ __('ui.login_to_comment') }}</a>@endif
                        @foreach($listing->comments->take(2) as $comment)<div class="mt-3 flex items-start gap-2"><x-user-avatar :user="$comment->user" size="h-7 w-7" text-size="text-xs" /><p class="min-w-0 break-words text-sm"><a class="font-bold underline" href="{{ route('community.member',$comment->user) }}">{{ $comment->user->name }}</a>: {{ $comment->body }}</p></div>@endforeach
                    </div>
                </article>
            @endforeach
        </div>
    @else<div class="mt-5 rounded-2xl border border-dashed p-8 text-center text-zinc-500">{{ __('ui.no_listings') }}</div>@endif
</section>
@endsection
