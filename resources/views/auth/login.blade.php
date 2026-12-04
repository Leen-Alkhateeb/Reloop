@extends('layouts.app')
@section('title', __('ui.login_title'))
@section('content')
<main class="auth-experience">
    <div class="auth-layout">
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

        <section class="auth-panel" aria-labelledby="auth-login-title">
            <div class="auth-mobile-brand"><span class="brand-mark brand-mark-simple" aria-hidden="true"><span class="material-symbols-outlined">recycling</span></span><strong>RELOOP</strong></div>
            <div class="auth-panel-heading">
                <span class="auth-panel-kicker">{{ __('ui.welcome_back') }}</span>
                <h1 id="auth-login-title">{{ __('ui.login_title') }}</h1>
                <p>{{ __('ui.auth_login_intro') }}</p>
            </div>

            @if (session('status'))<div role="status" class="auth-alert is-success">{{ session('status') }}</div>@endif
            @if (session('warning'))<div role="alert" class="auth-alert is-warning">{{ session('warning') }}</div>@endif
            @if ($errors->any())<div role="alert" class="auth-alert is-error">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

            <form method="POST" action="{{ route('login') }}" class="auth-form">@csrf
                <label for="login-email">{{ __('ui.email') }}<span class="auth-input-wrap"><span class="material-symbols-outlined" aria-hidden="true">mail</span><input id="login-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></span></label>
                <label for="login-password">{{ __('ui.password') }}<span class="auth-input-wrap"><span class="material-symbols-outlined" aria-hidden="true">lock</span><input id="login-password" type="password" name="password" autocomplete="current-password" required><span class="material-symbols-outlined auth-field-tail" aria-hidden="true">key</span></span></label>
                <div class="auth-form-options"><label class="auth-remember"><input type="checkbox" name="remember" value="1">{{ __('ui.remember_me') }}</label><a href="{{ route('password.request') }}">{{ __('ui.forgot_password') }}</a></div>
                <button class="auth-submit" type="submit"><span>{{ __('ui.login_title') }}</span><span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></button>
            </form>

            <p class="auth-switch">{{ __('ui.auth_no_account') }} <a href="{{ route('register') }}">{{ __('ui.auth_join_link') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></p>
            <p class="auth-legal">{{ __('ui.auth_legal_note') }}</p>
        </section>
    </div>
</main>
@endsection
