<!DOCTYPE html>
@php
    $currentTheme = auth()->user()?->profile?->theme ?? session('theme', 'light');
    $currentLocale = app()->getLocale();
    $links = [
        [__('ui.home'), route('home'), 'home'],
        [__('ui.ai_studio'), route('inspect'), 'inspect'],
        [__('ui.marketplace'), route('marketplace'), 'marketplace'],
        [__('ui.instant_repair'), route('instant-repair'), 'instant-repair'],
        [__('ui.eco_wallet'), route('rewards'), 'rewards'],
        [__('ui.drop_off_hubs'), route('locations'), 'locations'],
        [__('ui.about'), route('about'), 'about'],
        [__('ui.community'), route('community'), 'community'],
    ];
@endphp
<html lang="{{ str_replace('_', '-', $currentLocale) }}" dir="{{ $currentLocale === 'ar' ? 'rtl' : 'ltr' }}" data-theme="{{ $currentTheme }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RELOOP') — RELOOP</title>
    <link rel="icon" href="{{ asset('reloop-mark.svg?v=4') }}" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v=4" type="image/x-icon">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Wix+Madefor+Display:wght@600;700&family=Instrument+Sans:wght@400;500;600;700&family=Source+Code+Pro:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/reloop.css') }}?v={{ filemtime(public_path('css/reloop.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/reloop-motion.css') }}?v={{ filemtime(public_path('css/reloop-motion.css')) }}">
    @stack('head')
</head>
<body class="bg-surface text-gray-900 font-body antialiased {{ request()->routeIs('admin.*') && auth()->user()?->isAdmin() ? (request()->routeIs('admin.dashboard') ? 'admin-area admin-dashboard' : 'admin-area') : '' }}">
@php($loginWelcome = session()->pull('login_welcome'))
@if($loginWelcome)
    <div class="auth-welcome-toast" role="status" aria-live="polite" data-welcome-toast>
        <span class="material-symbols-outlined auth-welcome-icon" aria-hidden="true">waving_hand</span>
        <div><strong>{{ __('ui.login_welcome', ['name' => $loginWelcome]) }}</strong><p>{{ __('ui.login_welcome_message') }}</p></div>
        <button type="button" class="auth-welcome-close" data-welcome-dismiss aria-label="{{ __('ui.cancel') }}"><span class="material-symbols-outlined" aria-hidden="true">close</span></button>
    </div>
@endif

