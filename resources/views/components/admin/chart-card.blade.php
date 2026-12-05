@props(['title', 'description' => null, 'className' => ''])
<section {{ $attributes->class(['admin-panel', 'admin-chart-card', $className]) }}>
    <div class="admin-panel-heading">
        <div><h2>{{ $title }}</h2>@if($description)<p>{{ $description }}</p>@endif</div>
        @isset($actions)<div class="admin-chart-card-actions">{{ $actions }}</div>@endisset
    </div>
    {{ $slot }}
</section>
