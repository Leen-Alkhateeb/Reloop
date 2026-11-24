<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RELOOP') — RELOOP</title>
    <link rel="icon" href="{{ asset('reloop-logo.svg') }}?v=3" type="image/svg+xml">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}?v=3" type="image/x-icon">

    {{-- Tailwind via CDN (development). Swap for Vite build before production. --}}
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { surface: '#FAFAFC' },
                    fontFamily: {
                        display: ['"Wix Madefor Display"', 'sans-serif'],
                        body: ['"Instrument Sans"', 'sans-serif'],
                        mono: ['"Source Code Pro"', 'monospace'],
                    },
                },
            },
        };
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Wix+Madefor+Display:wght@600;700&family=Instrument+Sans:wght@400;500;600;700&family=Source+Code+Pro:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/reloop.css') }}">
    @stack('head')
</head>
<body class="bg-surface text-gray-900 font-body antialiased">

@php
    $links = [
        ['Home',          url('/'),           'home'],
        ['AI Studio',     url('/inspect'),    'inspect'],
        ['Marketplace',   url('/marketplace'),'marketplace'],
        ['Eco Wallet',    url('/rewards'),    'rewards'],
        ['Drop-Off Hubs', url('/locations'),  'locations'],
        ['About',         url('/about'),      'about'],
    ];
@endphp

<header class="sticky top-0 z-40 bg-white/90 backdrop-blur border-b border-zinc-200">
    <div class="max-w-7xl mx-auto px-4 lg:px-6 h-16 flex items-center justify-between gap-4">

        {{-- Brand --}}
        <a href="{{ route('home') }}" class="brand-lockup" aria-label="ReLoop home">
            <span class="brand-mark" aria-hidden="true"><span class="material-symbols-outlined">autorenew</span><i></i></span>
            <span class="brand-stack"><span class="brand-wordmark">RELOOP<span class="brand-star" aria-hidden="true">✦</span></span><span class="brand-tagline">TECH IN CIRCULATION</span></span>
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
        <div class="flex items-center gap-2 shrink-0">
            @auth
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-lime-100 border border-lime-500 text-lime-900">
                    <span class="material-symbols-outlined text-[16px]">eco</span>
                    <span class="font-mono text-sm font-semibold">
                        {{ number_format(auth()->user()->profile?->points_balance ?? 0) }} pts
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="px-3 py-1.5 rounded-full border border-zinc-200 bg-white text-sm font-semibold hover:bg-zinc-100">
                        Logout
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="hidden sm:inline px-3 py-1.5 text-sm font-semibold hover:underline">Login</a>
                <a href="{{ route('register') }}"
                   class="px-4 py-2 rounded-full bg-gray-900 text-white text-sm font-semibold hover:bg-gray-700">
                    Get started
                </a>
            @endauth

            <button id="nav-toggle" type="button" aria-label="Toggle menu"
                    class="lg:hidden w-9 h-9 rounded-lg border border-zinc-200 bg-white flex items-center justify-center">
                <span class="material-symbols-outlined text-[20px]">menu</span>
            </button>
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
        </div>
    </div>
</header>

<main>
    @yield('content')
</main>

<footer class="site-footer"><div class="footer-glow" aria-hidden="true"></div><div class="max-w-7xl mx-auto px-4 lg:px-6"><div class="footer-banner"><div><span class="footer-eyebrow">MAKE YOUR NEXT MOVE COUNT</span><h2>Give good tech<br><span>another round.</span></h2></div><a class="footer-cta" href="{{ auth()->check() ? route('dashboard') : route('register') }}">Start your loop <span aria-hidden="true">↗</span></a></div><div class="footer-main"><div class="footer-brand"><a href="{{ route('home') }}" class="footer-logo"><span class="brand-mark" aria-hidden="true"><span class="material-symbols-outlined">autorenew</span><i></i></span><span class="brand-stack"><span class="brand-wordmark">RELOOP<span class="brand-star" aria-hidden="true">✦</span></span><span class="brand-tagline">TECH IN CIRCULATION</span></span></a><p>Good for your wallet.<br>Better for the world.</p></div><div class="footer-column"><h3>Explore</h3><a href="{{ url('/') }}">Home</a><a href="{{ url('/inspect') }}">AI Studio</a><a href="{{ url('/marketplace') }}">Marketplace</a><a href="{{ url('/rewards') }}">Eco Wallet</a></div><div class="footer-column"><h3>Get involved</h3><a href="{{ url('/locations') }}">Drop-off hubs</a><a href="{{ url('/about') }}">Our mission</a><a href="{{ route('register') }}">Join the community</a></div><div class="footer-note"><span class="footer-orbit"><span class="material-symbols-outlined">cycle</span></span><p>Keep tech moving.<br><strong>Keep value alive.</strong></p></div></div><div class="footer-bottom"><span>&copy; {{ date('Y') }} ReLoop. Made for a more circular future.</span><span class="footer-motto">SCAN <b>·</b> RELOOP <b>·</b> REWARD</span><a href="#top" onclick="window.scrollTo({top:0,behavior:'smooth'});return false;">Back to top ↑</a></div></div></footer>

<script>
    // Mobile menu toggle
    document.getElementById('nav-toggle')?.addEventListener('click', () => {
        document.getElementById('mobile-nav')?.classList.toggle('hidden');
    });
</script>
@stack('scripts')
</body>
</html>