<header class="sticky top-0 z-40 bg-white/90 backdrop-blur border-b border-zinc-200">
    <div class="max-w-7xl mx-auto px-4 lg:px-6 h-16 flex items-center justify-between gap-4 {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:gap-2 max-[480px]:px-3' : '' }}">

        {{-- Brand --}}
        <a href="{{ route('home') }}" class="brand-lockup" aria-label="{{ __('ui.brand_home') }}">
            <x-brand-wordmark />
        </a>

        {{-- Desktop nav --}}
        <nav class="hidden lg:flex items-center gap-1 p-1 rounded-full bg-zinc-100 border border-zinc-200">
            @foreach ($links as [$label, $href])
                <a href="{{ $href }}"
                   class="px-3.5 py-1.5 rounded-full text-sm font-semibold whitespace-nowrap transition-colors
                          {{ url()->current() === $href ? 'bg-gray-900 text-white' : 'text-zinc-600 hover:bg-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        {{-- Right side --}}
        <div class="flex items-center gap-2 shrink-0 {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:gap-1' : '' }}">
            @auth
                @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.orders') }}" aria-label="{{ __('admin.orders_sales') }}" class="relative grid h-10 w-10 shrink-0 place-items-center rounded-full border border-zinc-200 bg-white text-[#1b3326] transition hover:border-lime-500 hover:bg-lime-50">
                    <span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span>
                </a>
                <a href="{{ route('admin.dashboard') }}" class="hidden sm:inline px-3 py-1.5 rounded-full border border-zinc-200 text-sm font-semibold hover:bg-zinc-100">{{ __('ui.admin') }}</a>
                @endif
                @if(auth()->user()->role === 'user')
                    @php($unreadNotificationCount = auth()->user()->unreadNotifications()->count())
                    <a href="{{ route('user.notifications') }}" aria-label="{{ __('ui.notifications') }}{{ $unreadNotificationCount ? ' ('.$unreadNotificationCount.')' : '' }}" class="relative grid h-10 w-10 shrink-0 place-items-center rounded-full border border-zinc-200 bg-white text-[#1b3326] transition hover:border-lime-500 hover:bg-lime-50">
                        <span class="material-symbols-outlined" aria-hidden="true">notifications</span>
                        @if($unreadNotificationCount)<span class="absolute -end-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-red-600 px-1 text-[10px] font-bold text-white">{{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}</span>@endif
                    </a>
                    <a href="{{ route('user.wallet') }}"
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-lime-100 border border-lime-500 text-lime-900 {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:p-1.5 max-[360px]:hidden' : '' }}">
                        <span class="material-symbols-outlined text-[16px]">eco</span>
                        <span class="font-mono text-sm font-semibold {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:hidden' : '' }}">{{ number_format(auth()->user()->profile?->points_balance ?? 0) }} {{ __('ui.points_short') }}</span>
                    </a>
                @endif
                <div class="relative">
                    @php($profileAvatarUrl = auth()->user()->profile?->profile_image_url)
                    <button id="profile-menu-button" type="button" aria-expanded="false" aria-haspopup="menu"
                            class="profile-avatar grid h-10 w-10 place-items-center overflow-hidden rounded-full bg-gray-900 text-sm font-bold text-lime-300 ring-2 ring-white ring-offset-1 ring-offset-zinc-200 {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:h-8 max-[480px]:w-8' : '' }}">
                        @if($profileAvatarUrl)
                            <img src="{{ $profileAvatarUrl }}" alt="" class="h-full w-full object-cover" data-profile-avatar-image>
                        @else
                            <span data-profile-avatar-initial>{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>
                        @endif
                    </button>
                    <div id="profile-menu" role="menu" class="profile-menu absolute right-0 top-12 hidden w-64 overflow-hidden rounded-2xl border border-zinc-200 bg-white p-2 shadow-2xl">
                        <div class="px-3 py-3"><p class="font-bold">{{ auth()->user()->name }}</p><p class="mt-1 text-xs text-zinc-500">{{ auth()->user()->email }}</p></div>
                        <div class="h-px bg-zinc-100"></div>
                        @if(auth()->user()->role === 'user')
                            <a role="menuitem" href="{{ route('user.profile.edit') }}" class="profile-menu-item"><span class="material-symbols-outlined">person</span><span>{{ __('ui.view_profile') }}</span></a>
                            <a role="menuitem" href="{{ route('user.wallet') }}" class="profile-menu-item"><span class="material-symbols-outlined">account_balance_wallet</span><span>{{ __('ui.eco_wallet') }} · {{ number_format(auth()->user()->profile?->points_balance ?? 0) }} {{ __('ui.points_short') }}</span></a>
                            <a role="menuitem" href="{{ route('user.orders') }}" class="profile-menu-item"><span class="material-symbols-outlined">receipt_long</span><span>{{ __('ui.my_orders') }}</span></a>
                            <a role="menuitem" href="{{ route('community') }}" class="profile-menu-item"><span class="material-symbols-outlined">groups</span><span>{{ __('ui.community') }}</span></a>
                            <a role="menuitem" href="{{ route('user.notifications') }}" class="profile-menu-item"><span class="material-symbols-outlined">notifications</span><span>{{ __('ui.notifications') }}</span></a>
                        @elseif(auth()->user()->role === 'admin')
                            <a role="menuitem" href="{{ route('admin.dashboard') }}" class="profile-menu-item"><span class="material-symbols-outlined">admin_panel_settings</span><span>{{ __('ui.admin_dashboard') }}</span></a>
                        @else
                            <a role="menuitem" href="{{ route('technician.dashboard') }}" class="profile-menu-item"><span class="material-symbols-outlined">build</span><span>{{ __('ui.technician_dashboard') }}</span></a>
                        @endif
                        <div class="h-px bg-zinc-100"></div>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button role="menuitem" type="submit" class="profile-menu-item w-full text-left text-red-600"><span class="material-symbols-outlined">logout</span><span>{{ __('ui.logout') }}</span></button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ route('login') }}" class="site-auth-action hidden sm:inline-flex"><span class="material-symbols-outlined" aria-hidden="true">login</span>{{ __('ui.login') }}</a>
                <a href="{{ route('register') }}"
                   class="site-auth-action hidden sm:inline-flex">
                    <span class="material-symbols-outlined" aria-hidden="true">person_add</span>{{ __('ui.get_started') }}
                </a>
            @endauth

            @auth
                @if(auth()->user()->role === 'user')
                    @php($cartItemCount = count((array) session('shopping_cart', [])))
                    <a href="{{ route('user.cart') }}" aria-label="{{ __('ui.shopping_cart') }}{{ $cartItemCount ? ' ('.$cartItemCount.')' : '' }}" class="relative grid h-10 w-10 shrink-0 place-items-center rounded-full border border-zinc-200 bg-white text-[#1b3326] transition hover:border-lime-500 hover:bg-lime-50">
                        <span class="material-symbols-outlined" aria-hidden="true">shopping_cart</span>
                        @if($cartItemCount)<span class="absolute -end-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-lime-600 px-1 text-[10px] font-bold text-white">{{ $cartItemCount > 9 ? '9+' : $cartItemCount }}</span>@endif
                    </a>
                @endif
            @endauth

            <button id="nav-toggle" type="button" aria-label="{{ __('ui.toggle_menu') }}"
                    class="lg:hidden w-9 h-9 rounded-lg border border-zinc-200 bg-white flex items-center justify-center {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:h-8 max-[480px]:w-8' : '' }}">
                <span class="material-symbols-outlined text-[20px]">menu</span>
            </button>
            <form method="POST" action="{{ route('preferences.update') }}" class="inline-flex">@csrf
                <input type="hidden" name="locale" value="{{ $currentLocale === 'ar' ? 'en' : 'ar' }}">
                <button type="submit" class="rounded-full border border-zinc-200 px-2.5 py-1.5 text-xs font-bold {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:px-1' : '' }}" aria-label="{{ __('ui.language') }}">{{ $currentLocale === 'ar' ? 'EN' : 'عربي' }}</button>
            </form>
            <form method="POST" action="{{ route('preferences.update') }}" class="inline-flex">@csrf
                <input type="hidden" name="theme" value="{{ $currentTheme === 'dark' ? 'light' : 'dark' }}">
                <button type="submit" class="grid h-9 w-9 place-items-center rounded-full border border-zinc-200 {{ request()->routeIs('inspect', 'admin.*') ? 'max-[480px]:h-8 max-[480px]:w-8' : '' }}" aria-label="{{ __('ui.theme') }}">
                    <span class="material-symbols-outlined text-[18px]">{{ $currentTheme === 'dark' ? 'light_mode' : 'dark_mode' }}</span>
                </button>
            </form>
        </div>
    </div>

    {{-- Mobile nav --}}
    <div id="mobile-nav" class="hidden lg:hidden border-t border-zinc-200 bg-zinc-50 px-4 py-3">
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach ($links as [$label, $href])
                <a href="{{ $href }}" class="px-3 py-2 rounded-lg bg-white border border-zinc-200 text-sm font-semibold text-center">
                    {{ $label }}
                </a>
            @endforeach
            @guest
                <a href="{{ route('login') }}" class="site-auth-action site-auth-action-mobile"><span class="material-symbols-outlined" aria-hidden="true">login</span>{{ __('ui.login') }}</a>
                <a href="{{ route('register') }}" class="site-auth-action site-auth-action-mobile"><span class="material-symbols-outlined" aria-hidden="true">person_add</span>{{ __('ui.get_started') }}</a>
            @endguest
        </div>
    </div>
</header>

@if(request()->routeIs('admin.*') && auth()->user()?->isAdmin() && !request()->routeIs('admin.dashboard'))
    @include('admin.partials.sidebar')
@endif

<main id="reloop-page-content">
    @yield('content')
</main>

<footer class="reloop-footer" >
    <div class="reloop-footer-glow" aria-hidden="true"></div>
    <div class="mx-auto max-w-7xl px-4 lg:px-6">

        @unless(request()->routeIs('home'))
        <section class="footer-cta-panel">
            <div><span>{{ __('ui.footer_cta_eyebrow') }}</span><h2>{{ __('ui.footer_cta_title') }}</h2></div>
            <a href="{{ auth()->check() ? route('dashboard') : route('register') }}">{{ __('ui.start_your_loop') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
        </section>
        @endunless

        <div class="footer-v2-main">
            <div class="footer-v2-brand" style="color:white !important">
                <a href="{{ route('home') }}" class="footer-v2-logo" aria-label="{{ __('ui.brand_home') }}">
                    <x-brand-wordmark />
                </a>
                <p>{{ __('ui.footer_tagline') }}</p>
            </div>
            <nav class="footer-v2-links" aria-label="{{ __('ui.explore') }}">
                <h3>{{ __('ui.explore') }}</h3>
                <a href="{{ route('home') }}">{{ __('ui.home') }}</a>
                <a href="{{ route('inspect') }}">{{ __('ui.ai_studio') }}</a>
                <a href="{{ route('marketplace') }}">{{ __('ui.marketplace') }}</a>
                <a href="{{ route('rewards') }}">{{ __('ui.eco_wallet') }}</a>
            </nav>
            <nav class="footer-v2-links" aria-label="{{ __('ui.get_involved') }}">
                <h3>{{ __('ui.get_involved') }}</h3>
                <a href="{{ route('locations') }}">{{ __('ui.drop_off_hubs') }}</a>
                <a href="{{ route('about') }}">{{ __('ui.our_mission') }}</a>
                <a href="{{ route('community') }}">{{ __('ui.community') }}</a>
                <a href="{{ route('support') }}">{{ __('ui.support_link') }}</a>
            </nav>
            <div class="footer-v2-signature"><span class="material-symbols-outlined" aria-hidden="true">autorenew</span><p>{{ __('ui.keep_tech_moving') }}</p></div>
        </div>
        <div class="footer-v2-bottom">
            <span>&copy; {{ date('Y') }} RELOOP</span>
            <span>SCAN <i>·</i> RELOOP <i>·</i> REWARD</span>
            <a href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;"><span>{{ __('ui.back_to_top') }}</span><span class="material-symbols-outlined" aria-hidden="true">arrow_upward</span></a>
        </div>
    </div>
</footer>

<script>
    const validationErrorKeys = @json($errors->getBag('default')->keys());
    const normalizeFieldName = (name) => name
        .replace(/\[\]/g, '')
        .replace(/\[([^\]]+)\]/g, '.$1')
        .replace(/^\.+|\.+$/g, '');
    const formFields = document.querySelectorAll('input[name], select[name], textarea[name]');

    formFields.forEach((field) => {
        if (field instanceof HTMLInputElement && field.type === 'hidden') return;

        const name = normalizeFieldName(field.name);
        const hasError = validationErrorKeys.some((key) => (
            key === name || key.startsWith(`${name}.`) || name.startsWith(`${key}.`)
        ));

        if (hasError) field.setAttribute('aria-invalid', 'true');
    });

    document.addEventListener('invalid', (event) => {
        const field = event.target;
        if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement) {
            if (field.type !== 'hidden') field.setAttribute('aria-invalid', 'true');
        }
    }, true);

    const clearResolvedFieldError = (event) => {
        const field = event.target;
        if (
            (field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)
            && field.type !== 'hidden'
            && field.checkValidity()
        ) {
            field.removeAttribute('aria-invalid');
        }
    };

    document.addEventListener('input', clearResolvedFieldError, true);
    document.addEventListener('change', clearResolvedFieldError, true);

    // Mobile menu toggle
    document.getElementById('nav-toggle')?.addEventListener('click', () => {
        document.getElementById('mobile-nav')?.classList.toggle('hidden');
    });
    const profileButton=document.getElementById('profile-menu-button');
    const profileMenu=document.getElementById('profile-menu');
    profileButton?.addEventListener('click',function(event){
        event.stopPropagation();
        profileMenu.classList.toggle('hidden');
        profileButton.setAttribute('aria-expanded',profileMenu.classList.contains('hidden')?'false':'true');
    });
    document.addEventListener('click',function(event){
        if(profileMenu&&!profileMenu.contains(event.target)) profileMenu.classList.add('hidden');
    });
    document.addEventListener('keydown',function(event){if(event.key==='Escape')profileMenu?.classList.add('hidden')});

</script>
@stack('scripts')
</body>
</html>






