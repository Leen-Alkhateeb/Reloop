@extends('layouts.app')

@section('title', __('ui.home_title'))

@section('content')

{{-- ================================================================= --}}
{{-- HERO: flipping device cards                                       --}}
{{-- ================================================================= --}}
<section class="hero-fullbleed home-creative">
    @php($firstSlide = $slides->first())
    <div class="hero-copy-band">
        <div class="hero-copy">
            <span class="hero-kicker"><span class="material-symbols-outlined">eco</span> {{ __('ui.trade_in_get_reward') }}</span>
            <h1>{{ __('ui.old_tech') }} <span>{{ __('ui.new_value') }}</span></h1>
            <p>{{ __('ui.home_intro') }}</p>
        </div>
        <div class="hero-actions">
            @auth
                <a href="{{ route('dashboard') }}" class="hero-primary"><span class="material-symbols-outlined">qr_code_scanner</span>{{ __('ui.check_device') }} <span aria-hidden="true">↗</span></a>
            @else
                <a href="{{ route('register') }}" class="hero-primary"><span class="material-symbols-outlined">qr_code_scanner</span>{{ __('ui.start_recycling') }} <span aria-hidden="true">↗</span></a>
            @endauth
            <a href="#device-categories" class="hero-secondary">{{ __('ui.explore_categories') }} <span aria-hidden="true">↓</span></a>
        </div>
    </div>

    <div id="hero-stage" class="hero-single-stage" aria-label="Featured device photo">
        <img class="hero-photo-layer is-active" data-hero-layer="0" src="{{ $firstSlide['image'] }}" alt="{{ $firstSlide['name'] }}" loading="eager" fetchpriority="high" decoding="async" data-device-slug="{{ $firstSlide['slug'] }}">
        <img class="hero-photo-layer" data-hero-layer="1" alt="" aria-hidden="true" decoding="async">
        <div class="hero-photo-shade" aria-hidden="true"></div>
    </div>
    <div class="hero-orbit-art" aria-hidden="true"><span></span><i></i><b></b></div>
    <div class="hero-float-card" aria-hidden="true"><span class="material-symbols-outlined">autorenew</span><div><strong>Keep good tech moving</strong><small>Give every device a next chapter</small></div><span class="hero-float-arrow">↗</span></div>
    
</section>

<section id="device-categories" class="reloop-device-section">
    <div class="device-section-top max-w-7xl mx-auto px-4 lg:px-6">
        <div class="device-heading-row"><span class="device-recycle-mark" aria-hidden="true"><span class="material-symbols-outlined">autorenew</span></span><div><span class="section-kicker">{{ __('ui.better_second_life') }}</span><h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">{{ __('ui.choose_reloop') }}</h2></div></div>
    </div>
    <div class="device-marquee" aria-label="Electronics categories moving across the page">
        <div class="device-track" style="--ticker-duration:{{ max(24, $slides->count() * 3) }}s" data-device-track>
            @foreach ([0, 1] as $copy)
                <div class="device-marquee-group" @if ($copy === 1) aria-hidden="true" inert @endif>
                    @foreach ($slides as $slide)
                        <a class="device-ticker-card" href="{{ auth()->check() ? route('dashboard') : route('register') }}" @if ($copy === 1) tabindex="-1" @endif>
                            <span class="device-ticker-photo"><img loading="lazy" decoding="async" src="{{ $slide['image'] }}" data-device-slug="{{ $slide['slug'] }}" alt=""><span class="material-symbols-outlined">{{ $slide['icon'] }}</span></span>
                            <span class="device-ticker-info"><span class="device-ticker-title">{{ $slide['name'] }}</span><span class="device-ticker-detail">{{ __('ui.estimated_base_reward') }}</span><span class="device-ticker-points">{{ number_format($slide['points']) }} <small>PTS</small></span></span>
                            <span class="device-ticker-arrow" aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="home-benefits-section" data-reveal>
    <div class="mx-auto grid max-w-7xl gap-10 px-4 py-20 lg:grid-cols-[.8fr_1.2fr] lg:px-6">
        <div class="home-benefits-heading"><span class="section-kicker">A better loop</span><h2>Make room for what comes next.</h2><p>ReLoop makes it simple to pass useful technology forward, find value in what you no longer need, and keep more devices in circulation.</p><a href="{{ route('about') }}" class="home-inline-link">{{ __('ui.our_mission') }} <span aria-hidden="true">↗</span></a></div>
        <div class="home-benefit-grid"><article><span class="material-symbols-outlined">verified_user</span><h3>Know what it’s worth</h3><p>Get a guided inspection and a clearer idea of your device’s next value.</p></article><article><span class="material-symbols-outlined">location_on</span><h3>Find a nearby drop-off</h3><p>Choose a collection point that fits your route and schedule.</p></article><article><span class="material-symbols-outlined">currency_exchange</span><h3>Turn reuse into rewards</h3><p>Earn points as your technology finds its next useful life.</p></article><article><span class="material-symbols-outlined">groups</span><h3>Keep it in the community</h3><p>Discover devices, share know-how, and make better tech choices together.</p></article></div>
    </div>
