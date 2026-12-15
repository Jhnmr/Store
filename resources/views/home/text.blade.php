@php
    $title = \App\Support\StoreLayout::text($data['title'] ?? null);
    $body = \App\Support\StoreLayout::text($data['body'] ?? null);
@endphp
@if ($title || $body)
    <section @class(['mb-5', 'text-center' => ($data['align'] ?? 'left') === 'center'])>
        @if ($title)<h2 class="h5 mb-2">{{ $title }}</h2>@endif
        @if ($body)<p class="mb-0" style="white-space: pre-line">{{ $body }}</p>@endif
    </section>
@endif
