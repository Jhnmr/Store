{{-- Botón para cambiar entre automático, claro y oscuro. Solo aparece si la tienda permite elegir. --}}
@if (app(\App\Support\Theme::class)->scheme() === 'auto')
    <div class="dropdown">
        <button class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center" type="button" data-bs-toggle="dropdown" aria-expanded="false"
            aria-label="{{ __('Modo claro u oscuro') }}" title="{{ __('Modo claro u oscuro') }}" id="color-scheme-button">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M8 15A7 7 0 1 0 8 1zm0 1A8 8 0 1 1 8 0a8 8 0 0 1 0 16"/></svg>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="color-scheme-button">
            <li><button type="button" class="dropdown-item" data-color-scheme="auto">{{ __('Automático (como mi dispositivo)') }}</button></li>
            <li><button type="button" class="dropdown-item" data-color-scheme="light">{{ __('Claro') }}</button></li>
            <li><button type="button" class="dropdown-item" data-color-scheme="dark">{{ __('Oscuro') }}</button></li>
        </ul>
    </div>
@endif
