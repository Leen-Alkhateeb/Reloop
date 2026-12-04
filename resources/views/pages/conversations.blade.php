@extends('layouts.app')
@section('title', __('ui.messages'))
@section('content')
<main class="inbox-screen">
    <header class="inbox-heading">
        <div class="inbox-heading-copy">
            <span class="inbox-heading-icon"><span class="material-symbols-outlined" aria-hidden="true">forum</span></span>
            <div>
                <span class="inbox-eyebrow">{{ __('ui.community') }}</span>
                <h1>{{ __('ui.messages') }}</h1>
                <p>{{ __('ui.customer_chat_hint') }} · {{ __('ui.phone_discussions_only') }}</p>
            </div>
        </div>
        <a class="inbox-community-link" href="{{ route('community') }}"><span class="material-symbols-outlined" aria-hidden="true">groups</span>{{ __('ui.community') }}</a>
    </header>

    @if($conversations->count())
        <section class="inbox-panel" aria-label="{{ __('ui.conversations') }}">
            <div class="inbox-panel-heading">
                <div><span class="inbox-panel-kicker">{{ __('ui.community') }}</span><h2>{{ __('ui.conversations') }}</h2></div>
                <span class="inbox-total">{{ $conversations->total() }}</span>
            </div>
            <div class="inbox-list" data-lazy-list="conversations" aria-busy="false">
                @foreach($conversations as $conversation)
                    @php($other = $conversation->user_one_id === auth()->id() ? $conversation->userTwo : $conversation->userOne)
                    <div class="inbox-row">
                        <span class="inbox-avatar"><x-user-avatar :user="$other" size="h-12 w-12" /></span>
                        <a href="{{ route('user.conversations.show',$conversation) }}" class="inbox-details">
                            <strong>{{ $other->display_name }}</strong>
                            <span class="inbox-preview">{{ $conversation->latestMessage?->body ?? __('ui.start_conversation') }}</span>
                        </a>
                        <a href="{{ route('user.conversations.show',$conversation) }}" class="inbox-meta" aria-label="{{ __('ui.messages') }} {{ $other->display_name }}">
                            <time>{{ $conversation->latestMessage?->created_at?->diffForHumans() ?? '' }}</time>
                            @if($conversation->unread_count)<b class="inbox-unread">{{ $conversation->unread_count }}</b>@endif
                            <span class="material-symbols-outlined inbox-arrow" aria-hidden="true">chevron_right</span>
                        </a>
                    </div>
                @endforeach
            </div>
        </section>
        <div class="inbox-pagination" data-lazy-pagination="conversations">{{ $conversations->links() }}</div>
    @else
        <section class="inbox-empty">
            <span class="inbox-empty-icon material-symbols-outlined" aria-hidden="true">forum</span>
            <h2>{{ __('ui.no_conversations') }}</h2>
            <p>{{ __('ui.community_intro') }}</p>
            <a href="{{ route('community') }}">{{ __('ui.community') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
        </section>
    @endif
</main>
@endsection
