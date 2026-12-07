@extends('layouts.app')
@section('title', __('ui.support_center'))
@section('content')
<main class="support-page">
    <section class="support-hero">
        <div class="support-hero-copy">
            <span class="support-kicker"><span class="material-symbols-outlined" aria-hidden="true">support_agent</span>{{ __('ui.support_center') }}</span>
            <h1>{{ __('ui.support_title') }}</h1>
            <p>{{ __('ui.support_intro') }}</p>
        </div>
        <div class="support-hero-art" aria-hidden="true">
            <span class="support-orbit support-orbit-one"></span>
            <span class="support-orbit support-orbit-two"></span>
            <span class="support-hero-icon material-symbols-outlined">support_agent</span>
            <span class="support-hero-sparkle material-symbols-outlined">auto_awesome</span>
        </div>
    </section>

    @if(session('status'))
        <p class="support-success" role="status">{{ session('status') }}</p>
    @endif

    <div class="support-content">
        <aside class="support-contact-card">
            <span class="support-contact-icon material-symbols-outlined" aria-hidden="true">mail</span>
            <span class="support-card-eyebrow">{{ __('ui.support_email_label') }}</span>
            <h2>{{ __('ui.support_email_title') }}</h2>
            <p>{{ __('ui.support_email_description') }}</p>
            <a href="mailto:{{ config('app.support_email') }}" dir="ltr">{{ config('app.support_email') }}<span class="material-symbols-outlined" aria-hidden="true">north_east</span></a>
        </aside>

        <section class="support-form-card" aria-labelledby="support-form-title">
            <header>
                <span class="support-card-eyebrow">{{ __('ui.support_form_eyebrow') }}</span>
                <h2 id="support-form-title">{{ __('ui.support_form_title') }}</h2>
                <p>{{ __('ui.support_form_description') }}</p>
            </header>
            <form method="POST" action="{{ route('support.send') }}" class="support-form">
                @csrf
                <div class="support-form-grid">
                    <label>
                        <span>{{ __('ui.support_name') }}</span>
                        <input type="text" name="name" maxlength="120" required autocomplete="name" value="{{ old('name', auth()->user()?->name) }}">
                        @error('name')<small>{{ $message }}</small>@enderror
                    </label>
                    <label>
                        <span>{{ __('ui.support_email') }}</span>
                        <input type="email" name="email" maxlength="254" required autocomplete="email" value="{{ old('email', auth()->user()?->email) }}" dir="ltr">
                        @error('email')<small>{{ $message }}</small>@enderror
                    </label>
                </div>
                <label>
                    <span>{{ __('ui.support_subject') }}</span>
                    <input type="text" name="subject" maxlength="150" required value="{{ old('subject') }}">
                    @error('subject')<small>{{ $message }}</small>@enderror
                </label>
                <label>
                    <span>{{ __('ui.support_message') }}</span>
                    <textarea name="message" rows="6" maxlength="5000" required>{{ old('message') }}</textarea>
                    @error('message')<small>{{ $message }}</small>@enderror
                </label>
                <button type="submit"><span class="material-symbols-outlined" aria-hidden="true">send</span>{{ __('ui.support_send') }}</button>
            </form>
        </section>
    </div>
</main>
@endsection
