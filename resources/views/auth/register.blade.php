@extends('layouts.app')
@section('title',__('ui.get_started'))
@section('content')
<section class="mx-auto max-w-lg px-4 py-10 sm:px-6 sm:py-16">
  <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm sm:p-8">
    <span class="section-kicker">{{ __('ui.join_community') }}</span>
    <h1 class="mt-2 text-3xl font-bold">{{ __('ui.register_title') }}</h1>
    @if ($errors->any())
      <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
      </div>
    @endif
    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
      @csrf
      <label class="block text-sm font-semibold">{{ __('ui.name') }}<input name="name" value="{{ old('name') }}" autocomplete="name" required class="mt-1.5 w-full shadow-sm"></label>
      <label class="block text-sm font-semibold">{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required class="mt-1.5 w-full shadow-sm"></label>
      <label class="block text-sm font-semibold">{{ __('ui.password') }}<input type="password" name="password" autocomplete="new-password" required class="mt-1.5 w-full shadow-sm"></label>
      <label class="block text-sm font-semibold">{{ __('ui.confirm_password') }}<input type="password" name="password_confirmation" autocomplete="new-password" required class="mt-1.5 w-full shadow-sm"></label>
      <button class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('ui.get_started') }}</button>
    </form>
    <a href="{{ route('google.redirect') }}" class="mt-3 flex w-full items-center justify-center rounded-xl border border-zinc-300 px-4 py-3 font-semibold">{{ __('ui.continue_google') }}</a>
    <p class="mt-5 text-center text-sm text-zinc-600">{{ __('ui.already_have_account') }} <a class="font-semibold underline" href="{{ route('login') }}">{{ __('ui.login') }}</a></p>
  </div>
</section>
@endsection