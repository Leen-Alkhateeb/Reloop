@extends('layouts.app')

@section('title', __('ui.home_title'))

@section('content')
@php($firstSlide = $slides->first())
<section class="hero-fullbleed home-creative">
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

    <div id="hero-stage" class="hero-single-stage" aria-label="{{ __('ui.home_featured_device') }}">
        <img class="hero-photo-layer is-active" data-hero-layer="0" src="{{ $firstSlide['image'] }}" alt="{{ $firstSlide['name'] }}" loading="eager" fetchpriority="high" decoding="async" data-device-slug="{{ $firstSlide['slug'] }}">
        <img class="hero-photo-layer" data-hero-layer="1" alt="" aria-hidden="true" decoding="async">
        <div class="hero-photo-shade" aria-hidden="true"></div>
    </div>
</section>

<section id="device-categories" class="reloop-device-section">
    <div class="device-section-top max-w-7xl mx-auto px-4 lg:px-6">
        <div class="device-heading-row"><span class="device-recycle-mark" aria-hidden="true"><span class="material-symbols-outlined">autorenew</span></span><div><span class="section-kicker">{{ __('ui.better_second_life') }}</span><h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">{{ __('ui.choose_reloop') }}</h2></div></div>
    </div>
    <div class="device-marquee" aria-label="{{ __('ui.explore_categories') }}">
        <div class="device-track" style="--ticker-duration:{{ max(24, $slides->count() * 3) }}s" data-device-track>
            @foreach ([0, 1] as $copy)
                <div class="device-marquee-group" @if ($copy === 1) aria-hidden="true" inert @endif>
                    @foreach ($slides as $slide)
                        <a class="device-ticker-card" href="{{ auth()->check() ? route('dashboard') : route('register') }}" @if ($copy === 1) tabindex="-1" @endif>
                            <span class="device-ticker-photo"><img loading="lazy" decoding="async" src="{{ $slide['image'] }}" data-device-slug="{{ $slide['slug'] }}" alt="{{ $slide['name'] }}"><span class="material-symbols-outlined">{{ $slide['icon'] }}</span></span>
                            <span class="device-ticker-info"><span class="device-ticker-title">{{ $slide['name'] }}</span><span class="device-ticker-detail">{{ __('ui.estimated_base_reward') }}</span><span class="device-ticker-points">{{ number_format($slide['points']) }} <small>PTS</small></span></span>
                            <span class="device-ticker-arrow" aria-hidden="true">↗</span>
                        </a>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="journey-section" data-reveal>
    <div class="max-w-7xl mx-auto px-4 lg:px-6">
        <div class="journey-heading"><div><span class="section-kicker">{{ __('ui.journey_kicker') }}</span><h2>{{ __('ui.journey_title') }}</h2></div></div>
        <div class="journey-grid">
            <article class="journey-card"><span class="journey-number">01</span><span class="journey-icon"><span class="material-symbols-outlined">devices</span></span><h3>{{ __('ui.journey_choose_title') }}</h3><p>{{ __('ui.journey_choose_text') }}</p></article>
            <article class="journey-card"><span class="journey-number">02</span><span class="journey-icon"><span class="material-symbols-outlined">document_scanner</span></span><h3>{{ __('ui.journey_inspect_title') }}</h3><p>{{ __('ui.journey_inspect_text') }}</p></article>
            <article class="journey-card"><span class="journey-number">03</span><span class="journey-icon"><span class="material-symbols-outlined">location_on</span></span><h3>{{ __('ui.journey_hub_title') }}</h3><p>{{ __('ui.journey_hub_text') }}</p></article>
            <article class="journey-card"><span class="journey-number">04</span><span class="journey-icon"><span class="material-symbols-outlined">redeem</span></span><h3>{{ __('ui.journey_rewards_title') }}</h3><p>{{ __('ui.journey_rewards_text') }}</p></article>
        </div>
        <a class="journey-link" href="{{ auth()->check() ? route('dashboard') : route('register') }}">{{ __('ui.start_with_device') }} <span aria-hidden="true">↗</span></a>
    </div>
</section>

