@extends('layouts.app')
@section('title',__('ui.inspection_details').' '.$submission->id)
@section('content')
@php
    $analysis = $submission->aiAnalysis;
    $dropoffExpired = $submission->dropoff_deadline && now()->greaterThan($submission->dropoff_deadline);
    $isAdmin = auth()->user()->isAdmin();
    $specifications = $submission->specifications ? json_decode($submission->specifications, true) : null;
    if (!is_array($specifications)) $specifications = $submission->specifications;
@endphp
<section class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-12">
  <a href="{{ route('inspect') }}" class="inline-flex items-center gap-2 text-sm font-bold text-gray-700 transition hover:text-lime-700"><span class="material-symbols-outlined">arrow_back</span>{{ __('ui.ai_studio') }}</a>
  <div class="mt-5 flex flex-wrap items-start justify-between gap-4">
    <div><span class="inline-flex items-center gap-2 rounded-full bg-lime-100 px-3 py-1 text-xs font-bold text-gray-900"><span class="h-2 w-2 rounded-full bg-lime-600"></span>{{ __('ui.inspection_status_'.$submission->status) }}</span><h1 class="mt-3 text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">{{ $submission->title }}</h1><p class="mt-2 text-sm text-zinc-600">{{ __('ui.inspection_details') }} · {{ $submission->created_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</p></div>
    <div class="flex flex-wrap items-center gap-3">
      @if(!$isAdmin && $submission->user_id === auth()->id() && $submission->canBeDeletedByOwner())
        <button type="button" data-inspection-delete-open data-action="{{ route('user.inspections.destroy', $submission) }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-red-200 bg-white px-4 font-bold text-red-700 transition hover:border-red-300 hover:bg-red-50"><span class="material-symbols-outlined" aria-hidden="true">delete</span>{{ __('ui.inspection_delete') }}</button>
      @endif
      @if($submission->inspection_time)<div class="rounded-xl border border-zinc-200 bg-white px-4 py-3 text-sm"><span class="text-zinc-500">{{ __('ui.inspection_time') }}</span><p class="mt-1 font-semibold text-gray-900">{{ $submission->inspection_time->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</p></div>@endif
    </div>
  </div>

  @if(session('status'))<div role="status" class="mt-5 rounded-xl border border-lime-300 bg-lime-50 p-4 text-sm text-gray-900">{{ session('status') }}</div>@endif
  @if($submission->status === 'approved' && $submission->reviewed_at)
    <section class="mt-6 rounded-2xl border border-lime-300 bg-lime-50 p-5 sm:p-6" aria-labelledby="inspection-approved-title">
      <div class="flex items-start gap-3"><span class="material-symbols-outlined mt-0.5 text-lime-700" aria-hidden="true">verified</span><div><h2 id="inspection-approved-title" class="text-lg font-bold text-gray-900">{{ __('ui.inspection_approved_title') }}</h2><p class="mt-2 max-w-3xl text-sm leading-6 text-zinc-700">{{ __('ui.inspection_approved_message', ['deadline' => $submission->dropoff_deadline?->locale(app()->getLocale())->translatedFormat('j M Y · H:i') ?? '—']) }}</p></div></div>
      <dl class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-lime-200 bg-white/80 p-3"><dt class="text-xs text-zinc-500">{{ __('ui.inspection_request_id') }}</dt><dd class="mt-1 font-mono font-bold text-gray-900">#{{ $submission->id }}</dd></div>
        <div class="rounded-xl border border-lime-200 bg-white/80 p-3"><dt class="text-xs text-zinc-500">{{ __('ui.inspection_reviewed_at') }}</dt><dd class="mt-1 font-semibold text-gray-900">{{ $submission->reviewed_at->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</dd></div>
        <div class="rounded-xl border border-lime-200 bg-white/80 p-3 sm:col-span-2"><dt class="text-xs text-zinc-500">{{ __('ui.inspection_dropoff_deadline') }}</dt><dd class="mt-1 font-semibold text-gray-900">{{ $submission->dropoff_deadline?->locale(app()->getLocale())->translatedFormat('j M Y · H:i') ?? '—' }}</dd></div>
      </dl>
      @if($submission->collectionPoint)<p class="mt-3 text-sm text-zinc-700"><strong>{{ __('ui.inspection_selected_hub') }}:</strong> {{ $submission->collectionPoint->name }} · {{ $submission->collectionPoint->city }} · {{ $submission->collectionPoint->address }}</p>@else<p class="mt-3 text-sm text-zinc-700">{{ __('ui.inspection_choose_nearest_hub') }}</p>@endif
      @if($dropoffExpired)<p class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950" role="status">{{ __('ui.inspection_dropoff_deadline_expired') }}</p>@else<p class="mt-4 text-sm font-semibold text-zinc-800">{{ __('ui.inspection_dropoff_deadline') }}: {{ $submission->dropoff_deadline?->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</p>@endif
      <div class="mt-5 flex flex-wrap gap-3">@unless($dropoffExpired)<a href="{{ route('locations', $submission->collection_point_id ? ['hub' => $submission->collection_point_id] : []) }}" class="inline-flex items-center gap-2 rounded-xl bg-[#1b3326] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#294a37]"><span class="material-symbols-outlined" aria-hidden="true">location_on</span>{{ __('ui.inspection_find_hub') }}</a>@endunless<a href="{{ route('instant-repair') }}" class="inline-flex items-center gap-2 rounded-xl border border-[#1b3326] bg-white px-4 py-3 text-sm font-bold text-[#1b3326] transition hover:bg-lime-50"><span class="material-symbols-outlined" aria-hidden="true">home_repair_service</span>{{ __('ui.inspection_request_repair') }}</a></div>
      <div class="mt-5 rounded-2xl border border-lime-200 bg-white/80 p-4"><p class="text-sm leading-6 text-zinc-700">{{ __('ui.inspection_services_pitch') }}</p><div class="mt-3 flex flex-wrap gap-3"><a href="{{ route('marketplace') }}" class="text-sm font-bold text-[#1b3326] underline decoration-lime-500 underline-offset-4">{{ __('ui.marketplace') }}</a><a href="{{ route('instant-repair') }}" class="text-sm font-bold text-[#1b3326] underline decoration-lime-500 underline-offset-4">{{ __('ui.inspection_request_repair') }}</a></div></div>
    </section>
  @elseif($submission->status === 'completed' && $submission->points_awarded >= 100)
    <section class="mt-6 rounded-2xl border border-lime-300 bg-lime-50 p-5 sm:p-6" aria-labelledby="inspection-visit-completed-title">
      <div class="flex items-start gap-3"><span class="material-symbols-outlined mt-0.5 text-lime-700" aria-hidden="true">verified</span><div><h2 id="inspection-visit-completed-title" class="text-lg font-bold text-gray-900">{{ __('ui.inspection_visit_completed_title') }}</h2><p class="mt-2 max-w-3xl text-sm leading-6 text-zinc-700">{{ __('ui.inspection_visit_completed_message') }}</p></div></div>
      <a href="{{ route('rewards') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#1b3326] px-4 py-3 text-sm font-bold text-white transition hover:bg-[#294a37]"><span class="material-symbols-outlined" aria-hidden="true">eco</span>+100 {{ __('ui.points') }} · {{ __('ui.eco_wallet') }}</a>
    </section>
  @endif
  @if($submission->ai_error)
    <div role="alert" class="mt-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
      @php($aiErrorKey = 'ui.ai_scan_error_'.$submission->ai_error)
      @unless(config('services.ai.enabled'))<p>{{ __('ui.ai_temporarily_disabled') }}</p>@endunless
      @if(config('services.ai.enabled'))<p class="mt-2">{{ trans()->has($aiErrorKey) ? __($aiErrorKey, ['model' => config('services.ai.provider') === 'gemini' ? config('services.gemini.model') : config('services.huggingface.model')]) : __('ui.ai_scan_failed') }}</p>@endif
      @if(config('services.ai.enabled') && auth()->user()->role==='user' && $submission->user_id===auth()->id())
        <form method="POST" action="{{ route('user.inspections.retry',$submission) }}" class="mt-3">@csrf<button class="inline-flex items-center gap-2 rounded-lg border border-amber-700 px-3 py-2 font-semibold transition hover:bg-amber-100 focus:outline-none focus:ring-4 focus:ring-amber-200"><span class="material-symbols-outlined">refresh</span>{{ __('ui.retry_ai') }}</button></form>
      @endif
    </div>
  @endif

  @if($isAdmin && $submission->aiAnalysis)
    <section class="mt-7 overflow-hidden rounded-[1.75rem] border border-lime-200 bg-white shadow-sm" aria-labelledby="admin-review-title">
      <div class="flex flex-wrap items-center justify-between gap-4 border-b border-zinc-100 bg-gradient-to-r from-lime-50 to-white p-5 sm:p-6">
        <div><p class="text-xs font-bold uppercase tracking-[.16em] text-lime-700">{{ __('admin.review') }}</p><h2 id="admin-review-title" class="mt-1 text-xl font-bold text-[#1b3326]">{{ __('admin.inspection_review_action_title') }} <span class="font-mono text-sm text-zinc-500">#{{ $submission->id }}</span></h2><p class="mt-1 text-sm text-zinc-600">{{ __('admin.inspection_review_action_description') }}</p></div>
        <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-2 text-sm font-semibold text-zinc-700 shadow-sm"><span class="h-2 w-2 rounded-full {{ $submission->status === 'approved' ? 'bg-lime-600' : 'bg-amber-500' }}"></span>{{ __('ui.inspection_status_'.$submission->status) }}</span>
      </div>
      <form method="POST" action="{{ route('admin.inspections.review', $submission) }}" class="grid gap-4 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
        @csrf @method('PATCH')
        <label class="grid content-start gap-1.5 text-sm font-semibold text-zinc-700">{{ __('admin.status') }}<select name="status" class="min-h-12 rounded-xl border-zinc-300 bg-white"><option value="approved" @selected($submission->status === 'approved')>{{ __('ui.inspection_status_approved') }}</option><option value="pending_admin" @selected($submission->status === 'pending_admin')>{{ __('ui.inspection_status_pending_admin') }}</option><option value="rejected" @selected($submission->status === 'rejected')>{{ __('ui.inspection_status_rejected') }}</option></select></label>
        <label class="grid content-start gap-1.5 text-sm font-semibold text-zinc-700">{{ __('ui.device_type') }}<input name="device_type" value="{{ old('device_type', $submission->device_type) }}" class="min-h-12 rounded-xl border-zinc-300"></label>
        <label class="grid content-start gap-1.5 text-sm font-semibold text-zinc-700">{{ __('ui.condition') }}<select name="condition" class="min-h-12 rounded-xl border-zinc-300 bg-white">@foreach(['working','damaged','broken','unknown'] as $condition)<option value="{{ $condition }}" @selected(old('condition', $submission->condition) === $condition)>{{ __('ui.inspection_condition_'.$condition) }}</option>@endforeach</select></label>
        <label class="grid content-start gap-1.5 text-sm font-semibold text-zinc-700">{{ __('admin.brand') }}<input name="brand" value="{{ old('brand', $submission->brand) }}" class="min-h-12 rounded-xl border-zinc-300"></label>
        <label class="grid content-start gap-1.5 text-sm font-semibold text-zinc-700">{{ __('admin.model') }}<input name="model" value="{{ old('model', $submission->model) }}" class="min-h-12 rounded-xl border-zinc-300"></label>
        <label class="grid content-start gap-1.5 text-sm font-semibold text-zinc-700">{{ __('ui.estimated_value') }}<div class="relative"><input type="number" min="0" step="0.01" name="estimated_value" value="{{ old('estimated_value', $submission->estimated_value) }}" class="min-h-12 w-full rounded-xl border-zinc-300 pe-14"><span class="pointer-events-none absolute inset-y-0 end-3 flex items-center text-xs font-bold text-zinc-400">JOD</span></div></label>
        <label class="grid content-start gap-1.5 text-sm font-semibold text-zinc-700 sm:col-span-2 lg:col-span-3">{{ __('admin.review_notes') }}<textarea name="notes" rows="3" class="w-full rounded-xl border-zinc-300">{{ old('notes', $submission->rejection_reason) }}</textarea></label>
        <div class="flex flex-wrap items-center gap-3 sm:col-span-2 lg:col-span-3"><button class="inline-flex min-h-12 min-w-52 items-center justify-center gap-2 rounded-xl bg-[#1b3326] px-6 font-bold text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-[#294a37] focus:outline-none focus:ring-4 focus:ring-lime-200"><span class="material-symbols-outlined" aria-hidden="true">{{ $submission->status === 'approved' ? 'save' : 'verified' }}</span>{{ $submission->status === 'approved' ? __('admin.save_review') : __('admin.approve_inspection') }}</button><span class="text-xs text-zinc-500">{{ __('admin.inspection_review_action_description') }}</span></div>
      </form>
    </section>
  @endif

  <div class="mt-7 grid items-start gap-6 {{ $isAdmin ? 'xl:grid-cols-[.9fr_1.1fr]' : 'lg:grid-cols-1' }}">
    @if($isAdmin)
    <div class="rounded-[1.75rem] border border-zinc-200 bg-white p-4 shadow-sm sm:p-5">
      <div class="mb-4"><p class="text-xs font-bold uppercase tracking-[.16em] text-lime-700">{{ __('admin.inspection_photos') }}</p><p class="mt-1 text-sm text-zinc-500">{{ __('ui.ai_private_images_note') }}</p></div>
      <div class="grid grid-cols-2 gap-3">
        @foreach($submission->images as $image)
          <img src="{{ route('admin.inspection-images.show',$image) }}" alt="{{ __('ui.submitted_device_photo') }}" loading="lazy" decoding="async" class="aspect-square w-full rounded-2xl border border-zinc-200 bg-zinc-100 object-cover">
        @endforeach
      </div>
    </div>
    @endif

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
          <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.estimated_value') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $submission->estimated_value !== null ? number_format($submission->estimated_value,2).' '.__('ui.jod') : __('ui.pending_review') }}</p>@if($analysis && $submission->estimated_value !== null)<p class="mt-1 text-xs text-zinc-500">{{ __('ui.ai_estimated_value_note') }}</p>@endif</div>
          @if($analysis)
            <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.ai_result_confidence') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $analysis->confidence !== null ? number_format($analysis->confidence,0).'%' : __('ui.ai_confidence_not_available') }}</p></div>
            <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.ai_result_review_status') }}</p><p class="mt-1 font-semibold text-gray-900">{{ __('ui.inspection_status_'.$submission->status) }}</p></div>
            <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.ai_suggested_points') }}</p><p class="mt-1 font-semibold text-gray-900">{{ $analysis->suggested_points }}</p></div>
            <div class="rounded-xl bg-zinc-50 p-3"><p class="text-xs text-zinc-500">{{ __('ui.ai_recommendation') }}</p><p class="mt-1 font-semibold text-gray-900">{{ __('ui.ai_recommendation_'.$analysis->recommendation) }}</p></div>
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
            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-950">
              <p class="font-semibold">{{ __('ui.ai_model_caveat') }}</p>
            </div>
          </div>
        @endif
      </div>
    </article>
  </div>
</section>
@if(!$isAdmin && $submission->user_id === auth()->id() && $submission->canBeDeletedByOwner())
  @include('components.inspection-delete-confirmation')
@endif
@endsection
