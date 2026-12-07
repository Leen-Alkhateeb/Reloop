@extends('layouts.app')
@section('title', __('ui.my_inspections'))
@section('content')
<section class="mx-auto max-w-7xl px-4 py-12">
  <span class="section-kicker">{{ __('ui.ai_studio') }}</span>
  <h1 class="mt-2 text-4xl font-bold">{{ __('ui.my_inspections') }}</h1>
  @if(session('status'))<p role="status" class="mt-4 rounded-xl border border-lime-300 bg-lime-50 p-4 text-sm text-lime-950">{{ session('status') }}</p>@endif
  @if($items->count())
    <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-lazy-list="user-inspections" aria-busy="false">
      @foreach($items as $item)
        <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm transition hover:border-lime-400 hover:shadow-lg">
          <a href="{{ route('user.inspections.show', $item) }}" class="group block rounded-lg focus:outline-none focus:ring-4 focus:ring-lime-200">
            <div class="flex items-center justify-between gap-3">
              <span class="rounded-full {{ $item->status === 'approved' ? 'bg-lime-100 text-lime-900' : 'bg-zinc-100 text-zinc-700' }} px-3 py-1 text-xs font-semibold">{{ __('ui.inspection_status_'.$item->status) }}</span>
              <span class="font-mono text-xs text-zinc-400">#{{ $item->id }}</span>
            </div>
            <h2 class="mt-4 font-bold text-gray-900">{{ $item->title }}</h2>
            <p class="mt-2 text-sm text-zinc-500">{{ $item->device_type ?: __('ui.device_type') }} · {{ $item->created_at->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</p>
            @if($item->status === 'approved' && $item->dropoff_deadline)
              <p class="mt-3 rounded-xl bg-lime-50 px-3 py-2 text-xs font-semibold text-[#1b3326]">{{ __('ui.inspection_dropoff_deadline') }}: {{ $item->dropoff_deadline->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</p>
            @endif
            <span class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-lime-800">{{ __('ui.inspection_open_details') }} <span aria-hidden="true">→</span></span>
          </a>
          @if($item->canBeDeletedByOwner())
            <div class="mt-4 flex justify-end"><button type="button" data-inspection-delete-open data-action="{{ route('user.inspections.destroy', $item) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-bold text-red-700 transition hover:border-red-300 hover:bg-red-50"><span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>{{ __('ui.inspection_delete') }}</button></div>
          @endif
        </article>
      @endforeach
    </div>
    <div class="mt-5" data-lazy-pagination="user-inspections">{{ $items->links() }}</div>
  @else
    <div class="mt-7 rounded-2xl border border-dashed p-10 text-center text-zinc-500">{{ __('ui.no_inspections') }}</div>
  @endif
</section>
@include('components.inspection-delete-confirmation')
@endsection
