@extends('layouts.admin')

@section('title', __('Entrega').' '.$order->reference)

@section('actions')
    <a href="{{ route('admin.deliveries.index') }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@php
    $whatsapp = \App\Support\WhatsApp::chat($order->phone, __('Hola :name, soy el transportista de :store con tu pedido :reference.', [
        'name' => $order->name, 'store' => app(\App\Support\Settings::class)->get('name'), 'reference' => $order->reference,
    ]));
    $owes = $order->payment_status !== 'paid';
@endphp
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-body">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h2 class="h5 mb-0">{{ $order->name }}</h2>
                @include('admin.orders._status', ['order' => $order])
            </div>
            @if ($order->address)
                <p class="mb-1">{{ $order->address }}, {{ $order->city }}, {{ $order->region_name }}</p>
                @if ($order->address_reference)
                    <p class="small text-body-secondary mb-2">{{ $order->address_reference }}</p>
                @endif
            @endif
            @if ($order->customer_note)
                <p class="small mb-2" style="white-space: pre-line"><strong>{{ __('Comentarios') }}:</strong> {{ $order->customer_note }}</p>
            @endif
            <div class="d-grid d-sm-flex gap-2 mt-2">
                @if ($order->mapUrl())
                    <a href="{{ $order->mapUrl() }}" target="_blank" rel="noopener" class="btn btn-primary">{{ __('Abrir en el mapa') }}</a>
                @endif
                @if ($order->phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $order->phone) }}" class="btn btn-outline-secondary">{{ __('Llamar') }}</a>
                @endif
                @if ($whatsapp)
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-whatsapp">WhatsApp</a>
                @endif
            </div>
        </div>

        <div class="card card-body mt-3">
            <h2 class="h6">{{ __('Qué llevas') }}</h2>
            <ul class="list-unstyled small mb-0">
                @foreach ($order->items as $item)
                    <li>{{ $item->quantity }} × {{ $item->name }}@if ($item->variant_label) ({{ $item->variant_label }})@endif</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-5">
        <div @class(['card card-body', 'border-warning' => $owes])>
            <h2 class="h6">{{ __('Pago') }}</h2>
            @if ($owes)
                <p class="mb-1">{{ __('Cobrar al entregar') }}: <strong class="fs-5">{{ $order->money($order->total) }}</strong></p>
                <p class="small text-body-secondary mb-0">{{ $order->payment_label ?? __('Por coordinar') }} · {{ $order->paymentStatusLabel() }}</p>
            @else
                <p class="mb-0 text-success fw-semibold">{{ __('Ya está pagado. No cobres nada.') }}</p>
            @endif
        </div>

        @if (array_intersect(['shipped', 'delivered'], $order->allowedTransitions()) !== [])
            <form method="POST" action="{{ route('admin.deliveries.update', $order) }}" class="card card-body mt-3">
                @csrf
                @method('PUT')
                <x-field name="note" :label="__('Nota para el cliente (opcional)')" maxlength="500" />
                @if ($owes)
                    <x-check name="collected" :label="__('Cobré el pago al entregar')" />
                @endif
                @error('status')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <div class="d-grid gap-2">
                    @if (in_array('shipped', $order->allowedTransitions(), true))
                        <button type="submit" name="status" value="shipped" class="btn btn-outline-primary btn-lg">{{ __('Voy en camino') }}</button>
                    @endif
                    <button type="submit" name="status" value="delivered" class="btn btn-success btn-lg">{{ __('Entregado') }}</button>
                </div>
            </form>
        @endif
    </div>
</div>
@endsection
