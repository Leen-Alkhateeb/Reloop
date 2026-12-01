@extends('layouts.app')
@section('title', __('ui.drop_off_hubs'))
@section('content')
<section class="mx-auto max-w-7xl px-4 py-10 lg:px-6 lg:py-14">
    <div class="max-w-3xl">
        <span class="section-kicker">{{ __('ui.drop_off_network') }}</span>
        <h1 class="mt-2 text-4xl font-bold tracking-tight">{{ __('ui.drop_off_hubs') }}</h1>
    </div>

    <div class="mt-7 flex flex-col gap-3 rounded-2xl border border-zinc-200 bg-white p-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="grid flex-1 gap-3 sm:grid-cols-[minmax(0,1fr)_13rem_auto]">
            <label class="block text-sm font-semibold">{{ __('ui.search_hubs') }}<input id="hub-address-search" type="search" class="mt-1 w-full" data-hub-search placeholder="{{ __('ui.search_hubs_placeholder') }}"></label>
            <label class="block text-sm font-semibold">City<select class="mt-1 w-full" data-hub-city-filter><option value="">All cities</option></select></label>
            <label class="flex items-center gap-2 self-end rounded-xl border border-zinc-200 px-3 py-3 text-sm font-semibold"><input type="checkbox" data-hub-open-filter>Open now</label>
        </div>
        <div class="flex rounded-xl border border-zinc-200 bg-zinc-50 p-1" role="group" aria-label="Location view">
            <button type="button" class="hub-view-toggle is-active" aria-pressed="true" data-hub-view="list">List</button>
            <button type="button" class="hub-view-toggle" aria-pressed="false" data-hub-view="map">Map</button>
        </div>
    </div>

    <section class="hub-map-panel mt-8 hidden rounded-3xl border border-zinc-200 bg-white p-4 shadow-sm sm:p-6" aria-labelledby="hub-map-heading" data-hub-map-panel-view
             data-hub-map-panel
             data-location-denied="{{ __('ui.location_permission_denied') }}"
             data-location-unavailable="{{ __('ui.location_unavailable') }}"
             data-location-timeout="{{ __('ui.location_timeout') }}"
             data-location-not-supported="{{ __('ui.location_not_supported') }}"
             data-location-sorted="{{ __('ui.location_sorted_by_distance') }}"
             data-location-no-hubs="{{ __('ui.location_found_no_verified_hubs') }}"
             data-location-pending="{{ __('ui.location_request_pending') }}"
             data-location-marker="{{ __('ui.current_location_marker') }}"
             data-map-unavailable="{{ __('ui.hub_map_unavailable') }}"
             data-distance-template="{{ __('ui.distance_away', ['distance' => '__DISTANCE__']) }}">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 id="hub-map-heading" class="text-xl font-bold">{{ __('ui.verified_hub') }}</h2>
                @if($mapHubs->isNotEmpty())
                    <p class="mt-1 text-sm text-zinc-600">{{ __('ui.verified_hubs_map_intro') }}</p>
                @endif
            </div>
            <button type="button" class="hub-location-button" data-use-my-location>
                <span class="material-symbols-outlined" aria-hidden="true">my_location</span>
                {{ __('ui.use_my_location') }}
            </button>
        </div>
        <p class="mt-2 text-xs text-zinc-500">{{ __('ui.location_privacy_note') }}</p>

        <div class="hub-map mt-5" data-hub-map role="region" data-hubs="{{ $mapHubsData }}"
             aria-label="{{ __('ui.verified_hub') }}"></div>
        @if($mapHubs->isEmpty())
            <div class="hub-map-empty mt-3" role="status">
                <span class="material-symbols-outlined" aria-hidden="true">location_searching</span>
                <p>{{ __('ui.no_verified_hub_coordinates') }}</p>
            </div>
        @endif
        <p class="hub-location-status mt-3 text-sm text-zinc-600" data-hub-location-status role="status" aria-live="polite"></p>
    </section>

    @if($hubs->count())
        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-hub-list data-hub-list-panel>
            @foreach($hubs as $hub)
                @php($hasVerifiedCoordinates = !$hub->is_demo && $hub->is_verified && $hub->latitude !== null && $hub->longitude !== null)
                @php($destination = $hasVerifiedCoordinates ? $hub->latitude.','.$hub->longitude : $hub->address.', '.$hub->city.', Jordan')
                @php($mapUrl = $hasVerifiedCoordinates
                    ? 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($destination)
                    : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($destination))
                <article class="hub-card rounded-2xl border border-zinc-200 bg-white p-5 sm:p-6" data-hub-card="{{ $hub->id }}" data-hub-city="{{ $hub->city }}" data-hub-hours="{{ $hub->working_hours }}" tabindex="-1"
                         @if($hasVerifiedCoordinates) data-latitude="{{ $hub->latitude }}" data-longitude="{{ $hub->longitude }}" @endif>
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-lime-100 text-lime-800">
                            <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
                        </span>
                        @if($hub->is_demo)
                            <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">{{ __('ui.development_demo') }}</span>
                        @elseif($hub->is_verified)
                            <span class="rounded-full bg-lime-100 px-3 py-1 text-xs font-bold text-lime-900">{{ __('ui.verified_hub') }}</span>
                        @endif
                    </div>
                    <span class="hub-nearest-label mt-3 hidden" data-hub-nearest>{{ __('ui.nearest_hub') }}</span>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2"><h2 class="text-xl font-bold">{{ $hub->name }}</h2><span class="hub-open-badge" data-hub-open-status>Checking hours</span></div>
                    <p class="mt-2 break-words text-sm leading-6 text-zinc-600">{{ $hub->address }}<br>{{ $hub->city }}, Jordan</p>

                    <dl class="mt-4 space-y-3 text-sm">
                        <div>
                            <dt class="font-semibold">{{ __('ui.opening_hours') }}</dt>
                            <dd class="mt-0.5 text-zinc-600">{{ $hub->working_hours ?: __('ui.contact_for_hours') }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold">{{ __('ui.phone') }}</dt>
                            <dd class="mt-0.5 text-zinc-600">@if($hub->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $hub->phone) }}" class="underline decoration-zinc-300 underline-offset-2">{{ $hub->phone }}</a>@else{{ __('ui.not_listed') }}@endif</dd>
                        </div>
                        @if($hasVerifiedCoordinates)
                            <div>
                                <dt class="font-semibold">{{ __('ui.verified_hub') }}</dt>
                                <dd class="mt-0.5 break-all font-mono text-xs text-zinc-600">{{ $hub->latitude }}, {{ $hub->longitude }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="mt-5 flex flex-wrap gap-2">
                        <a class="hub-directions-link" href="{{ route('inspect', ['hub' => $hub->id]) }}#inspection-form">Use this center</a>
                        @if($hasVerifiedCoordinates)
                            <button type="button" class="hub-map-select" data-hub-select="{{ $hub->id }}">{{ __('ui.show_on_map') }}</button>
                        @endif
                        <a class="hub-directions-link" href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer">
                            {{ $hasVerifiedCoordinates ? __('ui.get_directions') : __('ui.open_address_map') }}
                        </a>
                    </div>
                    @if($hasVerifiedCoordinates)
                        <p class="mt-3 text-xs text-zinc-600" data-hub-distance aria-live="polite"></p>
                    @endif
                </article>
            @endforeach
        </div>
        <p class="mt-4 hidden rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-sm text-zinc-600" data-hub-search-empty role="status">{{ __('ui.no_hubs_match_search') }}</p>
    @else
        <div class="mt-8 rounded-2xl border border-dashed border-zinc-300 p-8 text-center text-zinc-600">
            {{ __('ui.no_active_hubs') }}
        </div>
    @endif
</section>
@endsection
