@extends('layouts.app')
@section('title',__('ui.inspection_details').' '.$submission->id)
@section('content')
@php
    $analysis = $submission->aiAnalysis;
    $specifications = $submission->specifications ? json_decode($submission->specifications, true) : null;
    if (!is_array($specifications)) $specifications = $submission->specifications;
@endphp
<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-12">
  <a href="{{ route('inspect') }}" class="inline-flex items-center gap-2 text-sm font-bold text-gray-700 transition hover:text-lime-700"><span class="material-symbols-outlined">arrow_back</span>{{ __('ui.ai_studio') }}</a>
  <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
    <div><span class="inline-flex items-center gap-2 rounded-full bg-lime-100 px-3 py-1 text-xs font-bold text-gray-900"><span class="h-2 w-2 rounded-full bg-lime-600"></span>{{ __('ui.inspection_status_'.$submission->status) }}</span><h1 class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">{{ $submission->title }}</h1><p class="mt-2 text-sm text-zinc-600">{{ __('ui.inspection_details') }} · {{ $submission->created_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</p></div>
    @if($submission->inspection_time)<div class="rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm"><span class="text-zinc-500">{{ __('ui.inspection_time') }}</span><p class="mt-1 font-semibold text-gray-900">{{ $submission->inspection_time->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</p></div>@endif
  </div>

  @if(session('status'))<div role="status" class="mt-5 rounded-xl border border-lime-300 bg-lime-50 p-4 text-sm text-gray-900">{{ session('status') }}</div>@endif
  @if($submission->ai_error)
    <div role="alert" class="mt-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
      <p>{{ __('ui.ai_saved_for_review') }}</p>
      @php($aiErrorKey = 'ui.ai_scan_error_'.$submission->ai_error)
      <p class="mt-2">{{ trans()->has($aiErrorKey) ? __($aiErrorKey, ['model' => config('services.ai.model')]) : __('ui.ai_scan_failed') }}</p>
      @if(auth()->user()->role==='user' && $submission->user_id===auth()->id())
        <form method="POST" action="{{ route('user.inspections.retry',$submission) }}" class="mt-3">@csrf<button class="inline-flex items-center gap-2 rounded-lg border border-amber-700 px-3 py-2 font-semibold transition hover:bg-amber-100 focus:outline-none focus:ring-4 focus:ring-amber-200"><span class="material-symbols-outlined">refresh</span>{{ __('ui.retry_ai') }}</button></form>
      @endif
    </div>
  @endif

  <div class="mt-7 grid items-start gap-6 lg:grid-cols-[1.05fr_.95fr]">
    <div>
      <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
        @foreach($submission->images as $image)
          <img src="{{ route(auth()->user()->isAdmin()?'admin.inspection-images.show':'user.inspection-images.show',$image) }}" alt="{{ __('ui.submitted_device_photo') }}" loading="lazy" decoding="async" class="aspect-square w-full rounded-2xl border border-zinc-200 bg-zinc-100 object-cover">
        @endforeach
      </div>
          <p class="mt-3 text-xs leading-5 text-zinc-500">{{ __('ui.ai_private_images_note') }}</p>
    </div>

    <article class="overflow-hidden rounded-[1.75rem] border border-zinc-200 bg-white shadow-sm">
      <div class="flex items-start justify-between gap-4 border-b border-zinc-100 p-5 sm:p-6">
        <div><p class="text-xs font-bold uppercase tracking-[.16em] text-lime-700">{{ __('ui.ai_estimate') }}</p><h2 class="mt-1 text-xl font-bold text-gray-900">{{ __('ui.inspection_details') }}</h2></div>
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[#101c32] text-lime-300"><span class="material-symbols-outlined">query_stats</span></span>
      </div>
      <div class="p-5 sm:p-6">
        <div class="grid gap-3 sm:grid-cols-2">
          <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.device_type') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $analysis?->detected_item ?: ($submission->device_type ?: __('ui.pending_review')) }}</p></div>
          <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.brand_model') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $submission->brand ?: '—' }} {{ $submission->model ?: '' }}</p></div>
          <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.condition') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $analysis ? __('ui.inspection_condition_'.$analysis->detected_condition) : ($submission->condition !== 'unknown' ? __('ui.inspection_condition_'.$submission->condition) : __('ui.pending_review')) }}</p></div>
          <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.estimated_value') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $submission->estimated_value !== null ? number_format($submission->estimated_value,2).' '.__('ui.jod') : __('ui.pending_review') }}</p></div>
          @if($analysis)
            <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.ai_result_confidence') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $analysis->confidence !== null ? number_format($analysis->confidence,0).'%' : __('ui.ai_confidence_not_available') }}</p></div>
            <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.ai_result_review_status') }}</p><p class="mt-1 font-semibold text-gray-900">{{ __('ui.inspection_status_'.$submission->status) }}</p></div>
          @endif
        </div>

        @if($specifications)
          <div class="mt-4 rounded-xl border border-zinc-200 p-4">
            <h3 class="font-bold text-gray-900">{{ __('ui.ai_result_specs') }}</h3>
            @if(is_array($specifications))
              <dl class="mt-3 grid gap-2 text-sm sm:grid-cols-2">
                @foreach($specifications as $key => $value)
                  <div class="rounded-lg bg-zinc-50 p-2.5"><dt class="text-xs text-zinc-500">{{ is_string($key) ? str_replace('_', ' ', ucfirst($key)) : __('ui.ai_result_specs') }}</dt><dd class="mt-1 font-medium text-gray-900">{{ is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE) }}</dd></div>
                @endforeach
              </dl>
            @else
              <p class="mt-2 text-sm leading-6 text-zinc-700">{{ $specifications }}</p>
            @endif
          </div>
        @endif

        @if($analysis)
          <div class="mt-4 rounded-2xl border border-lime-300 bg-lime-50 p-4">
            <p class="font-semibold text-gray-900">{{ $analysis->summary ?: __('ui.no_summary_available') }}</p>
            <div class="mt-4 flex flex-wrap items-center gap-x-2 gap-y-1 border-t border-lime-200 pt-3 text-xs text-zinc-700">
              <span class="font-semibold">{{ __('ui.provider') }}:</span><span>{{ $analysis->provider }}</span>
              <span aria-hidden="true">·</span><span class="font-semibold">{{ __('ui.ai_result_model') }}:</span>
              <code class="max-w-full break-all rounded bg-white px-2 py-1 font-mono text-gray-900">{{ $analysis->model }}</code>
            </div>
            <p class="mt-3 text-xs leading-5 text-zinc-600">{{ __('ui.ai_model_caveat') }}</p>
          </div>
        @endif
      </div>
    </article>
  </div>
</section>
@endsection
