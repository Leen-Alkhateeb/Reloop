@extends('layouts.app')
@section('title',__('ui.forgot_password_title'))
@section('content')
<section class="max-w-md mx-auto px-4 py-16">
  <div class="rounded-2xl border bg-white p-6">
    <h1 class="text-3xl font-bold">{{ __('ui.forgot_password_title') }}</h1>
    <p class="mt-2 text-sm text-zinc-600">{{ __('ui.reset_link_help') }}</p>
    @if (session('status'))
      <div role="status" class="mt-4 rounded-xl bg-lime-50 p-3 text-sm">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
      <div role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-sm">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
      </div>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
      @csrf
      <label class="block text-sm font-semibold">{{ __('ui.email') }}<input type="email" name="email" autocomplete="email" required class="mt-1 w-full rounded-xl border-zinc-300"></label>
      <button class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('ui.send_reset_link') }}</button>
    </form>
  </div>
</section>
@endsection
