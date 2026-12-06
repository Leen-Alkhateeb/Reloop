@props(['icon', 'label' => null, 'class' => ''])
<div {{ $attributes->class(['page-hero-floating-card', $class]) }} aria-hidden="true">
    <span class="material-symbols-outlined">{{ $icon }}</span>
    @if($label)<span>{{ $label }}</span>@endif
</div>
