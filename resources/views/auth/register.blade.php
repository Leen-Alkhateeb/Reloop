@extends('layouts.app')
@section('title', __('ui.register_title'))
@section('content')
<main class="auth-experience">
    <div class="auth-layout is-register">
        <aside class="auth-story">
            <a href="{{ route('home') }}" class="auth-story-brand" aria-label="{{ __('ui.brand_home') }}">
                <span class="brand-mark brand-mark-simple" aria-hidden="true"><span class="material-symbols-outlined">recycling</span></span>
                <span><strong>RELOOP</strong><small>TECH IN CIRCULATION</small></span>
            </a>
            <div class="auth-story-copy">
                <span class="auth-story-kicker"><i></i>{{ __('ui.community') }} · RELOOP</span>
                <h2>{{ __('ui.auth_story_title') }}</h2>
                <p>{{ __('ui.auth_story_intro') }}</p>
            </div>
            <div class="auth-orbit" aria-hidden="true">
                <span class="auth-orbit-ring ring-one"></span><span class="auth-orbit-ring ring-two"></span>
                <span class="auth-device device-phone"><span class="material-symbols-outlined">smartphone</span><i></i></span>
                <span class="auth-device device-laptop"><span class="material-symbols-outlined">laptop_mac</span></span>
                <span class="auth-device device-cycle"><span class="material-symbols-outlined">autorenew</span></span>
                <span class="auth-device device-spark"><span class="material-symbols-outlined">auto_awesome</span></span>
            </div>
            <div class="auth-story-foot"><span class="material-symbols-outlined" aria-hidden="true">verified</span><span>{{ __('ui.auth_story_foot') }}</span></div>
        </aside>

        <section class="auth-panel" aria-labelledby="auth-register-title">
            <div class="auth-mobile-brand"><span class="brand-mark brand-mark-simple" aria-hidden="true"><span class="material-symbols-outlined">recycling</span></span><strong>RELOOP</strong></div>
            <div class="auth-panel-heading">
                <span class="auth-panel-kicker">{{ __('ui.join_community') }}</span>
                <h1 id="auth-register-title">{{ __('ui.register_title') }}</h1>
                <p>{{ __('ui.auth_register_intro') }}</p>
            </div>

            @if ($errors->any())<div role="alert" class="auth-alert is-error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

            <form method="POST" action="{{ route('register') }}" class="auth-form">@csrf
                <label for="register-name">{{ __('ui.name') }}<span class="auth-input-wrap"><span class="material-symbols-outlined" aria-hidden="true">person</span><input id="register-name" name="name" value="{{ old('name') }}" autocomplete="name" required autofocus></span></label>
                <label for="register-email">{{ __('ui.email') }}<span class="auth-input-wrap"><span class="material-symbols-outlined" aria-hidden="true">mail</span><input id="register-email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required></span></label>
                <label for="register-password">{{ __('ui.password') }}<span class="auth-input-wrap"><span class="material-symbols-outlined" aria-hidden="true">lock</span><input id="register-password" type="password" name="password" autocomplete="new-password" required><span class="material-symbols-outlined auth-field-tail" aria-hidden="true">key</span></span></label>
                <label for="register-confirm-password">{{ __('ui.confirm_password') }}<span class="auth-input-wrap"><span class="material-symbols-outlined" aria-hidden="true">verified_user</span><input id="register-confirm-password" type="password" name="password_confirmation" autocomplete="new-password" required></span></label>
                <button class="auth-submit" type="submit"><span>{{ __('ui.auth_join_link') }}</span><span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></button>
            </form>

            <p class="auth-switch">{{ __('ui.already_have_account') }} <a href="{{ route('login') }}">{{ __('ui.login_title') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></p>
            <p class="auth-legal">{{ __('ui.auth_legal_note') }}</p>
        </section>
    </div>
</main>
@endsection
