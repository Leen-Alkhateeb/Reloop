@extends('layouts.app')
@section('title',__('ui.login_title'))
@section('content')
<section class="max-w-md mx-auto px-4 py-16">
  <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm">
    <span class="section-kicker">{{ __('ui.welcome_back') }}</span>
    <h1 class="mt-2 text-3xl font-bold">{{ __('ui.login_title') }}</h1>
    @if (session('status'))
      <div role="status" class="mt-4 rounded-xl border border-lime-200 bg-lime-50 p-3 text-sm text-lime-800">{{ session('status') }}</div>
    @endif
    @if (session('warning'))
      <div role="alert" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">{{ session('warning') }}</div>
    @endif
    @if ($errors->any())
      <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3 text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">@csrf
      <label class="block text-sm font-semibold">{{ __('ui.email') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
      <label class="block text-sm font-semibold">{{ __('ui.password') }}<input type="password" name="password" autocomplete="current-password" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="rounded">{{ __('ui.remember_me') }}</label>
      <button class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('ui.login_title') }}</button>
    </form>
    <a href="{{ route('google.redirect') }}" class="mt-3 flex w-full items-center justify-center rounded-xl border border-zinc-300 px-4 py-3 font-semibold">{{ __('ui.continue_google') }}</a>
    <div class="mt-5 flex justify-between text-sm"><a class="underline" href="{{ route('password.request') }}">{{ __('ui.forgot_password') }}</a><a class="underline" href="{{ route('register') }}">{{ __('ui.create_account') }}</a></div>
  </div>
</section>
@endsection