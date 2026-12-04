@props(['user', 'size' => 'h-10 w-10', 'textSize' => 'text-sm'])

<a href="{{ route('community.member', $user) }}" aria-label="{{ __('ui.view_member_profile', ['name' => $user->name]) }}" class="inline-flex shrink-0 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-500 focus-visible:ring-offset-2">
    @if($user->profile?->profile_image)
        @php($avatar = $user->profile->profile_image)
        <img src="{{ filter_var($avatar, FILTER_VALIDATE_URL) ? $avatar : (str_starts_with($avatar, 'images/') ? asset($avatar) : asset('storage/'.$avatar)) }}" alt="{{ $user->display_name }}" class="{{ $size }} rounded-full object-cover" loading="lazy" decoding="async">
    @else
        <span class="grid {{ $size }} place-items-center rounded-full bg-gray-900 {{ $textSize }} font-bold text-lime-300">{{ strtoupper(mb_substr($user->display_name, 0, 1)) }}</span>
    @endif
</a>
