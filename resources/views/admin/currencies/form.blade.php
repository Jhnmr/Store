@extends('layouts.admin')

@section('title', $currency->exists ? __('Editar moneda') : __('Agregar moneda'))

@section('content')
@php($isBase = $currency->exists && $currency->code === $baseCode)
<form method="POST" action="{{ $currency->exists ? route('admin.currencies.update', $currency) : route('admin.currencies.store') }}" class="card card-body" style="max-width: 560px" novalidate>
    @csrf
    @if ($currency->exists) @method('PUT') @endif

    <x-field name="code" :label="__('Código')" :value="$currency->code" maxlength="3" :disabled="$isBase" :help="__('3 letras ISO 4217, p. ej. NIO')" />
    <x-field name="name" :label="__('Nombre')" :value="$currency->name" required />
    <div class="row">
        <div class="col"><x-field name="symbol" :label="__('Símbolo')" :value="$currency->symbol" required /></div>
        <div class="col"><x-field name="decimals" type="number" min="0" max="4" :label="__('Decimales')" :value="$currency->decimals" required /></div>
    </div>

    @if ($isBase)
        <p class="text-body-secondary small">{{ __('Es la moneda base: su tipo de cambio siempre es 1.') }}</p>
    @else
        <x-field name="rate" type="number" step="0.000001" min="0" :label="__('Unidades por 1 :base', ['base' => $baseCode])" :value="$currency->rate" required
            :help="__('Si escribes un valor a mano, desmarca la actualización automática para que no se reemplace mañana.')" />
        <x-check name="auto_update" :label="__('Actualizar el tipo de cambio automáticamente cada día')" :checked="$currency->auto_update" />
    @endif

    <div class="mt-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.currencies.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>
@endsection
