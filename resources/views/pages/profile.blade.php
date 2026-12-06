@extends('layouts.app')
@section('title',__('ui.profile'))
@section('content')
<section class="max-w-3xl mx-auto px-4 py-12"><span class="section-kicker">{{ __('ui.profile') }}</span><h1 class="mt-2 text-4xl font-bold">{{ __('ui.profile_settings') }}</h1>
@if(session('status'))<div class="mt-5 rounded-xl border border-lime-200 bg-lime-50 px-4 py-3 text-sm font-semibold text-lime-800">{{ session('status') }}</div>@endif
@if($errors->any())<div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<div class="mt-7 flex items-center gap-5 rounded-2xl border border-zinc-200 bg-white p-5">
  <div class="grid h-20 w-20 shrink-0 place-items-center overflow-hidden rounded-full bg-gray-900 text-2xl font-bold text-lime-300" data-profile-avatar-preview>
  @if($profile->profile_image_url)<img src="{{ $profile->profile_image_url }}" alt="" decoding="async" class="h-full w-full object-cover" data-profile-avatar-image>@else<img src="" alt="" class="hidden h-full w-full object-cover" data-profile-avatar-image><span data-profile-avatar-initial>{{ strtoupper(mb_substr(auth()->user()->display_name,0,1)) }}</span>@endif
  </div>
  <div><strong class="text-xl">{{ auth()->user()->display_name }}</strong><p class="mt-1 text-sm text-zinc-500">{{ __('ui.level_'.$profile->level) }} {{ __('ui.member') }} · {{ number_format($profile->points_balance) }} {{ __('ui.eco_points') }}</p></div>
</div>
<form method="POST" action="{{ route('user.profile.update') }}" enctype="multipart/form-data" class="mt-7 space-y-5 rounded-2xl border border-zinc-200 bg-white p-6">@csrf @method('PUT')
<label class="block text-sm font-semibold">{{ __('ui.name') }}<input name="name" required value="{{ old('name',$profile->user->name) }}" class="mt-1 w-full rounded-xl border-zinc-300"></label>
<label class="block text-sm font-semibold">{{ __('ui.bio') }}<textarea name="bio" rows="4" class="mt-1 w-full rounded-xl border-zinc-300">{{ old('bio',$profile->bio) }}</textarea></label>
<div class="grid gap-4 sm:grid-cols-2"><label class="text-sm font-semibold">{{ __('ui.phone') }}<input name="phone" value="{{ old('phone',$profile->phone) }}" class="mt-1 w-full rounded-xl border-zinc-300"></label><label class="text-sm font-semibold">{{ __('ui.city') }}<input name="city" value="{{ old('city',$profile->city) }}" class="mt-1 w-full rounded-xl border-zinc-300"></label></div>
<label class="block text-sm font-semibold">{{ __('ui.address') }}<input name="address" value="{{ old('address',$profile->address) }}" class="mt-1 w-full rounded-xl border-zinc-300"></label>
<label class="block min-w-0 text-sm font-semibold">{{ __('ui.profile_photo') }}<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="profile-photo-input mt-2 block w-full min-w-0" data-profile-photo-input></label>
<label class="flex items-start gap-3 rounded-xl border border-zinc-200 p-4 text-sm"><input type="checkbox" name="share_purchase_activity" value="1" @checked(old('share_purchase_activity',$profile->share_purchase_activity)) class="mt-0.5 rounded"><span>{{ __('ui.purchase_activity') }}<small class="mt-1 block text-zinc-500">{{ __('ui.purchase_activity_privacy') }}</small></span></label>
<button class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('ui.save_profile') }}</button></form></section>@endsection
