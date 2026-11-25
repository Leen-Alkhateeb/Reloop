@extends('layouts.app')
@section('title','About RELOOP')
@section('content')
<section class="max-w-5xl mx-auto px-4 py-16"><span class="section-kicker">{{ __('ui.about_reloop') }}</span><h1 class="mt-3 text-5xl font-bold">{{ __('ui.keep_value_alive') }}</h1><div class="mt-8 grid gap-6 md:grid-cols-2"><article class="rounded-2xl border border-zinc-200 bg-white p-7"><span class="material-symbols-outlined text-lime-600">autorenew</span><h2 class="mt-3 text-xl font-bold">{{ __('ui.circular_by_design') }}</h2><p class="mt-2 leading-7 text-zinc-600">{{ __('ui.about_description') }}</p></article><article class="rounded-2xl border border-zinc-200 bg-white p-7"><span class="material-symbols-outlined text-lime-600">eco</span><h2 class="mt-3 text-xl font-bold">{{ __('ui.rewards_for_impact') }}</h2><p class="mt-2 leading-7 text-zinc-600">{{ __('ui.about_rewards_description') }}</p></article></div></section>
@endsection
