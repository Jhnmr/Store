@inject('settings', 'App\Support\Settings')
@php
    $title = \App\Support\StoreLayout::text($data['title'] ?? null) ?: $settings->get('name');
    $subtitle = \App\Support\StoreLayout::text($data['subtitle'] ?? null) ?: $settings->get('tagline');
    $button = \App\Support\StoreLayout::text($data['button_text'] ?? null) ?: __('Ver la tienda');
    $link = $data['button_link'] ?? route('catalog.index');
    $image = \App\Support\StoreLayout::imageUrl($data['image'] ?? null);
@endphp
@if ($image)
    <section class="mb-5 rounded overflow-hidden position-relative text-white text-center" style="background: center / cover no-repeat url('{{ $image }}')">
        <div class="py-5 px-3" style="background: rgba(0, 0, 0, .45)">
            <h1 class="display-6">{{ $title }}</h1>
            @if ($subtitle)<p class="lead">{{ $subtitle }}</p>@endif
            <a href="{{ $link }}" class="btn btn-primary mt-2">{{ $button }}</a>
        </div>
    </section>
@else
    <section class="text-center mb-5">
        <h1 class="display-6">{{ $title }}</h1>
        @if ($subtitle)<p class="lead text-body-secondary">{{ $subtitle }}</p>@endif
        <a href="{{ $link }}" class="btn btn-primary mt-2">{{ $button }}</a>
    </section>
@endif
