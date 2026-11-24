@extends('layouts.app')

@section('title', 'Electronics Trade-In & Recycling')

@section('content')

@php
    $devicePhotoFallbacks = [
        'phone' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=1000&q=72',
        'laptop' => 'https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=1000&q=72',
        'tablet' => 'https://images.unsplash.com/photo-1544244015-0df4b3ffc6b0?auto=format&fit=crop&w=1000&q=72',
        'router' => 'https://images.unsplash.com/photo-1544197150-b99a580bb7a8?auto=format&fit=crop&w=1000&q=72',
        'tv' => 'https://images.unsplash.com/photo-1593359677879-a4bb92f829d1?auto=format&fit=crop&w=1000&q=72',
        'monitor' => 'https://images.unsplash.com/photo-1527443224154-c4a3942d3acf?auto=format&fit=crop&w=1000&q=72',
        'camera' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=1000&q=72',
        'gaming' => 'https://images.unsplash.com/photo-1486572788966-cfd3df1f5b42?auto=format&fit=crop&w=1000&q=72',
        'console' => 'https://images.unsplash.com/photo-1486572788966-cfd3df1f5b42?auto=format&fit=crop&w=1000&q=72',
        'headphones' => 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?auto=format&fit=crop&w=1000&q=72',
        'cables' => 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?auto=format&fit=crop&w=1000&q=72',
        'accessories' => 'https://images.unsplash.com/photo-1498049794561-7780e7231661?auto=format&fit=crop&w=1000&q=72',
        'battery' => 'https://images.unsplash.com/photo-1609592806596-b43bada2f90b?auto=format&fit=crop&w=1000&q=72',
        'default' => 'https://images.unsplash.com/photo-1518770660439-4636190af475?auto=format&fit=crop&w=1000&q=72',
    ];
@endphp

{{-- ================================================================= --}}
{{-- HERO: flipping device cards                                       --}}
{{-- ================================================================= --}}
<section class="hero-fullbleed">
    @php($firstSlide = $slides->first())
    <div class="hero-copy-band">
        <div class="hero-copy">
            <span class="hero-kicker"><span class="material-symbols-outlined">eco</span> TRADE IN · GET REWARDED</span>
            <h1>Old tech. <span>New value.</span></h1>
            <p>Check your device, earn rewards, and keep useful tech in circulation.</p>
        </div>
        <div class="hero-actions">
            @auth
                <a href="{{ route('dashboard') }}" class="hero-primary"><span class="material-symbols-outlined">qr_code_scanner</span>Check your device <span aria-hidden="true">↗</span></a>
            @else
                <a href="{{ route('register') }}" class="hero-primary"><span class="material-symbols-outlined">qr_code_scanner</span>Start recycling <span aria-hidden="true">↗</span></a>
            @endauth
            <a href="#device-categories" class="hero-secondary">Explore categories <span aria-hidden="true">↓</span></a>
        </div>
    </div>

    <div id="hero-stage" class="hero-single-stage" aria-label="Featured device photo">
        <img class="hero-photo-layer is-active" data-hero-layer="0" src="{{ $firstSlide['image'] }}" alt="{{ $firstSlide['name'] }}" loading="eager" fetchpriority="high" decoding="async" data-device-slug="{{ $firstSlide['slug'] }}" data-fallback-image="{{ $devicePhotoFallbacks[$firstSlide['slug']] ?? $devicePhotoFallbacks['default'] }}" onerror="this.onerror=null;this.src=this.dataset.fallbackImage">
        <img class="hero-photo-layer" data-hero-layer="1" alt="" aria-hidden="true" decoding="async">
        <div class="hero-photo-shade" aria-hidden="true"></div>
    </div>

    
</section>

<section id="device-categories" class="reloop-device-section">
    <div class="device-section-top max-w-7xl mx-auto px-4 lg:px-6">
        <div class="device-heading-row"><span class="device-recycle-mark" aria-hidden="true"><span class="material-symbols-outlined">autorenew</span></span><div><span class="section-kicker">A BETTER SECOND LIFE</span><h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">Choose what you want to reloop.</h2></div></div>
    </div>
    <div class="device-marquee" aria-label="Electronics categories moving across the page">
        <div class="device-track" style="--ticker-duration:{{ max(24, $slides->count() * 3) }}s" data-device-track>
            @foreach ([0, 1] as $copy)
                <div class="device-marquee-group" @if ($copy === 1) aria-hidden="true" inert @endif>
                    @foreach ($slides as $slide)
                        <a class="device-ticker-card" href="{{ auth()->check() ? route('dashboard') : route('register') }}" @if ($copy === 1) tabindex="-1" @endif>
                            <span class="device-ticker-photo"><img loading="lazy" decoding="async" src="{{ $slide['image'] }}" data-device-slug="{{ $slide['slug'] }}" data-fallback-image="{{ $devicePhotoFallbacks[$slide['slug']] ?? $devicePhotoFallbacks['default'] }}" alt="" onerror="this.onerror=null;this.src=this.dataset.fallbackImage"><span class="material-symbols-outlined">{{ $slide['icon'] }}</span></span>
                            <span class="device-ticker-info"><span class="device-ticker-title">{{ $slide['name'] }}</span><span class="device-ticker-detail">Estimated base reward</span><span class="device-ticker-points">{{ number_format($slide['points']) }} <small>PTS</small></span></span>
                            <span class="device-ticker-arrow" aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- How the service works: a clear path from device to reward. --}}
