@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'bag' => 'default'])
@php
    $id = $attributes->get('id', 'f-'.str_replace(['[', ']', '.'], '-', $name));
    $key = str_replace(['[', ']'], ['.', ''], $name);
    $error = $errors->getBag($bag)->first($key);
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    @if ($type === 'password')
        {{-- Contraseña con botón para mostrarla u ocultarla (el script está en resources/js/app.js). --}}
        <div @class(['input-group', 'has-validation' => $error])>
            <input type="password" id="{{ $id }}" name="{{ $name }}"
                {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $error]) }}>
            <button type="button" class="btn btn-outline-secondary" data-password-toggle="{{ $id }}"
                aria-controls="{{ $id }}" aria-pressed="false"
                data-label-show="{{ __('Mostrar contraseña') }}" data-label-hide="{{ __('Ocultar contraseña') }}"
                aria-label="{{ __('Mostrar contraseña') }}" title="{{ __('Mostrar contraseña') }}">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" data-icon="show"><path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.17 8a13 13 0 0 1 1.66-2.04C4.12 4.67 5.88 3.5 8 3.5s3.88 1.17 5.17 2.46A13 13 0 0 1 14.83 8q-.09.13-.2.3c-.27.39-.66.9-1.17 1.42C12.17 11.33 10.42 12.5 8 12.5s-4.17-1.17-5.46-2.46A13 13 0 0 1 1.17 8"/><path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/></svg>
                <svg width="16" height="16" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true" data-icon="hide" hidden><path d="m10.79 12.91-1.64-1.64a3.5 3.5 0 0 1-4.42-4.42L2.64 4.76C.95 6.27 0 8 0 8s3 5.5 8 5.5a7 7 0 0 0 2.79-.59M5.21 3.09A7 7 0 0 1 8 2.5c5 0 8 5.5 8 5.5s-.95 1.73-2.64 3.24l-2.09-2.09a3.5 3.5 0 0 0-4.42-4.42z"/><path d="M5.53 7.47a2.5 2.5 0 0 0 3 3zm4.94 1.06-3-3a2.5 2.5 0 0 1 3 3M13.65 14.35l-12-12 .7-.7 12 12z"/></svg>
            </button>
            @if ($error)
                <div class="invalid-feedback">{{ $error }}</div>
            @endif
        </div>
        @if ($help)
            <div class="form-text">{{ $help }}</div>
        @endif
    @else
        <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}"
            @if ($type !== 'file') value="{{ old($key, $value) }}" @endif
            {{ $attributes->except('id')->class(['form-control', 'form-control-color' => $type === 'color', 'is-invalid' => $error]) }}>
        @if ($help)
            <div class="form-text">{{ $help }}</div>
        @endif
        @if ($error)
            <div class="invalid-feedback">{{ $error }}</div>
        @endif
    @endif
</div>
