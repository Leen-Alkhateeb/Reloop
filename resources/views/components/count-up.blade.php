@props(['value'])
<span {{ $attributes->class(['delight-count-up']) }} data-count-up data-count-target="{{ $value }}">{{ $slot->isEmpty() ? number_format((float) $value) : $slot }}</span>
