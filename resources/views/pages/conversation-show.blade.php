@extends('layouts.app')
@section('title', __('ui.conversations'))
@section('content')
@php($other = $conversation->user_one_id === auth()->id() ? $conversation->userTwo : $conversation->userOne)
<section class="chat-page mx-auto max-w-4xl px-4 py-8 lg:px-6 lg:py-12">
    <a class="chat-back-link" href="{{ route('user.conversations') }}"><span class="material-symbols-outlined" aria-hidden="true">arrow_back</span>{{ __('ui.messages') }}</a>
    <div class="chat-room">
        <header class="chat-room-header"><x-user-avatar :user="$other" size="h-12 w-12" /><div class="min-w-0"><h1>{{ $other->name }}</h1><p>{{ __('ui.community_topic_rule') }}</p></div><span class="chat-room-status"><i></i>{{ __('ui.private_messages') }}</span></header>
        <div class="chat-topic-note"><span class="material-symbols-outlined" aria-hidden="true">verified_user</span><span>{{ __('ui.chat_respectfully') }} {{ __('ui.sales_purchase_talk') }}</span></div>
        @if($errors->has('body'))<p role="alert" class="rounded-xl border border-red-300 bg-red-50 p-3 text-sm">التواصل والدفع يتم داخل الموقع فقط</p>@endif
        <form method="POST" action="{{ route('user.messages.store',$conversation) }}" class="my-3">@csrf<input type="hidden" name="body" value="مرحبا، شو رأيك بالجهاز؟"><button class="rounded-xl border border-zinc-300 px-3 py-2 text-sm">مرحبا، شو رأيك بالجهاز؟</button></form>
        <div class="chat-messages" aria-live="polite">
            @forelse($conversation->messages as $message)
                <div class="chat-message-row {{ $message->sender_id === auth()->id() ? 'is-mine' : '' }}">
                    @if($message->sender_id !== auth()->id())<x-user-avatar :user="$message->sender" size="h-8 w-8" text-size="text-xs" />@endif
                    <div class="chat-message"><p>{{ $message->body }}</p><time>{{ $message->created_at->diffForHumans() }}</time></div>
                </div>
            @empty
                <div class="chat-first-message"><span class="material-symbols-outlined" aria-hidden="true">waving_hand</span><p>{{ __('ui.start_conversation') }}</p></div>
            @endforelse
        </div>
        <form method="POST" action="{{ route('user.messages.store',$conversation) }}" class="chat-compose">
            @csrf
            <label class="sr-only" for="chat-message">{{ __('ui.write_message') }}</label>
            <input id="chat-message" name="body" maxlength="2000" required placeholder="{{ __('ui.write_message') }}" autocomplete="off">
            <button type="submit" aria-label="{{ __('ui.send') }}"><span class="material-symbols-outlined" aria-hidden="true">send</span></button>
        </form>
    </div>
</section>
@endsection
