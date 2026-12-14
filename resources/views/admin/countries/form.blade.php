@extends('layouts.admin')

@section('title', $country->exists ? __('Editar país') : __('Agregar país'))

@section('content')
<form method="POST" action="{{ $country->exists ? route('admin.countries.update', $country) : route('admin.countries.store') }}" class="card card-body" style="max-width: 720px" novalidate>
    @csrf
    @if ($country->exists) @method('PUT') @endif

    <div class="row">
        <div class="col-md-3"><x-field name="code" :label="__('Código')" :value="$country->code" maxlength="2" required :help="__('2 letras, p. ej. NI')" /></div>
        @foreach ($languages as $language)
            <div class="col-md"><x-field :name="'name['.$language->code.']'" :label="__('Nombre').' ('.$language->native_name.')'" :value="$country->name[$language->code] ?? null" /></div>
        @endforeach
    </div>

    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="currency_id" class="form-label">{{ __('Moneda') }}</label>
            <select id="currency_id" name="currency_id" class="form-select">
                @foreach ($currencies as $currency)
                    <option value="{{ $currency->id }}" @selected((int) old('currency_id', $country->currency_id) === $currency->id)>{{ $currency->code }} · {{ $currency->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6 mb-3">
            <label for="default_locale" class="form-label">{{ __('Idioma predeterminado') }}</label>
            <select id="default_locale" name="default_locale" class="form-select">
                @foreach ($languages as $language)
                    <option value="{{ $language->code }}" @selected(old('default_locale', $country->default_locale) === $language->code)>{{ $language->native_name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mb-3">
        <label for="timezone" class="form-label">{{ __('Zona horaria') }}</label>
        <select id="timezone" name="timezone" class="form-select">
            @foreach ($timezones as $timezone)
                <option value="{{ $timezone }}" @selected(old('timezone', $country->timezone) === $timezone)>{{ $timezone }}</option>
            @endforeach
        </select>
    </div>

    <div class="row">
        <div class="col-md-4"><x-field name="tax_name" :label="__('Nombre del impuesto')" :value="$country->tax_name" /></div>
        <div class="col-md-4"><x-field name="tax_rate" type="number" step="0.01" min="0" max="100" :label="__('Impuesto (%)')" :value="$country->tax_rate"
            :help="__('Déjalo en 0 mientras el negocio no esté registrado.')" /></div>
        <div class="col-md-4"><x-field name="sort" type="number" min="0" :label="__('Orden')" :value="$country->sort" /></div>
    </div>

    <x-check name="prices_include_tax" :label="__('Los precios ya incluyen el impuesto')" :checked="$country->prices_include_tax" />
    <x-check name="active" :label="__('Activo (visible en el selector de país)')" :checked="$country->active" />
    <x-check name="is_default" :label="__('País predeterminado')" :checked="$country->is_default" />

    <div class="mt-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.countries.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>
@endsection