<section class="recycling-video-section" aria-label="{{ __('ui.video_aria') }}">
    <video class="recycling-loop-video" autoplay muted loop playsinline preload="none" data-lazy-video aria-label="{{ __('ui.video_aria') }}">
        <source data-src="https://erp-recycling.org/ie/wp-content/uploads/sites/19/2022/10/MyWaste-Electronics-Final-Animation-1920x1080-Revised.mp4" type="video/mp4">
        {{ __('ui.video_unavailable') }}
    </video>
</section>

<section class="community-section" aria-labelledby="home-community-heading">
    <div class="max-w-7xl mx-auto px-4 lg:px-6">
        <div class="community-heading"><span class="section-kicker">{{ __('ui.community_activity') }}</span><h2 id="home-community-heading" class="font-display text-3xl lg:text-4xl font-bold mt-2">{{ __('ui.shared_good_choices') }}</h2></div>
        @if($communityComments->count() < 3)<p class="community-preview-label">{{ __('ui.community_preview') }}</p>@endif
        <div class="home-comment-stack mt-8" id="home-comment-stack" data-home-comment-stack aria-label="{{ __('ui.community_comment_stack') }}">
            @if($communityComments->isNotEmpty())
                @foreach($communityComments as $comment)
                    <article class="home-comment-card" data-comment-card>
                        <div class="home-comment-person"><x-user-avatar :user="$comment->user" size="h-11 w-11" /><a href="{{ route('community.member', $comment->user) }}">{{ $comment->user->name }}</a></div>
                        <p class="home-comment-text mt-4">{{ $comment->body }}</p>
                        <a href="{{ route('community') }}#post-{{ $comment->community_post_id }}" class="home-comment-link">{{ __('ui.open_discussion') }} <span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
                    </article>
                @endforeach
            @endif
            @for($sampleNumber = $communityComments->count() + 1; $sampleNumber <= 3; $sampleNumber++)
                <article class="home-comment-card home-comment-card--sample" data-comment-card>
                    <div class="home-comment-person"><span class="home-comment-sample-avatar material-symbols-outlined" aria-hidden="true">person</span><span>{{ __('ui.community_preview_member_'.$sampleNumber) }}</span><span class="home-comment-sample-mark">{{ str_pad((string)$sampleNumber, 2, '0', STR_PAD_LEFT) }}</span></div>
                    <p class="home-comment-text mt-4">{{ __('ui.community_preview_comment_'.$sampleNumber) }}</p>
                    <a href="{{ route('community') }}" class="home-comment-link">{{ __('ui.join_discussion') }} <span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
                </article>
            @endfor
        </div>
        <button type="button" class="comment-stack-toggle mt-5" data-comment-stack-toggle aria-controls="home-comment-stack" aria-expanded="false" data-expand-label="{{ __('ui.expand_comments') }}" data-collapse-label="{{ __('ui.collapse_comments') }}">{{ __('ui.expand_comments') }}</button>
    </div>
</section>

<section class="home-impact-section" data-reveal aria-labelledby="home-impact-title">
    <div class="mx-auto max-w-7xl px-4 py-16 lg:px-6"><div class="home-impact-card"><div class="home-impact-copy"><span class="section-kicker">{{ __('ui.better_second_life') }}</span><h2 id="home-impact-title">Small handoffs. A lighter footprint.</h2><p>Every device that stays useful a little longer is a good step toward more thoughtful technology.</p><a href="{{ route('about') }}" class="home-inline-link">{{ __('ui.our_mission') }} <span aria-hidden="true">↗</span></a></div><div class="home-impact-metrics"><div><strong>{{ $slides->count() }}</strong><span>device categories</span></div><div><strong>{{ $hubCount }}</strong><span>active centers</span></div><span class="home-impact-stamp"><span class="material-symbols-outlined">eco</span> Better in circulation</span></div></div></div>
</section>

<section class="home-final-cta" data-reveal><div class="mx-auto flex max-w-7xl flex-col items-start gap-7 px-4 py-16 sm:flex-row sm:items-center sm:justify-between lg:px-6"><div><span class="section-kicker">Ready when you are</span><h2 class="mt-2 text-3xl font-bold sm:text-4xl">Your next good loop starts here.</h2></div><a href="{{ auth()->check() ? route('dashboard') : route('register') }}" class="hero-primary">{{ __('ui.start_your_loop') }} <span aria-hidden="true">↗</span></a></div></section>
@endsection

@push('scripts')
    <script src="{{ asset('js/home.js') }}" defer></script>
@endpush
