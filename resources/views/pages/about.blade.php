@extends('layouts.app')
@section('title', __('ui.about'))
@section('content')
<main class="about-v3">
    <section class="about-v3-hero" aria-labelledby="about-v3-title">
        <img class="about-v3-hero-image" src="{{ asset('images/about/phone-repair.jpg') }}" alt="{{ __('ui.about_repair_photo_alt') }}" fetchpriority="high" decoding="async">
        <div class="about-v3-hero-shade" aria-hidden="true"></div>
        <div class="about-v3-visual" aria-hidden="true">
            <span class="about-v3-visual-ring about-v3-visual-ring-one"></span>
            <span class="about-v3-visual-ring about-v3-visual-ring-two"></span>
            <span class="about-v3-visual-orbit"></span>
            <span class="about-v3-visual-core"><span class="material-symbols-outlined">devices</span><i></i></span>
            <span class="about-v3-visual-node about-v3-node-inspect"><span class="material-symbols-outlined">fact_check</span></span>
            <span class="about-v3-visual-node about-v3-node-market"><span class="material-symbols-outlined">storefront</span></span>
            <span class="about-v3-visual-node about-v3-node-repair"><span class="material-symbols-outlined">build</span></span>
            <span class="about-v3-visual-node about-v3-node-hub"><span class="material-symbols-outlined">location_on</span></span>
        </div>
        <div class="about-v3-hero-copy">
            <span class="about-v3-kicker"><img src="{{ asset('reloop-mark.svg?v=3') }}" alt="" width="28" height="28"> RELOOP / {{ __('ui.about') }}</span>
            <h1 id="about-v3-title">{{ __('ui.about_hero_title') }}</h1>
            <p>{{ __('ui.about_hero_intro') }}</p>
            <div class="about-v3-actions"><a class="about-v3-primary" href="{{ route('inspect') }}">{{ __('ui.check_device') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a><a class="about-v3-secondary" href="{{ route('marketplace') }}">{{ __('ui.marketplace') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></div>
        </div>
    </section>

    <section class="about-v3-loop" aria-labelledby="about-loop-title">
        <div class="about-v3-loop-heading"><span class="about-v3-overline">{{ __('ui.about_loop_label') }}</span><h2 id="about-loop-title">{{ __('ui.about_loop_heading') }}</h2></div>
        <div class="about-v3-services">
            <a href="{{ route('inspect') }}"><span class="material-symbols-outlined" aria-hidden="true">document_scanner</span><span><strong>{{ __('ui.about_service_inspect') }}</strong><small>{{ __('ui.about_service_inspect_text') }}</small></span><span class="material-symbols-outlined about-v3-arrow" aria-hidden="true">arrow_outward</span></a>
            <a href="{{ route('marketplace') }}"><span class="material-symbols-outlined" aria-hidden="true">devices</span><span><strong>{{ __('ui.about_service_market') }}</strong><small>{{ __('ui.about_service_market_text') }}</small></span><span class="material-symbols-outlined about-v3-arrow" aria-hidden="true">arrow_outward</span></a>
            <a href="{{ route('locations') }}"><span class="material-symbols-outlined" aria-hidden="true">location_on</span><span><strong>{{ __('ui.about_service_hub') }}</strong><small>{{ __('ui.about_service_hub_text') }}</small></span><span class="material-symbols-outlined about-v3-arrow" aria-hidden="true">arrow_outward</span></a>
        </div>
    </section>

    <section class="about-v3-proof" aria-label="{{ __('ui.research_note') }}">
        <div class="about-v3-proof-copy"><span class="about-v3-overline">{{ __('ui.research_note') }}</span><p>{{ __('ui.about_proof_intro') }}</p><a href="https://www.itu.int/en/ITU-D/Environment/Pages/Publications/The-Global-E-waste-Monitor-2024.aspx" target="_blank" rel="noopener noreferrer">{{ __('ui.study_source') }}<span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a></div>
        <div class="about-v3-stat"><strong>62<span>M</span></strong><small>{{ __('ui.about_stat_generated') }}</small></div>
        <div class="about-v3-stat"><strong>22.3<span>%</span></strong><small>{{ __('ui.about_stat_recycled') }}</small></div>
    </section>

    <section class="about-v3-photo-pair" aria-label="{{ __('ui.about_loop_label') }}">
        <figure class="about-v3-photo about-v3-photo-collection"><img src="{{ asset('images/about/recycling-center.jpg') }}" alt="{{ __('ui.about_collection_photo_alt') }}" loading="lazy" decoding="async"><figcaption><span>{{ __('ui.drop_off_hubs') }}</span>{{ __('ui.about_collection_caption') }}</figcaption></figure>
        <figure class="about-v3-photo about-v3-photo-impact"><img src="{{ asset('images/about/ewaste-pile.jpg') }}" alt="{{ __('ui.e_waste_pile_alt') }}" loading="lazy" decoding="async"><figcaption><span>{{ __('ui.research_note') }}</span>{{ __('ui.about_impact_caption') }}</figcaption></figure>
    </section>
</main>
@endsection
