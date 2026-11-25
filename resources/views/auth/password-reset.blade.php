@extends('layouts.app')
@section('title',__('ui.reset_password'))
@section('content')
<section class="max-w-md mx-auto px-4 py-16">
  <div class="rounded-2xl border bg-white p-6">
    <h1 class="text-3xl font-bold">{{ __('ui.reset_password') }}</h1>
    @if ($errors->any())
      <div role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-sm">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
      </div>
    @endif
    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <label class="block text-sm font-semibold">{{ __('ui.email') }}<input type="email" name="email" value="{{ $email }}" autocomplete="email" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
      <label class="block text-sm font-semibold">{{ __('ui.new_password') }}<input type="password" name="password" autocomplete="new-password" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
      <label class="block text-sm font-semibold">{{ __('ui.confirm_password') }}<input type="password" name="password_confirmation" autocomplete="new-password" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
      <button class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('ui.reset_password') }}</button>
    </form>
  </div>
</section>
@endsection
