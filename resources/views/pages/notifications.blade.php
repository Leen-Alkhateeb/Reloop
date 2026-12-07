@extends('layouts.app')
@section('title',__('ui.notifications'))
@section('content')
<section class="mx-auto max-w-4xl px-4 py-12">
  <span class="section-kicker">{{ __('ui.activity') }}</span><h1 class="mt-2 text-4xl font-bold">{{ __('ui.notifications') }}</h1>
  @if($notifications->count())
    <div class="mt-7 space-y-4" data-lazy-list="user-notifications" aria-busy="false">
      @foreach($notifications as $notification)
        @php($data = $notification->data)
        @php($localizedApproval = $notification->type === 'marketplace_order_approved')
        <article class="overflow-hidden rounded-2xl border {{ $notification->read_at ? 'border-zinc-200' : 'border-lime-400 ring-2 ring-lime-100' }} bg-white shadow-sm">
          <div class="flex items-start gap-4 p-5 sm:p-6">
            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl {{ $notification->read_at ? 'bg-zinc-100 text-zinc-500' : 'bg-lime-100 text-[#1b3326]' }}"><span class="material-symbols-outlined" aria-hidden="true">{{ isset($data['inspection']) ? 'fact_check' : 'notifications' }}</span></span>
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-start justify-between gap-2"><h2 class="text-lg font-bold text-[#1b3326]">{{ $localizedApproval ? __('ui.order_approval_notification_title') : ($data['title'] ?? __('ui.notification')) }}</h2>@if(!$notification->read_at)<span class="rounded-full bg-lime-100 px-2.5 py-1 text-xs font-bold text-lime-900">{{ __('ui.notification_unread') }}</span>@endif</div>
              @if(!empty($data['sender']))<p class="mt-1 text-sm font-semibold text-zinc-700">{{ __('ui.notification_from') }}: {{ $data['sender'] }}@if(!empty($data['reviewer'])) · {{ $data['reviewer'] }}@endif</p>@endif
              @if(!empty($data['body']))<p class="mt-3 text-sm leading-6 text-zinc-600">{{ $localizedApproval ? __('ui.order_approval_notification_body') : $data['body'] }}</p>@endif
              @if(!empty($data['inspection']))
                <dl class="mt-4 grid gap-3 rounded-xl bg-[#f7f9f5] p-4 sm:grid-cols-2">
                  @foreach([
                    'inspection_request_id' => '#'.($data['inspection']['request_id'] ?? $data['inspection_id'] ?? '—'),
                    'device_type' => $data['inspection']['device'] ?? '—',
                    'condition' => $data['inspection']['condition'] ?? '—',
                    'estimated_value' => $data['inspection']['estimated_value'] ?? '—',
                    'inspection_reviewed_at' => $data['inspection']['reviewed_at'] ?? '—',
                    'inspection_dropoff_deadline' => $data['inspection']['dropoff_deadline'] ?? '—',
                    'inspection_selected_hub' => $data['inspection']['dropoff_location'] ?? '—',
                  ] as $label => $value)
                    <div><dt class="text-xs text-zinc-500">{{ __('ui.'.$label) }}</dt><dd class="mt-1 break-words text-sm font-semibold text-gray-900">{{ $value }}</dd></div>
                  @endforeach
                </dl>
              @endif
              <div class="mt-4 flex flex-wrap items-center justify-between gap-3"><small class="text-xs text-zinc-400">{{ $notification->created_at->locale(app()->getLocale())->diffForHumans() }}</small><form method="POST" action="{{ route('user.notifications.read', $notification->id) }}">@csrf<button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#1b3326] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-[#294a37]"><span class="material-symbols-outlined text-base" aria-hidden="true">{{ $notification->read_at ? 'open_in_new' : 'mark_email_read' }}</span>{{ isset($data['inspection']) ? __('ui.notification_open_request') : __('ui.notification_open') }}</button></form></div>
            </div>
          </div>
        </article>
      @endforeach
    </div>
    <div class="mt-5" data-lazy-pagination="user-notifications">{{ $notifications->links() }}</div>
  @else
    <div class="mt-7 rounded-2xl border border-dashed p-10 text-center text-zinc-500">{{ __('ui.all_caught_up') }}</div>
  @endif
</section>
@endsection