</section>

{{-- How the service works: a clear path from device to reward. --}}
<section class="journey-section">
    <div class="max-w-7xl mx-auto px-4 lg:px-6">
        <div class="journey-heading">
            <div><span class="section-kicker">{{ __('ui.journey_kicker') }}</span><h2>{{ __('ui.journey_title') }}</h2></div>
        
        </div>
        <div class="journey-grid">
            <article class="journey-card"><span class="journey-number">01</span><span class="journey-icon"><span class="material-symbols-outlined">devices</span></span><h3>{{ __('ui.journey_choose_title') }}</h3><p>{{ __('ui.journey_choose_text') }}</p></article>
            <article class="journey-card"><span class="journey-number">02</span><span class="journey-icon"><span class="material-symbols-outlined">document_scanner</span></span><h3>{{ __('ui.journey_inspect_title') }}</h3><p>{{ __('ui.journey_inspect_text') }}</p></article>
            <article class="journey-card"><span class="journey-number">03</span><span class="journey-icon"><span class="material-symbols-outlined">location_on</span></span><h3>{{ __('ui.journey_hub_title') }}</h3><p>{{ __('ui.journey_hub_text') }}</p></article>
            <article class="journey-card"><span class="journey-number">04</span><span class="journey-icon"><span class="material-symbols-outlined">redeem</span></span><h3>{{ __('ui.journey_rewards_title') }}</h3><p>{{ __('ui.journey_rewards_text') }}</p></article>
        </div>
        <a class="journey-link" href="{{ auth()->check() ? route('dashboard') : route('register') }}">{{ __('ui.start_with_device') }} <span aria-hidden="true">↗</span></a>
    </div>
</section>

{{-- A real small-device recycling process, credited to Stichting OPEN. --}}
<section class="recycling-video-section">
    <div class="max-w-7xl mx-auto px-4 lg:px-6 recycling-video-layout">
        <div class="recycling-video-heading">
            <span class="section-kicker">{{ __('ui.device_next_kicker') }}</span>
            <h2>{{ __('ui.device_next_title') }}</h2>
            <p>{{ __('ui.device_next_text') }}</p>
        </div>
        <div class="video-pair">

            <article class="video-card">
    
                <div class="video-frame video-embed">
                    <video autoplay muted loop playsinline preload="metadata" aria-label="{{ __('ui.video_aria') }}">
                        <source src="https://erp-recycling.org/ie/wp-content/uploads/sites/19/2022/10/MyWaste-Electronics-Final-Animation-1920x1080-Revised.mp4" type="video/mp4">
                        {{ __('ui.video_unavailable') }}
                    </video>
                </div>
                <a class="video-source-link" href="https://erp-recycling.org/ie/news-and-events/2022/11/national-awareness-campaign/" target="_blank" rel="noopener"></a>
            </article>
        </div>
    </div>
