@extends('layouts.app')
@section('title',__('ui.verify_email'))
@section('content')
<section class="max-w-md mx-auto px-4 py-16">
  <div class="rounded-2xl border bg-white p-6">
    <h1 class="text-3xl font-bold">{{ __('ui.verify_email') }}</h1>
    <p class="mt-3 text-zinc-600">{{ __('ui.verify_email_help') }}</p>
    @if (session('status'))
      <div role="status" class="mt-4 rounded-xl bg-lime-50 p-3 text-sm">{{ session('status') }}</div>
    @endif
    @if (session('warning'))
      <div role="alert" class="mt-4 rounded-xl bg-amber-50 p-3 text-sm">{{ session('warning') }}</div>
    @endif
    @if ($errors->any())
      <div role="alert" class="mt-4 rounded-xl bg-red-50 p-3 text-sm">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
      </div>
    @endif
    <form method="POST" action="{{ route('verification.send') }}" class="mt-5">
      @csrf
      <button class="w-full rounded-xl bg-gray-900 px-4 py-3 font-semibold text-white">{{ __('ui.resend_verification') }}</button>
    </form>
  </div>
</section>
@endsection
