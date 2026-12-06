@props(['as' => 'div'])
<{{ $as }} {{ $attributes->class(['delight-reveal']) }} data-delight-reveal>
    {{ $slot }}
</{{ $as }}>
