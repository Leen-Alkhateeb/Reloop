@extends('layouts.app')
@section('title',__('ui.my_inspections'))
@section('content')
<section class="max-w-7xl mx-auto px-4 py-12"><span class="section-kicker">{{ __('ui.ai_studio') }}</span><h1 class="mt-2 text-4xl font-bold">{{ __('ui.my_inspections') }}</h1>
@if($items->count())<div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3" data-lazy-list="user-inspections" aria-busy="false">@foreach($items as $item)<a href="{{ route('user.inspections.show',$item) }}" class="rounded-2xl border border-zinc-200 bg-white p-5"><span class="rounded-full bg-zinc-100 px-3 py-1 font-mono text-xs">{{ __('ui.inspection_status_'.$item->status) }}</span><h2 class="mt-4 font-bold">{{ $item->title }}</h2><p class="mt-2 text-sm text-zinc-500">{{ $item->created_at->diffForHumans() }}</p></a>@endforeach</div><div data-lazy-pagination="user-inspections">{{ $items->links() }}</div>@else<div class="mt-7 rounded-2xl border border-dashed p-10 text-center text-zinc-500">{{ __('ui.no_inspections') }}</div>@endif
</section>@endsection
