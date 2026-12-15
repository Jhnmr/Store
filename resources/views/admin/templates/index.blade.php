@extends('layouts.admin')

@section('title', __('Plantillas'))

@section('actions')
    @include('admin.history._button', ['area' => 'template'])
@endsection

@section('content')
<p class="text-body-secondary">{{ __('Elige un estilo listo para tu tipo de negocio. Cambia los colores, la letra, los bordes y los bloques del inicio. Tus productos, páginas, menú y pie de página no se tocan.') }}</p>
<p class="small text-body-secondary">{{ __('Mira la vista previa antes de aplicarla. Si después no te convence, vuelve atrás desde el Historial.') }}</p>

<div class="row g-3">
    @foreach ($templates as $key => $template)
        @php
            [$primary, $secondary, $background, $text, $radius, $font] = $template['theme'];
        @endphp
        <div class="col-sm-6 col-xl-4">
            <div class="card h-100 @if ($template['active']) border-primary border-2 @endif">
                {{-- Muestra en miniatura: fondo, letra, botón y bordes de la plantilla. --}}
                <div class="p-3 border-bottom" style="background: {{ $background }}; color: {{ $text }}; font-family: {{ $font }}; border-top-left-radius: inherit; border-top-right-radius: inherit;" aria-hidden="true">
                    <div class="fw-bold mb-1" style="font-size: 1.15rem;">{{ __('Tu tienda') }}</div>
                    <div class="small mb-2" style="opacity: .75;">{{ __('Así se verán tus títulos y textos.') }}</div>
                    <span class="d-inline-block px-3 py-1 small text-white" style="background: {{ $primary }}; border-radius: {{ $radius }};">{{ __('Comprar') }}</span>
                    <span class="d-inline-block px-3 py-1 small ms-1" style="border: 1px solid {{ $secondary }}; color: {{ $secondary }}; border-radius: {{ $radius }};">{{ __('Ver más') }}</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <h2 class="h6 mb-1 d-flex align-items-center gap-2">
                        {{ __($template['name']) }}
                        @if ($template['active'])
                            <span class="badge text-bg-primary">{{ __('En uso') }}</span>
                        @endif
                    </h2>
                    <p class="small text-body-secondary mb-2">{{ __($template['description']) }}</p>
                    <div class="d-flex gap-1 mb-3" aria-hidden="true">
                        @foreach ([$primary, $secondary, $background, $text] as $color)
                            <span class="rounded-circle border" style="width: 1.25rem; height: 1.25rem; background: {{ $color }};"></span>
                        @endforeach
                    </div>
                    <div class="mt-auto d-flex flex-wrap gap-2">
                        <a href="{{ route('home', ['plantilla' => $key]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">{{ __('Vista previa') }}</a>
                        <form method="POST" action="{{ route('admin.templates.apply', $key) }}" data-confirm="{{ __('¿Usar la plantilla «:name»? Cambiará los colores y el inicio de tu tienda. Puedes deshacerlo desde el Historial.', ['name' => __($template['name'])]) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Usar esta plantilla') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
