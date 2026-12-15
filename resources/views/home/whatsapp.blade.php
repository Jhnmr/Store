@php($text = \App\Support\StoreLayout::text($data['text'] ?? null))
@if ($link = app(\App\Support\WhatsApp::class)->link(__('Hola, tengo una consulta.')))
    <section class="mb-5 text-center">
        @if ($text)<p class="lead mb-2">{{ $text }}</p>@endif
        <a href="{{ $link }}" target="_blank" rel="noopener" class="btn btn-whatsapp">{{ \App\Support\StoreLayout::text($data['button_text'] ?? null) ?: __('Escríbenos por WhatsApp') }}</a>
    </section>
@endif
