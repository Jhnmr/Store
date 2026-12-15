@extends('layouts.admin')

@section('title', __('Ajustes de la tienda'))

@section('actions')
    @include('admin.history._button', ['area' => 'settings'])
@endsection

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="card card-body" style="max-width: 720px" novalidate>
    @csrf
    @method('PUT')

    <x-field name="name" :label="__('Nombre de la tienda')" :value="$values['name']" required />
    <x-field name="tagline" :label="__('Eslogan')" :value="$values['tagline']" />

    <div class="mb-3">
        <label for="business_type" class="form-label">{{ __('Tipo de negocio') }}</label>
        <select id="business_type" name="business_type" class="form-select">
            @foreach ($businessTypes as $type)
                <option value="{{ $type }}" @selected(old('business_type', $values['business_type']) === $type)>
                    {{ ['retail' => __('Productos'), 'services' => __('Servicios'), 'mixed' => __('Productos y servicios')][$type] }}
                </option>
            @endforeach
        </select>
        <div class="form-text">{{ __('Define qué secciones muestra la tienda.') }}</div>
    </div>

    <h2 class="h6 mt-3">{{ __('Contacto') }}</h2>
    <div class="row">
        <div class="col-md-6"><x-field name="contact[email]" type="email" :label="__('Correo')" :value="$values['contact']['email'] ?? null" /></div>
        <div class="col-md-6"><x-field name="contact[phone]" :label="__('Teléfono')" :value="$values['contact']['phone'] ?? null" /></div>
        <div class="col-md-6"><x-field name="contact[whatsapp]" :label="__('WhatsApp')" :value="$values['contact']['whatsapp'] ?? null" :help="__('Con código de país, p. ej. +505 8888 8888')" /></div>
        <div class="col-md-6"><x-field name="contact[address]" :label="__('Dirección')" :value="$values['contact']['address'] ?? null" /></div>
    </div>

    <x-check name="show_base_equivalent" :label="__('Mostrar el equivalente en dólares junto al precio local')" :checked="$values['show_base_equivalent']" />

    <h2 class="h6 mt-3">{{ __('Reseñas') }}</h2>
    <input type="hidden" name="reviews_enabled" value="0">
    <x-check name="reviews_enabled" :label="__('Permitir reseñas de productos (se publican después de revisarlas)')" :checked="$values['reviews_enabled']" />
    <input type="hidden" name="reviews_require_purchase" value="0">
    <x-check name="reviews_require_purchase" :label="__('Solo pueden opinar quienes compraron el producto')" :checked="$values['reviews_require_purchase']" />

    <div><button type="submit" class="btn btn-primary mt-2">{{ __('Guardar') }}</button></div>
</form>
@endsection