<section class="journey-section">
    <div class="max-w-7xl mx-auto px-4 lg:px-6">
        <div class="journey-heading">
            <div><span class="section-kicker">YOUR DEVICE HAS OPTIONS</span><h2>Turn unused tech into something useful.</h2></div>
        
        </div>
        <div class="journey-grid">
            <article class="journey-card"><span class="journey-number">01</span><span class="journey-icon"><span class="material-symbols-outlined">devices</span></span><h3>Choose a device</h3><p>Phones, laptops, tablets, and more can start a new loop.</p></article>
            <article class="journey-card"><span class="journey-number">02</span><span class="journey-icon"><span class="material-symbols-outlined">document_scanner</span></span><h3>Get it checked</h3><p>Upload photos for an AI condition estimate. Our team reviews the final points.</p></article>
            <article class="journey-card"><span class="journey-number">03</span><span class="journey-icon"><span class="material-symbols-outlined">location_on</span></span><h3>Drop it off</h3><p>Once approved, take your device to a nearby collection hub.</p></article>
            <article class="journey-card"><span class="journey-number">04</span><span class="journey-icon"><span class="material-symbols-outlined">redeem</span></span><h3>Earn and reuse</h3><p>Earn reward points and use them toward refurbished tech in the marketplace.</p></article>
        </div>
        <a class="journey-link" href="{{ auth()->check() ? route('dashboard') : route('register') }}">Start with your device <span aria-hidden="true">↗</span></a>
    </div>
</section>

{{-- A real small-device recycling process, credited to Stichting OPEN. --}}
<section class="recycling-video-section">
    <div class="max-w-7xl mx-auto px-4 lg:px-6 recycling-video-layout">
        <div class="recycling-video-heading">
            <span class="section-kicker">WHERE DEVICES GO NEXT</span>
            <h2>Old tech can start a new cycle.</h2>
            <p>Two short films on what happens when we reuse, repair, and recycle our electronics.</p>
        </div>
        <div class="video-pair">

            <article class="video-card">
    
                <div class="video-frame video-embed">
                    <video autoplay muted loop playsinline preload="metadata" aria-label="English campaign animation about reusing, repairing, and recycling electronics">
                        <source src="https://erp-recycling.org/ie/wp-content/uploads/sites/19/2022/10/MyWaste-Electronics-Final-Animation-1920x1080-Revised.mp4" type="video/mp4">
                        Your browser does not support HTML video.
                    </video>
                </div>
                <a class="video-source-link" href="https://erp-recycling.org/ie/news-and-events/2022/11/national-awareness-campaign/" target="_blank" rel="noopener"></a>
            </article>
        </div>
    </div>
</section>
<section class="community-section"><div class="max-w-7xl mx-auto px-4 lg:px-6"><div class="community-heading"><span class="section-kicker">GOOD THINGS GO AROUND</span><h2 class="font-display text-3xl lg:text-4xl font-bold mt-2">Good choices, shared.</h2></div><div class="review-stack" data-review-stack><article class="review-card review-card-one" tabindex="0"><div class="review-stars">★★★★★</div><blockquote>“It was easy to give my old phone a second life, and earning rewards made it even better.”</blockquote><div class="review-person"><span class="review-avatar">LM</span><span><strong>Lina M.</strong><small>ReLoop member</small></span></div></article><article class="review-card review-card-two" tabindex="0"><div class="review-stars">★★★★★</div><blockquote>“I finally knew what would happen to my old laptop. The process felt clear from start to finish.”</blockquote><div class="review-person"><span class="review-avatar">OK</span><span><strong>Omar K.</strong><small>ReLoop member</small></span></div></article><article class="review-card review-card-three" tabindex="0"><div class="review-stars">★★★★★</div><blockquote>“I dropped off a few devices, earned rewards, and cleared the drawer.”</blockquote><div class="review-person"><span class="review-avatar">SY</span><span><strong>Sarah Y.</strong><small>ReLoop member</small></span></div></article></div></div></section>
@endsection

@push('scripts')
    <script src="{{ asset('js/home.js') }}" defer></script>
@endpush

