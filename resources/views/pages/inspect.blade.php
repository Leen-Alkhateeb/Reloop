@extends('layouts.app')
@section('title',__('ui.ai_studio'))
@section('content')
<section class="ai-studio-page mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:py-12">
  <header class="ai-studio-hero mb-7">
    <div class="max-w-3xl">
        <span class="inline-flex items-center gap-2 rounded-full bg-lime-100 px-3 py-1 text-xs font-bold uppercase tracking-[.16em] text-gray-900">
          <span class="h-2 w-2 rounded-full bg-lime-600"></span>{{ __('ui.ai_studio') }}
        </span>
        <h1 class="mt-4 text-3xl font-bold leading-tight tracking-tight text-gray-900 sm:text-4xl lg:text-5xl">{{ __('ui.ai_scan_hero_title') }}</h1>
        <p class="mt-3 max-w-2xl text-base leading-7 text-zinc-600">{{ __('ui.ai_upload_intro') }}</p>
    </div>
    <ol class="mt-6 grid gap-2 border-y border-zinc-200 py-3 text-sm sm:grid-cols-3">
      @foreach([__('ui.ai_step_photos'), __('ui.ai_step_scan'), __('ui.ai_step_review')] as $index => $step)
        <li class="flex items-center gap-2 text-zinc-700">
          <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-[#101c32] font-mono text-xs font-bold text-lime-300">0{{ $index + 1 }}</span>
          <span>{{ $step }}</span>
        </li>
      @endforeach
    </ol>
  </header>

  @if(session('status'))
    <div role="status" class="mt-6 flex items-start gap-3 rounded-2xl border border-lime-300 bg-lime-50 p-4 text-sm text-lime-950">
      <span class="material-symbols-outlined">check_circle</span><p>{{ session('status') }}</p>
    </div>
  @endif
  @if(session('warning'))
    <div role="alert" class="mt-6 flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
      <span class="material-symbols-outlined">warning</span><p>{{ session('warning') }}</p>
    </div>
  @endif

  <div id="scanner" class="mt-8 scroll-mt-24">
    @if(auth()->check() && auth()->user()->role==='user')
      @unless(config('services.ai.enabled'))
        <div class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm leading-6 text-amber-950" role="status">{{ __('ui.ai_temporarily_disabled') }}</div>
      @endunless
      <form id="inspection-form" method="POST" action="{{ route('user.inspections.store') }}" enctype="multipart/form-data" class="grid items-start gap-5 lg:grid-cols-[1.15fr_.85fr]">
        @csrf
        <div class="ai-studio-motion ai-photo-panel overflow-hidden rounded-[1.75rem] border border-zinc-200 bg-white shadow-sm">
          <div class="border-b border-zinc-100 px-5 py-5 sm:px-7">
            <div class="flex items-center justify-between gap-3">
              <div><p class="ai-accent text-xs font-bold uppercase tracking-[.16em]">{{ __('ui.ai_step_photos') }}</p><h2 class="mt-1 text-2xl font-bold text-gray-900">{{ __('ui.ai_upload_title') }}</h2></div>
              <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-lime-100 text-gray-900"><span class="material-symbols-outlined">add_a_photo</span></span>
            </div>
            <p class="mt-2 text-sm leading-6 text-zinc-600">{{ __('ui.ai_photo_guidance') }}</p>
          </div>

          <div class="p-5 sm:p-7">
            @if($errors->any())
              <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <p class="font-bold">{{ __('ui.ai_fix_form_errors') }}</p>
                <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
              </div>
            @endif
            <label id="photo-upload-zone" for="photos" class="group flex min-h-60 cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-zinc-300 bg-zinc-50 px-5 py-8 text-center transition hover:border-lime-500 hover:bg-lime-50 focus-within:ring-4 focus-within:ring-lime-200">
              <span class="grid h-14 w-14 place-items-center rounded-2xl bg-[#101c32] text-lime-300 shadow-sm transition group-hover:-translate-y-0.5"><span class="material-symbols-outlined text-3xl">add_a_photo</span></span>
              <span class="mt-4 text-lg font-bold text-gray-900">{{ __('ui.ai_choose_photos') }}</span>
              <span class="mt-2 text-sm text-zinc-600">{{ __('ui.inspection_photos_help') }}</span>
              <span class="mt-4 inline-flex items-center gap-2 rounded-lg bg-lime-300 px-4 py-2 text-sm font-bold text-[#101c32]">
                <span class="material-symbols-outlined text-lg">upload</span>{{ __('ui.ai_browse_files') }}
              </span>
              <input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required class="sr-only" @disabled(!config('services.ai.enabled'))>
            </label>
            <input id="camera-fallback" type="file" accept="image/jpeg,image/png,image/webp" capture="environment" class="sr-only">
            <div class="mt-3 flex justify-center">
              <button id="camera-open" type="button" class="inline-flex items-center gap-2 rounded-lg border border-zinc-300 bg-white px-4 py-2 text-sm font-bold text-gray-900 transition hover:border-lime-500 hover:bg-lime-50 focus:outline-none focus:ring-4 focus:ring-lime-200 disabled:cursor-not-allowed disabled:opacity-50" @disabled(!config('services.ai.enabled'))>
                <span class="material-symbols-outlined text-lg">photo_camera</span>{{ __('ui.ai_camera_open') }}
              </button>
            </div>
            <p id="photo-feedback" class="mt-3 min-h-5 text-sm text-zinc-600" aria-live="polite">{{ __('ui.ai_no_photos_yet') }}</p>
            <div id="photo-preview" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3" aria-live="polite"></div>
          </div>
        </div>

        <div class="ai-studio-motion overflow-hidden rounded-[1.75rem] border border-zinc-200 bg-white shadow-sm">
          <div class="border-b border-zinc-100 px-5 py-5 sm:px-7">
            <div class="flex items-center justify-between gap-3">
              <div><p class="ai-accent text-xs font-bold uppercase tracking-[.16em]">{{ __('ui.ai_step_details') }}</p><h2 class="mt-1 text-2xl font-bold text-gray-900">{{ __('ui.ai_device_details') }}</h2></div>
              <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl bg-[#101c32] text-lime-300"><span class="material-symbols-outlined">tune</span></span>
            </div>
            <p class="mt-2 text-sm leading-6 text-zinc-600">{{ __('ui.ai_details_optional') }}</p>
          </div>

          <div class="space-y-4 p-5 sm:p-7">
            <label class="block text-sm font-semibold text-gray-800">{{ __('ui.inspection_title') }}
              <input name="title" value="{{ old('title') }}" required maxlength="255" class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-gray-900 focus:border-lime-500 focus:ring-lime-500">
            </label>
            <label class="block text-sm font-semibold text-gray-800">{{ __('ui.category') }}
              <select name="category_id" required class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-gray-900 focus:border-lime-500 focus:ring-lime-500">
                <option value="">{{ __('ui.select_category') }}</option>
                @foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->localized_name }}</option>@endforeach
              </select>
            </label>
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="block text-sm font-semibold text-gray-800">{{ __('ui.device_type') }}
                <input name="device_type" value="{{ old('device_type') }}" maxlength="100" class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-gray-900 focus:border-lime-500 focus:ring-lime-500">
              </label>
              <label class="block text-sm font-semibold text-gray-800">{{ __('ui.brand') }}
                <input name="brand" value="{{ old('brand') }}" maxlength="100" class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-gray-900 focus:border-lime-500 focus:ring-lime-500">
              </label>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
              <label class="block text-sm font-semibold text-gray-800">{{ __('ui.model') }}
                <input name="model" value="{{ old('model') }}" maxlength="100" class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-gray-900 focus:border-lime-500 focus:ring-lime-500">
              </label>
              <label class="block text-sm font-semibold text-gray-800">{{ __('ui.drop_off_hub') }}
                <select name="collection_point_id" class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-gray-900 focus:border-lime-500 focus:ring-lime-500">
                  <option value="">{{ __('ui.not_selected') }}</option>
                  @foreach($hubs as $hub)<option value="{{ $hub->id }}" @selected(old('collection_point_id', $selectedHubId ?? null) == $hub->id)>{{ $hub->name }} - {{ $hub->city }}</option>@endforeach
                </select>
              </label>
            </div>
            <label class="block text-sm font-semibold text-gray-800">{{ __('ui.description') }}
              <textarea name="description" rows="3" maxlength="4000" class="mt-1.5 w-full rounded-xl border border-zinc-300 bg-white px-3.5 py-3 text-gray-900 focus:border-lime-500 focus:ring-lime-500">{{ old('description') }}</textarea>
            </label>
            <div class="rounded-xl bg-zinc-50 p-3 text-xs leading-5 text-zinc-600">
              <span class="material-symbols-outlined me-1 align-middle text-base text-lime-700">lock</span>{{ __('ui.ai_privacy_note') }}
            </div>
            <button id="submit-scan" type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#101c32] px-5 py-3.5 font-bold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800 focus:outline-none focus:ring-4 focus:ring-lime-300 disabled:cursor-not-allowed disabled:opacity-50" @disabled(!config('services.ai.enabled'))>
              <span id="submit-scan-icon" class="material-symbols-outlined text-lime-300">document_scanner</span><span id="submit-scan-label">{{ config('services.ai.enabled') ? __('ui.submit_inspection') : __('ui.ai_temporarily_disabled') }}</span>
            </button>
            <div id="scan-progress" class="hidden rounded-2xl border border-lime-300 bg-lime-50 p-4 text-gray-900" role="status" aria-live="polite" aria-atomic="true">
              <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-[#101c32] text-lime-300"><span class="material-symbols-outlined animate-spin motion-reduce:animate-none">progress_activity</span></span>
                <div class="min-w-0"><p id="scan-progress-title" class="font-bold">{{ __('ui.ai_progress_start') }}</p><p id="scan-progress-detail" class="mt-1 text-sm text-gray-700">{{ __('ui.ai_progress_wait') }}</p></div>
              </div>
              <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-lime-200"><div class="scan-progress-bar h-full w-2/5 rounded-full bg-lime-600"></div></div>
              <p class="mt-3 text-xs text-gray-700">{{ __('ui.ai_progress_patient') }}</p>
            </div>
          </div>
        </div>
      </form>
      <dialog id="camera-dialog" class="w-[min(92vw,36rem)] rounded-2xl border border-zinc-200 bg-white p-0 text-gray-900 shadow-2xl backdrop:bg-slate-950/60">
        <div class="p-4 sm:p-5">
          <div class="mb-3 flex items-center justify-between gap-3"><h2 class="font-bold">{{ __('ui.ai_camera_open') }}</h2><button type="button" id="camera-close" class="grid h-9 w-9 place-items-center rounded-lg border border-zinc-200 text-gray-700 hover:bg-zinc-50" aria-label="{{ __('ui.ai_camera_close') }}"><span class="material-symbols-outlined">close</span></button></div>
          <video id="camera-video" class="max-h-[65vh] w-full rounded-xl bg-gray-950 object-contain" autoplay playsinline></video>
          <div class="mt-4 flex justify-end"><button type="button" id="camera-capture" class="inline-flex items-center gap-2 rounded-xl bg-[#101c32] px-4 py-2.5 font-bold text-white transition hover:bg-slate-800"><span class="material-symbols-outlined text-lime-300">photo_camera</span>{{ __('ui.ai_camera_capture') }}</button></div>
        </div>
      </dialog>
    @elseif(!auth()->check())
      <div class="overflow-hidden rounded-[1.75rem] border border-zinc-200 bg-white shadow-sm">
        <div class="grid gap-6 p-6 sm:p-9 lg:grid-cols-[1fr_auto] lg:items-center">
          <div><span class="inline-flex rounded-full bg-lime-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-gray-900">{{ __('ui.ai_step_photos') }}</span><h2 class="mt-3 text-2xl font-bold text-gray-900 sm:text-3xl">{{ __('ui.sign_in_to_scan') }}</h2><p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-600">{{ __('ui.ai_guest_description') }}</p></div>
          <div class="flex flex-wrap gap-3">
            <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#101c32] px-5 py-3 font-bold text-white transition hover:-translate-y-0.5 hover:bg-slate-800"><span class="material-symbols-outlined">login</span>{{ __('ui.login') }}</a>
            <a href="{{ route('register') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-zinc-300 px-5 py-3 font-bold text-gray-900 transition hover:border-lime-500 hover:bg-lime-50"><span class="material-symbols-outlined">person_add</span>{{ __('ui.get_started') }}</a>
          </div>
        </div>
      </dialog>
    @endif
  </div>

  @if(auth()->check() && auth()->user()->role==='user')
    <section class="mt-12" aria-labelledby="inspection-history-title">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div><p class="ai-accent text-xs font-bold uppercase tracking-[.16em]">{{ __('ui.ai_recent_scans') }}</p><h2 id="inspection-history-title" class="mt-1 text-2xl font-bold text-gray-900">{{ __('ui.inspection_history') }}</h2></div>
        <a href="{{ route('user.inspections') }}" class="inline-flex items-center gap-1 text-sm font-bold text-gray-900 hover:text-lime-700">{{ __('ui.view_all') }}<span class="material-symbols-outlined">arrow_forward</span></a>
      </div>
      @if($history->count())
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" data-lazy-list="inspection-history" aria-busy="false">
          @foreach($history as $item)
            <article class="ai-studio-motion rounded-2xl border border-zinc-200 bg-white p-5 transition hover:border-lime-400 hover:shadow-lg">
              <a href="{{ route('user.inspections.show',$item) }}" class="group block rounded-lg focus:outline-none focus:ring-4 focus:ring-lime-200">
                <div class="flex items-start justify-between gap-3"><span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700">{{ __('ui.inspection_status_'.$item->status) }}</span><span class="material-symbols-outlined text-zinc-400 transition group-hover:text-lime-700">arrow_outward</span></div>
                <h3 class="mt-4 font-bold text-gray-900">{{ $item->title }}</h3>
                <p class="mt-1 text-sm text-zinc-500">{{ $item->device_type ?: __('ui.pending_review') }} · {{ $item->created_at->diffForHumans() }}</p>
                @if($item->status === 'approved' && $item->dropoff_deadline)<p class="mt-3 rounded-xl bg-lime-50 px-3 py-2 text-xs font-semibold text-[#1b3326]">{{ __('ui.inspection_dropoff_deadline') }}: {{ $item->dropoff_deadline->locale(app()->getLocale())->translatedFormat('j M Y · H:i') }}</p>@endif
                <p class="mt-3 text-xs font-semibold text-lime-800">{{ __('ui.inspection_open_details') }} <span aria-hidden="true">→</span></p>
              </a>
              @if($item->canBeDeletedByOwner())
                <div class="mt-4 flex justify-end"><button type="button" data-inspection-delete-open data-action="{{ route('user.inspections.destroy',$item) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-red-200 bg-white px-3 py-2 text-sm font-bold text-red-700 transition hover:border-red-300 hover:bg-red-50"><span class="material-symbols-outlined text-lg" aria-hidden="true">delete</span>{{ __('ui.inspection_delete') }}</button></div>
              @endif
            </article>
          @endforeach
        </div>
        <div class="mt-5" data-lazy-pagination="inspection-history">{{ $history->links() }}</div>
      @else
        <div class="mt-4 rounded-2xl border border-dashed border-zinc-300 bg-white px-6 py-10 text-center">
          <span class="material-symbols-outlined text-3xl text-zinc-400">document_scanner</span><p class="mt-2 font-semibold text-gray-900">{{ __('ui.no_inspections') }}</p><p class="mt-1 text-sm text-zinc-500">{{ __('ui.ai_empty_history') }}</p>
        </div>
      @endif
    </section>
  @endif

</section>

@if(auth()->check() && auth()->user()->role==='user')
@include('components.inspection-delete-confirmation')
@push('scripts')
<script>
(() => {
  const form = document.getElementById('inspection-form');
  const input = document.getElementById('photos');
  const cameraFallback = document.getElementById('camera-fallback');
  const preview = document.getElementById('photo-preview');
  const feedback = document.getElementById('photo-feedback');
  if (!form || !input || !preview || !feedback) return;

  const copy = {
    count: @json(__('ui.ai_selected_photos', ['count' => '__COUNT__'])),
    none: @json(__('ui.ai_no_photos_yet')),
    invalid: @json(__('ui.ai_invalid_photos')),
    limit: @json(__('ui.ai_photo_limit')),
    remove: @json(__('ui.ai_remove_photo')),
    replace: @json(__('ui.ai_replace_photo')),
    moveUp: @json(__('ui.ai_move_photo_up')),
    moveDown: @json(__('ui.ai_move_photo_down')),
    starting: @json(__('ui.ai_progress_start')),
    analyzing: @json(__('ui.ai_progress_analyzing')),
    saving: @json(__('ui.ai_progress_saving')),
    detail: @json(__('ui.ai_progress_wait')),
    submit: @json(__('ui.submit_inspection')),
    submitting: @json(__('ui.ai_scanning')),
    noFiles: @json(__('ui.ai_select_at_least_one_photo')),
    cameraUnavailable: @json(__('ui.ai_camera_unavailable')),
    resizeFailed: @json(__('ui.ai_image_resize_unavailable'))
  };
  const maxFiles = 6;
  const maxFileSize = 5 * 1024 * 1024;
  let selectedFiles = [];
  let progressTimer = null;
  let objectUrls = [];
  let replaceIndex = null;
  let cameraStream = null;

  function syncInput() {
    const transfer = new DataTransfer();
    selectedFiles.forEach(file => transfer.items.add(file));
    input.files = transfer.files;
  }

  function renderPreviews() {
    objectUrls.forEach(url => URL.revokeObjectURL(url));
    objectUrls = [];
    preview.replaceChildren();

    selectedFiles.forEach((file, index) => {
      const card = document.createElement('article');
      card.className = 'overflow-hidden rounded-xl border border-zinc-200 bg-white';
      const image = document.createElement('img');
      image.className = 'h-32 w-full object-cover sm:h-36';
      image.alt = '';
      image.src = URL.createObjectURL(file);
      objectUrls.push(image.src);
      const info = document.createElement('div');
      info.className = 'p-2.5';
      const name = document.createElement('p');
      name.className = 'truncate text-xs font-semibold text-gray-800';
      name.textContent = file.name;
      const size = document.createElement('p');
      size.className = 'mt-1 text-[11px] text-zinc-500';
      size.textContent = `${(file.size / (1024 * 1024)).toFixed(2)} MB`;
      const controls = document.createElement('div');
      controls.className = 'mt-2 flex items-center justify-between gap-1';

      const moveButton = (direction, label, icon, disabled) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.dataset.move = direction;
        button.dataset.index = String(index);
        button.setAttribute('aria-label', label);
        button.title = label;
        button.disabled = disabled;
        button.className = 'grid h-9 w-9 place-items-center rounded-lg border border-zinc-200 text-gray-700 transition hover:border-lime-500 hover:bg-lime-50 focus:outline-none focus:ring-2 focus:ring-lime-400 disabled:cursor-not-allowed disabled:opacity-35';
        const iconElement = document.createElement('span');
        iconElement.className = 'material-symbols-outlined text-lg';
        iconElement.textContent = icon;
        button.append(iconElement);
        return button;
      };

      const actions = document.createElement('div');
      actions.className = 'flex items-center gap-1';
      actions.append(moveButton('up', copy.moveUp, 'arrow_upward', index === 0));
      actions.append(moveButton('down', copy.moveDown, 'arrow_downward', index === selectedFiles.length - 1));
      const replace = document.createElement('button');
      replace.type = 'button';
      replace.dataset.replace = String(index);
      replace.setAttribute('aria-label', copy.replace);
      replace.title = copy.replace;
      replace.className = 'grid h-8 w-8 place-items-center rounded-lg border border-zinc-200 text-gray-700 transition hover:border-lime-500 hover:bg-lime-50 focus:outline-none focus:ring-2 focus:ring-lime-400';
      const replaceIcon = document.createElement('span');
      replaceIcon.className = 'material-symbols-outlined text-lg';
      replaceIcon.textContent = 'swap_horiz';
      replace.append(replaceIcon);
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.dataset.remove = String(index);
      remove.setAttribute('aria-label', copy.remove);
      remove.title = copy.remove;
      remove.className = 'grid h-8 w-8 place-items-center rounded-lg border border-red-200 text-red-700 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300';
      const removeIcon = document.createElement('span');
      removeIcon.className = 'material-symbols-outlined text-lg';
      removeIcon.textContent = 'delete';
      remove.append(removeIcon);
      controls.append(actions, replace, remove);
      info.append(name, size, controls);
      card.append(image, info);
      preview.append(card);
    });

    feedback.textContent = selectedFiles.length
      ? copy.count.replace('__COUNT__', String(selectedFiles.length))
      : copy.none;
    syncInput();
  }

  function isValidImage(file) {
    return ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)
      && file.size > 0
      && file.size <= maxFileSize;
  }

  function addFiles(incoming) {
    let invalid = false;
    let limitReached = false;
    incoming.forEach(file => {
      if (!isValidImage(file)) {
        invalid = true;
        return;
      }
      const duplicate = selectedFiles.some(existing =>
        existing.name === file.name && existing.size === file.size && existing.lastModified === file.lastModified
      );
      if (duplicate) return;
      if (selectedFiles.length >= maxFiles) {
        limitReached = true;
        return;
      }
      selectedFiles.push(file);
    });
    syncInput();
    renderPreviews();
    if (invalid) feedback.textContent = copy.invalid;
    else if (limitReached) feedback.textContent = copy.limit;
  }

  input.addEventListener('click', () => {
    const isReplacePicker = input.dataset.replacePicker === 'true';
    input.dataset.replacePicker = '';
    if (!isReplacePicker) replaceIndex = null;
  });

  input.addEventListener('cancel', () => {
    replaceIndex = null;
    input.multiple = true;
  });

  input.addEventListener('change', () => {
    const incoming = Array.from(input.files || []);
    if (replaceIndex !== null) {
      const index = replaceIndex;
      replaceIndex = null;
      input.multiple = true;
      const file = incoming[0];
      if (!file) return;
      if (!isValidImage(file)) {
        feedback.textContent = copy.invalid;
        return;
      }
      selectedFiles[index] = file;
      renderPreviews();
      return;
    }
    addFiles(incoming);
  });

  cameraFallback?.addEventListener('change', () => {
    addFiles(Array.from(cameraFallback.files || []));
    cameraFallback.value = '';
  });

  const uploadZone = document.getElementById('photo-upload-zone');
  uploadZone?.addEventListener('dragover', event => {
    event.preventDefault();
    uploadZone.classList.add('border-lime-500', 'bg-lime-50');
  });
  uploadZone?.addEventListener('dragleave', () => {
    uploadZone.classList.remove('border-lime-500', 'bg-lime-50');
  });
  uploadZone?.addEventListener('drop', event => {
    event.preventDefault();
    uploadZone.classList.remove('border-lime-500', 'bg-lime-50');
    addFiles(Array.from(event.dataTransfer?.files || []));
  });

  preview.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    if (button.dataset.remove !== undefined) {
      selectedFiles.splice(Number(button.dataset.remove), 1);
    } else if (button.dataset.replace !== undefined) {
      replaceIndex = Number(button.dataset.replace);
      input.value = '';
      input.multiple = false;
      input.dataset.replacePicker = 'true';
      input.click();
      return;
    } else if (button.dataset.move) {
      const index = Number(button.dataset.index);
      const next = button.dataset.move === 'up' ? index - 1 : index + 1;
      if (next < 0 || next >= selectedFiles.length) return;
      [selectedFiles[index], selectedFiles[next]] = [selectedFiles[next], selectedFiles[index]];
    } else {
      return;
    }
    renderPreviews();
  });

  const cameraDialog = document.getElementById('camera-dialog');
  const cameraVideo = document.getElementById('camera-video');
  const closeCamera = () => {
    cameraStream?.getTracks().forEach(track => track.stop());
    cameraStream = null;
    if (cameraVideo) cameraVideo.srcObject = null;
  };
  document.getElementById('camera-open')?.addEventListener('click', async () => {
    if (!navigator.mediaDevices?.getUserMedia || !cameraDialog || !cameraVideo) {
      cameraFallback?.click();
      if (!cameraFallback) feedback.textContent = copy.cameraUnavailable;
      return;
    }
    try {
      cameraStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
      cameraVideo.srcObject = cameraStream;
      cameraDialog.showModal();
    } catch {
      closeCamera();
      cameraFallback?.click();
      if (!cameraFallback) feedback.textContent = copy.cameraUnavailable;
    }
  });
  document.getElementById('camera-close')?.addEventListener('click', () => cameraDialog?.close());
  cameraDialog?.addEventListener('close', closeCamera);
  document.getElementById('camera-capture')?.addEventListener('click', async () => {
    if (!cameraVideo?.videoWidth || !cameraVideo.videoHeight) return;
    const scale = Math.min(1, 1024 / Math.max(cameraVideo.videoWidth, cameraVideo.videoHeight));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(cameraVideo.videoWidth * scale);
    canvas.height = Math.round(cameraVideo.videoHeight * scale);
    canvas.getContext('2d')?.drawImage(cameraVideo, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.84));
    if (!blob || blob.size > maxFileSize) {
      feedback.textContent = copy.resizeFailed;
      return;
    }
    addFiles([new File([blob], `camera-${Date.now()}.jpg`, { type: 'image/jpeg', lastModified: Date.now() })]);
    cameraDialog?.close();
  });

  const resizeForAnalysis = async file => {
    const bitmap = await createImageBitmap(file);
    try {
      const longestSide = Math.max(bitmap.width, bitmap.height);
      if (longestSide <= 1024) return file;
      const scale = 1024 / longestSide;
      const canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(bitmap.width * scale));
      canvas.height = Math.max(1, Math.round(bitmap.height * scale));
      canvas.getContext('2d', { alpha: false })?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      for (const quality of [0.84, 0.72, 0.6]) {
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (blob && blob.size <= maxFileSize) {
          const name = `${file.name.replace(/\.[^.]+$/, '')}.jpg`;
          return new File([blob], name, { type: 'image/jpeg', lastModified: file.lastModified });
        }
      }
      throw new Error(copy.resizeFailed);
    } finally {
      bitmap.close?.();
    }
  };

  form.addEventListener('submit', async event => {
    event.preventDefault();
    syncInput();
    if (selectedFiles.length === 0) {
      event.preventDefault();
      feedback.textContent = copy.noFiles;
      input.focus();
      return;
    }

    const submit = document.getElementById('submit-scan');
    const submitLabel = document.getElementById('submit-scan-label');
    const progress = document.getElementById('scan-progress');
    const progressTitle = document.getElementById('scan-progress-title');
    if (!submit || !submitLabel || !progress || !progressTitle) return;
    submit.disabled = true;
    submitLabel.textContent = copy.submitting;
    progress.classList.remove('hidden');
    progress.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'nearest' });
    const stages = [copy.starting, copy.analyzing, copy.saving];
    let stage = 0;
    progressTitle.textContent = stages[stage];
    progressTimer = window.setInterval(() => {
      stage = Math.min(stage + 1, stages.length - 1);
      progressTitle.textContent = stages[stage];
    }, 5000);
    try {
      selectedFiles = await Promise.all(selectedFiles.map(resizeForAnalysis));
      if (selectedFiles.some(file => file.size > maxFileSize)) throw new Error(copy.resizeFailed);
      renderPreviews();
      HTMLFormElement.prototype.submit.call(form);
    } catch {
      if (progressTimer) window.clearInterval(progressTimer);
      progress.classList.add('hidden');
      submit.disabled = false;
      submitLabel.textContent = copy.submit;
      feedback.textContent = copy.resizeFailed;
    }
  });

  window.addEventListener('pagehide', () => {
    if (progressTimer) window.clearInterval(progressTimer);
    closeCamera();
    objectUrls.forEach(url => URL.revokeObjectURL(url));
  });
})();
</script>
@endpush
@endif
@endsection
@push('head')
<style>
  .ai-accent { color: #4d7c0f; }
  .scan-progress-bar { animation: ai-scan-progress 1.4s ease-in-out infinite alternate; transform-origin: left center; }
  @keyframes ai-scan-progress { from { transform: translateX(-45%); } to { transform: translateX(165%); } }
  html[data-theme="dark"] .ai-accent { color: #bef264; }
  @media (prefers-reduced-motion: reduce) {
    .ai-studio-motion, .scan-progress-bar { animation: none !important; transition: none !important; transform: none !important; }
  }
</style>
@endpush
