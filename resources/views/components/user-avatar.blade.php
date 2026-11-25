@props(['user', 'size' => 'h-10 w-10', 'textSize' => 'text-sm'])

<a href="{{ route('community.member', $user) }}" aria-label="{{ __('ui.view_member_profile', ['name' => $user->name]) }}" class="inline-flex shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-500 focus-visible:ring-offset-2">
    @if($user->profile?->profile_image)
        <img src="{{ asset('storage/'.$user->profile->profile_image) }}" alt="" class="{{ $size }} rounded-full object-cover">
    @else
        <span class="grid {{ $size }} place-items-center rounded-full bg-gray-900 {{ $textSize }} font-bold text-lime-300">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
    @endif
</a>
