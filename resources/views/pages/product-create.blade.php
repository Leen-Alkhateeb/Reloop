@extends('layouts.app')
@section('title',__('ui.list_device'))
@section('content')
<section class="max-w-3xl mx-auto px-4 py-12"><span class="section-kicker">{{ __('ui.list_device') }}</span><h1 class="mt-2 text-4xl font-bold">{{ __('ui.list_device') }}</h1>
@if($errors->any())<div class="mt-5 rounded-xl bg-red-50 p-4 text-sm text-red-700">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
<form method="POST" action="{{ route('user.products.store') }}" enctype="multipart/form-data" class="mt-7 space-y-5 rounded-2xl border border-zinc-200 bg-white p-6">@csrf
<label class="block text-sm font-semibold">{{ __('ui.device_name') }}<input name="name" required value="{{ old('name') }}" class="mt-1 w-full rounded-xl border-zinc-300"></label>
<div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-semibold">{{ __('ui.category') }}<select name="category_id" required class="mt-1 w-full rounded-xl border-zinc-300"><option value="">{{ __('ui.select') }}</option>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->localized_name }}</option>@endforeach</select></label><label class="text-sm font-semibold">{{ __('ui.condition') }}<select name="condition" required class="mt-1 w-full rounded-xl border-zinc-300">@foreach(['new','excellent','good','fair','poor'] as $c)<option value="{{ $c }}">{{ __('ui.condition_'.$c) }}</option>@endforeach</select></label></div>
<label class="block text-sm font-semibold">{{ __('ui.price') }} ({{ __('ui.jod') }})<input type="number" name="price" min="0" step="0.01" required value="{{ old('price') }}" class="mt-1 w-full rounded-xl border-zinc-300"></label>
<label class="block text-sm font-semibold">{{ __('ui.description') }}<textarea name="description" rows="5" class="mt-1 w-full rounded-xl border-zinc-300">{{ old('description') }}</textarea></label>
<label class="block text-sm font-semibold">{{ __('ui.inspection_photos_help') }}<input type="file" name="photos[]" multiple required accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full"></label>
<button class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('ui.publish_listing') }}</button></form></section>@endsection
