@extends('layouts.app')
@section('title', __('ui.technician_dashboard'))
@section('content')
<main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12">
    <x-page-hero class="technician-page-hero">
        <div class="technician-hero-copy">
            <span class="technician-hero-pill"><i aria-hidden="true"></i> RELOOP CARE · {{ __('ui.technician_dashboard') }}</span>
            <h1>{{ __('ui.technician_dashboard') }}</h1>
            <p>{{ __('ui.technician_dashboard_intro') }}</p>
            <a href="{{ route('instant-repair') }}" class="reloop-delight-cta">{{ __('ui.instant_repair') }} <span class="material-symbols-outlined" aria-hidden="true">arrow_outward</span></a>
        </div>
        <x-orbit-rings />
        <div class="technician-hero-art" aria-hidden="true"><x-floating-card icon="handyman" class="technician-tool-card"/><x-floating-card icon="fact_check" class="technician-check-card"/><span class="technician-recycle-badge material-symbols-outlined">recycling</span></div>
    </x-page-hero>
    <section class="mt-7 rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm" data-delight-reveal>
        <span class="section-kicker">{{ __('ui.technician_dashboard') }}</span>
        <p class="mt-2 max-w-2xl text-zinc-600">{{ __('ui.technician_dashboard_waiting') }}</p>
    </section>
</main>
@endsection
