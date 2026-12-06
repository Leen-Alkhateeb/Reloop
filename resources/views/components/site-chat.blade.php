<div
    class="site-chat"
    data-site-chat
    data-endpoint="{{ url('/api/chat') }}"
    data-page="{{ '/'.ltrim(request()->path(), '/') }}"
    data-error="{{ __('chat.error') }}"
    data-connection-error="{{ __('chat.connection_error') }}"
    data-typing="{{ __('chat.typing') }}"
>
    <button class="site-chat-toggle" type="button" data-chat-toggle aria-expanded="false" aria-controls="site-chat-panel" aria-label="{{ __('chat.open') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H6l-3 2v-6a7.5 7.5 0 1 1 17-3.5Z"/><path d="M8 11h8M8 14.5h5"/></svg>
    </button>

    <section class="site-chat-panel" id="site-chat-panel" data-chat-panel role="dialog" aria-modal="true" aria-labelledby="site-chat-title" hidden>
        <header class="site-chat-header">
            <span class="site-chat-brand" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M12 3v18m0-14c-4-3-7 0-7 3 0 3 3 5 7 5m0-8c4-3 7 0 7 3 0 3-3 5-7 5m-6 7h12"/></svg>
            </span>
            <div class="site-chat-heading">
                <h2 id="site-chat-title">{{ __('chat.title') }}</h2>
                <p>{{ __('chat.subtitle') }}</p>
            </div>
            <button class="site-chat-close" type="button" data-chat-close aria-label="{{ __('chat.close') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </header>

        <div class="site-chat-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions text">
            <p class="site-chat-welcome">{{ __('chat.welcome') }}</p>
        </div>

        <form class="site-chat-form" data-chat-form>
            <label class="sr-only" for="site-chat-input">{{ __('chat.input_label') }}</label>
            <textarea id="site-chat-input" data-chat-input rows="1" maxlength="2000" placeholder="{{ __('chat.placeholder') }}" required></textarea>
            <button class="site-chat-send" type="submit" data-chat-send aria-label="{{ __('chat.send') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 4 17 8-17 8 3-8-3-8Z"/><path d="M7 12h14"/></svg>
            </button>
        </form>
        <p class="site-chat-footnote">{{ __('chat.disclaimer') }}</p>
    </section>
</div>
