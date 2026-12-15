@extends('layouts.admin')

@section('title', __('Diseño'))

@section('actions')
    @include('admin.history._button', ['area' => 'theme'])
@endsection

@section('content')
@php
    $colorLabels = [
        'primary_color' => __('Color principal'),
        'secondary_color' => __('Color secundario'),
        'background_color' => __('Color de fondo'),
        'text_color' => __('Color del texto'),
    ];
@endphp
<form method="POST" action="{{ route('admin.theme.update') }}" enctype="multipart/form-data" class="card card-body" style="max-width: 720px" novalidate>
    @csrf
    @method('PUT')

    <div class="row">
        @foreach ($colors as $color)
            <div class="col-6 col-md-3">
                <x-field :name="$color" type="color" :label="$colorLabels[$color]" :value="$theme[$color]" />
            </div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-md-4">
            <x-field name="border_radius" :label="__('Redondeo de bordes')" :value="$theme['border_radius']" :help="__('Por ejemplo 0, 0.5rem u 8px')" />
        </div>
        <div class="col-md-8">
            <x-field name="font_family" :label="__('Tipografía')" :value="$theme['font_family']" :help="__('Fuentes del sistema separadas por comas')" />
        </div>
    </div>

    <div class="mb-3">
        <label for="color_scheme" class="form-label">{{ __('Modo oscuro') }}</label>
        <select id="color_scheme" name="color_scheme" class="form-select w-auto @error('color_scheme') is-invalid @enderror">
            @foreach (['auto' => __('Automático, con botón para que cada cliente elija'), 'light' => __('Siempre claro'), 'dark' => __('Siempre oscuro')] as $value => $schemeLabel)
                <option value="{{ $value }}" @selected(old('color_scheme', $theme['color_scheme'] ?? 'auto') === $value)>{{ $schemeLabel }}</option>
            @endforeach
        </select>
        <div class="form-text">{{ __('En modo oscuro se usan fondos oscuros y tu color principal aclarado para que se lea bien.') }}</div>
    </div>

    @foreach (['logo' => [__('Logo'), __('PNG, JPG o WebP, máximo 1 MB.')], 'favicon' => [__('Ícono de la pestaña'), __('PNG cuadrado, máximo 512 × 512 px.')]] as $image => [$label, $help])
        <div class="mb-3">
            @if ($theme[$image])
                <img src="{{ asset($theme[$image]) }}" alt="" height="40" class="d-block mb-2 border rounded p-1">
                <x-check :name="'remove_'.$image" :label="__('Quitar')" />
            @endif
            @if ($image === 'favicon')
                <x-field :name="$image" type="file" :label="$label" :help="$help" accept="image/png" data-no-resize />
            @else
                <x-field :name="$image" type="file" :label="$label" :help="$help" accept="image/png,image/jpeg,image/webp" data-max-bytes="1048576" />
            @endif
        </div>
    @endforeach

    <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
</form>
@endsection
