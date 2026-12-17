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
    {{-- Sin imagen: panel con un degradado del color principal de la tienda. --}}
    <section class="text-center mb-5 rounded-4 py-5 px-3" style="background: linear-gradient(135deg, color-mix(in srgb, var(--bs-primary) 18%, transparent), color-mix(in srgb, var(--bs-primary) 4%, transparent))">
        <h1 class="display-5 fw-semibold">{{ $title }}</h1>
        @if ($subtitle)<p class="lead text-body-secondary mb-4">{{ $subtitle }}</p>@endif
        <a href="{{ $link }}" class="btn btn-primary btn-lg px-4">{{ $button }}</a>
    </section>
@endif
