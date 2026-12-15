@extends('layouts.admin')

@section('title', $coupon->exists ? __('Cupón :code', ['code' => $coupon->code]) : __('Crear cupón'))

@section('actions')
    @if ($coupon->exists)
        @include('admin.history._button', ['area' => 'coupon', 'id' => $coupon->id])
    @endif
@endsection

@section('content')
@php($tz = \App\Models\Booking::timezone())
<form method="POST" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card card-body mb-4" style="max-width: 720px" novalidate>
    @csrf
    @if ($coupon->exists) @method('PUT') @endif
    <x-field name="code" :label="__('Código')" :value="$coupon->code" maxlength="40" required :help="__('Letras, números, guion y guion bajo. El cliente lo escribe sin importar mayúsculas.')" />
    <div class="row">
        <div class="col-md-6 mb-3">
            <label for="type" class="form-label">{{ __('Tipo') }}</label>
            <select id="type" name="type" class="form-select @error('type') is-invalid @enderror">
                @foreach (\App\Models\Coupon::TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(old('type', $coupon->type) === $key)>{{ __($label) }}</option>
                @endforeach
            </select>
            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6"><x-field name="value" type="number" step="0.01" min="0" :label="__('Valor (% o monto en :base)', ['base' => $baseCode])" :value="$coupon->value" :help="__('No se usa en envío gratis.')" /></div>
    </div>
    <x-field name="min_subtotal" type="number" step="0.01" min="0" :label="__('Compra mínima en :base (opcional)', ['base' => $baseCode])" :value="$coupon->min_subtotal" />
    <div class="row">
        <div class="col-md-6"><x-field name="starts_at" type="date" :label="__('Desde (opcional)')" :value="$coupon->starts_at?->setTimezone($tz)->format('Y-m-d')" /></div>
        <div class="col-md-6"><x-field name="ends_at" type="date" :label="__('Hasta (opcional)')" :value="$coupon->ends_at?->setTimezone($tz)->format('Y-m-d')" /></div>
    </div>
    <div class="row">
        <div class="col-md-6"><x-field name="max_uses" type="number" min="1" :label="__('Usos en total (opcional)')" :value="$coupon->max_uses" /></div>
        <div class="col-md-6"><x-field name="max_uses_per_customer" type="number" min="1" :label="__('Usos por cliente (opcional)')" :value="$coupon->max_uses_per_customer" :help="__('Se cuenta por correo electrónico.')" /></div>
    </div>
    <x-field name="note" :label="__('Nota interna (opcional)')" :value="$coupon->note" maxlength="255" />
    <input type="hidden" name="active" value="0">
    <x-check name="active" :label="__('Activo')" :checked="$coupon->active" />
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.coupons.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>

@if ($coupon->exists)
    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" class="mb-4" data-confirm="{{ __('¿Borrar este cupón?') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Borrar cupón') }}</button>
    </form>

    <h2 class="h6">{{ __('Pedidos con este cupón') }}</h2>
    <ul class="list-unstyled small">
        @forelse ($redemptions as $redemption)
            <li>{{ $redemption->created_at->setTimezone($tz)->format('d/m/Y H:i') }} ·
                @if ($redemption->order)<a href="{{ route('admin.orders.show', $redemption->order) }}">{{ $redemption->order->reference }}</a>@endif
                · {{ $redemption->email }} · -@price($redemption->discount)</li>
        @empty
            <li class="text-body-secondary">{{ __('Nadie lo ha usado todavía.') }}</li>
        @endforelse
    </ul>
@endif
@endsection
