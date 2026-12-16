@extends('layouts.admin')

@section('title', __('Envíos'))

@section('content')
<form method="POST" action="{{ route('admin.shipping.pickup') }}" class="card card-body mb-4" novalidate>
    @csrf
    @method('PUT')
    <h2 class="h6">{{ __('Retiro en tienda') }}</h2>
    <x-check name="pickup_enabled" :label="__('Ofrecer retiro en tienda sin costo')" :checked="$pickup['enabled']" />
    <div class="row g-2 align-items-end">
        <div class="col-md-8"><x-field name="pickup_address" :label="__('Dirección para retirar')" :value="$pickup['address']" maxlength="255" :help="__('Si la dejas vacía se usa la dirección de contacto.')" /></div>
        <div class="col-md-4 mb-3"><button type="submit" class="btn btn-outline-primary">{{ __('Guardar') }}</button></div>
    </div>
</form>

<form method="POST" action="{{ route('admin.shipping.delivery') }}" class="card card-body mb-4" novalidate>
    @csrf
    @method('PUT')
    <h2 class="h6">{{ __('Entregas a domicilio') }}</h2>
    <p class="small text-body-secondary">{{ __('Lo que pide la app del transportista al marcar un pedido como entregado.') }}</p>
    @php($proofOptions = ['always' => __('Siempre'), 'cod' => __('Solo si cobra contra entrega'), 'never' => __('Opcional')])
    <div class="row g-2 align-items-end">
        @foreach (['photo_required' => __('Foto del paquete'), 'signature_required' => __('Firma de quien recibe')] as $field => $fieldLabel)
            <div class="col-md-4 mb-3">
                <label for="{{ $field }}" class="form-label">{{ $fieldLabel }}</label>
                <select id="{{ $field }}" name="{{ $field }}" class="form-select">
                    @foreach ($proofOptions as $value => $optionLabel)
                        <option value="{{ $value }}" @selected(old($field, $delivery[$field] ?? 'never') === $value)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <div class="col-md-2"><x-field name="max_attempts" type="number" :label="__('Intentos')" :value="$delivery['max_attempts'] ?? 3" min="1" max="5" /></div>
        <div class="col-md-2 mb-3"><button type="submit" class="btn btn-outline-primary">{{ __('Guardar') }}</button></div>
    </div>
    <div class="form-text mt-0">{{ __('Después de ese número de intentos fallidos el pedido pasa a «Devuelto a la tienda».') }}</div>
</form>

@foreach ($countries as $country)
    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <strong>{{ $country->localizedName() }}</strong>
            <a href="{{ route('admin.shipping.create', ['country' => $country->id]) }}" class="btn btn-sm btn-primary">{{ __('Agregar zona') }}</a>
        </div>
        <div class="card-body">
            @forelse ($zones[$country->id] ?? [] as $zone)
                <div class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between">
                        <div>
                            <strong>{{ $zone->translate('name') }}</strong>
                            @unless ($zone->active)<span class="badge text-bg-secondary">{{ __('Inactiva') }}</span>@endunless
                            <div class="small text-body-secondary">{{ $zone->regions->pluck('name')->implode(', ') ?: __('Sin departamentos o provincias') }}</div>
                        </div>
                        <a href="{{ route('admin.shipping.edit', $zone) }}" class="btn btn-sm btn-outline-secondary align-self-start">{{ __('Editar') }}</a>
                    </div>
                    <div class="small mt-2">
                        @foreach ($zone->rates as $rate)
                            <span class="badge text-bg-light border me-1">
                                {{ $rate->max_weight_grams === null ? __('más peso') : __('hasta :kg kg', ['kg' => $rate->max_weight_grams / 1000]) }}:
                                {{ number_format((float) $rate->price, 2) }} {{ app(\App\Support\Settings::class)->get('base_currency', 'USD') }}
                            </span>
                        @endforeach
                        @if ($zone->free_over !== null)
                            <span class="text-success">{{ __('Gratis desde :amount', ['amount' => number_format((float) $zone->free_over, 2)]) }}</span>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-body-secondary small">{{ __('Sin zonas todavía: solo se ofrece retiro en tienda.') }}</p>
            @endforelse
            @if (($unassigned[$country->id] ?? collect())->isNotEmpty())
                <p class="small text-warning-emphasis mb-0">{{ __('Sin envío a domicilio') }}: {{ $unassigned[$country->id]->pluck('name')->implode(', ') }}</p>
            @endif
        </div>
    </div>
@endforeach
@endsection
