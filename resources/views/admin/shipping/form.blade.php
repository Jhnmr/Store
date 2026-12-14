@extends('layouts.admin')

@section('title', ($zone->exists ? __('Editar zona de envío') : __('Agregar zona de envío')).' · '.$country->localizedName())

@section('content')
<form method="POST" action="{{ $zone->exists ? route('admin.shipping.update', $zone) : route('admin.shipping.store') }}" class="card card-body" style="max-width: 860px" novalidate>
    @csrf
    @if ($zone->exists) @method('PUT') @else <input type="hidden" name="country_id" value="{{ $country->id }}"> @endif

    <div class="row">
        @foreach ($languages as $language)
            <div class="col-md"><x-field :name="'name['.$language->code.']'" :label="__('Nombre').' ('.$language->native_name.')'" :value="$zone->name[$language->code] ?? null" maxlength="80" /></div>
        @endforeach
    </div>

    <div class="mb-3">
        <div class="form-label">{{ __('Departamentos o provincias de esta zona') }}</div>
        <div class="row row-cols-2 row-cols-md-3">
            @foreach ($regions as $region)
                <div class="col">
                    <x-check name="regions[]" :value="$region->id" :checked="$region->shipping_zone_id === $zone->id && $zone->exists"
                        :label="$region->name.($region->zone && $region->shipping_zone_id !== $zone->id ? ' ('.$region->zone->translate('name').')' : '')" />
                </div>
            @endforeach
        </div>
        <div class="form-text">{{ __('Si eliges uno que ya está en otra zona, pasa a esta.') }}</div>
    </div>

    <div class="mb-3">
        <div class="form-label">{{ __('Tarifas por peso (moneda base)') }}</div>
        <p class="small text-body-secondary">{{ __('Se usa la tarifa con el menor "hasta" que alcance el peso del pedido. Deja "hasta" vacío en la última para cualquier peso mayor.') }}</p>
        @error('rates')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
        <table class="table table-sm align-middle">
            <thead><tr><th>{{ __('Hasta (kg)') }}</th><th>{{ __('Precio') }}</th><th>{{ __('Tiempo de entrega') }}</th></tr></thead>
            <tbody>
            @foreach ($rates as $index => $rate)
                <tr>
                    <td><input type="number" step="0.001" min="0" name="rates[{{ $index }}][max_kg]" value="{{ old('rates.'.$index.'.max_kg', $rate['max_kg']) }}" class="form-control form-control-sm" aria-label="{{ __('Hasta (kg)') }}"></td>
                    <td><input type="number" step="0.01" min="0" name="rates[{{ $index }}][price]" value="{{ old('rates.'.$index.'.price', $rate['price']) }}" class="form-control form-control-sm @error('rates.'.$index.'.price') is-invalid @enderror" aria-label="{{ __('Precio') }}"></td>
                    <td><input type="text" maxlength="40" name="rates[{{ $index }}][delivery_time]" value="{{ old('rates.'.$index.'.delivery_time', $rate['delivery_time']) }}" class="form-control form-control-sm" placeholder="{{ __('p. ej. 1-2 días') }}" aria-label="{{ __('Tiempo de entrega') }}"></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="row">
        <div class="col-md-6"><x-field name="free_over" type="number" step="0.01" min="0" :label="__('Envío gratis desde (subtotal, opcional)')" :value="$zone->free_over" /></div>
        <div class="col-md-6"><x-field name="sort" type="number" min="0" :label="__('Orden')" :value="$zone->sort ?? 0" /></div>
    </div>
    <x-check name="active" :label="__('Activa')" :checked="$zone->active" />

    <div class="mt-2 d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.shipping.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>

@if ($zone->exists)
    <form method="POST" action="{{ route('admin.shipping.destroy', $zone) }}" class="mt-3" data-confirm="{{ __('¿Eliminar esta zona? Sus departamentos o provincias quedarán sin envío a domicilio.') }}">
        @csrf
        @method('DELETE')
        <button class="btn btn-outline-danger btn-sm">{{ __('Eliminar zona') }}</button>
    </form>
@endif
@endsection