</section>
<section class="community-section" aria-labelledby="home-community-heading">
    <div class="max-w-7xl mx-auto px-4 lg:px-6">
        <div class="community-heading">
            <span class="section-kicker">{{ __('ui.community_activity') }}</span>
            <h2 id="home-community-heading" class="font-display text-3xl lg:text-4xl font-bold mt-2">{{ __('ui.shared_good_choices') }}</h2>
        </div>
        @if($communityComments->isNotEmpty())
            <div class="home-comment-stack mt-8" id="home-comment-stack" data-home-comment-stack aria-label="{{ __('ui.community_comment_stack') }}">
                @foreach($communityComments as $comment)
                    @php($isDemoActivity = $comment->user->is_demo || $comment->post->user->is_demo)
                    <article class="home-comment-card" data-comment-card>
                        <div class="flex items-center gap-3">
                            <x-user-avatar :user="$comment->user" size="h-11 w-11" />
                            <div class="min-w-0">
                                <a href="{{ route('community.member', $comment->user) }}" class="text-sm font-bold hover:underline">{{ $comment->user->name }}</a>
                                @if($isDemoActivity)
                                    <span class="ms-2 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-900">{{ __('ui.development_demo') }}</span>
                                @endif
                            </div>
                        </div>
                        <p class="home-comment-text mt-4">{{ $comment->body }}</p>
                        <a href="{{ route('community', ['post' => $comment->community_post_id]) }}#comments-{{ $comment->community_post_id }}" class="mt-3 inline-flex items-center gap-1 text-sm font-semibold underline">
                            {{ __('ui.open_discussion') }} <span aria-hidden="true">↗</span>
                        </a>
                    </article>
                @endforeach
            </div>
            <button type="button" class="comment-stack-toggle mt-5" data-comment-stack-toggle aria-controls="home-comment-stack" aria-expanded="false"
                    data-expand-label="{{ __('ui.expand_comments') }}" data-collapse-label="{{ __('ui.collapse_comments') }}">
                {{ __('ui.expand_comments') }}
            </button>
        @else
            <a href="{{ route('community') }}" class="mt-8 block rounded-2xl border border-dashed p-5 text-sm font-semibold">{{ __('ui.no_community_comments') }}</a>
        @endif
    </div>
</section>

<section class="home-impact-section" data-reveal aria-labelledby="home-impact-title">
    <div class="mx-auto max-w-7xl px-4 py-16 lg:px-6">
        <div class="home-impact-card"><div class="home-impact-copy"><span class="section-kicker">{{ __('ui.better_second_life') }}</span><h2 id="home-impact-title">Small handoffs. A lighter footprint.</h2><p>Every device that stays useful a little longer is a good step toward more thoughtful technology.</p><a href="{{ route('about') }}" class="home-inline-link">{{ __('ui.our_mission') }} <span aria-hidden="true">↗</span></a></div><div class="home-impact-metrics"><div><strong>{{ $slides->count() }}</strong><span>device categories</span></div><div><strong>{{ $hubCount }}</strong><span>active centers</span></div><span class="home-impact-stamp"><span class="material-symbols-outlined">eco</span> Better in circulation</span></div></div>
    </div>
</section>

<section class="home-coverage-section" data-reveal>
    <div class="mx-auto flex max-w-7xl flex-col gap-8 px-4 py-16 lg:flex-row lg:items-center lg:justify-between lg:px-6"><div><span class="section-kicker">{{ __('ui.drop_off_network') }}</span><h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">A drop-off point, closer to your everyday.</h2><p class="mt-3 max-w-2xl text-zinc-600">Browse verified ReLoop centers, check hours, and get directions before you head out.</p></div><a href="{{ route('locations') }}" class="home-coverage-link"><span class="material-symbols-outlined">map</span>{{ __('ui.drop_off_hubs') }}<span aria-hidden="true">↗</span></a></div>
    <div class="home-coverage-ribbon" aria-hidden="true"><span>REUSE</span><i>✳</i><span>REPAIR</span><i>✳</i><span>RECIRCULATE</span><i>✳</i><span>RELOOP</span><i>✳</i><span>REUSE</span></div>
</section>

<section class="home-final-cta" data-reveal><div class="mx-auto flex max-w-7xl flex-col items-start gap-7 px-4 py-16 sm:flex-row sm:items-center sm:justify-between lg:px-6"><div><span class="section-kicker">Ready when you are</span><h2 class="mt-2 text-3xl font-bold sm:text-4xl">Your next good loop starts here.</h2></div><a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="hero-primary">{{ __('ui.start_your_loop') }} <span aria-hidden="true">↗</span></a></div></section>
@endsection

@push('scripts')
    <script src="{{ asset('js/home.js') }}" defer></script>
@endpush

