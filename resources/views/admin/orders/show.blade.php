@extends('layouts.admin')

@section('title', __('Pedido').' '.$order->reference)

@section('content')
@php
    $tz = \App\Models\Booking::timezone();
@endphp
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card card-body mb-4">
            <div class="d-flex justify-content-between mb-2">
                <span class="small text-body-secondary">{{ $order->created_at->setTimezone($tz)->format('d/m/Y H:i') }} · {{ $order->country_code }} · {{ $order->currency_code }} ({{ __('tipo de cambio :rate', ['rate' => rtrim(rtrim((string) $order->exchange_rate, '0'), '.')]) }})</span>
                @include('admin.orders._status', ['order' => $order])
            </div>
            @include('account._order-summary', ['order' => $order])
            <p class="small text-body-secondary mt-2 mb-0">{{ __('Peso total: :kg kg', ['kg' => number_format($order->weight_grams / 1000, 2)]) }}</p>
        </div>

        <div class="card card-body mb-4">
            <h2 class="h6">{{ __('Cliente y entrega') }}</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-4">{{ __('Cliente') }}</dt><dd class="col-sm-8">{{ $order->name }} @if ($order->user) <span class="badge text-bg-light border">{{ __('con cuenta') }}</span> @endif</dd>
                <dt class="col-sm-4">{{ __('Correo') }}</dt><dd class="col-sm-8"><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd>
                <dt class="col-sm-4">{{ __('Teléfono') }}</dt><dd class="col-sm-8">{{ $order->phone }}</dd>
                <dt class="col-sm-4">{{ __('Entrega') }}</dt><dd class="col-sm-8">{{ $order->shipping_label }}</dd>
                @if ($order->address)
                    <dt class="col-sm-4">{{ __('Dirección') }}</dt><dd class="col-sm-8">{{ $order->address }}, {{ $order->city }}, {{ $order->region_name }}@if ($order->address_reference)<br><span class="text-body-secondary">{{ $order->address_reference }}</span>@endif</dd>
                @endif
                @if ($order->customer_note)
                    <dt class="col-sm-4">{{ __('Comentarios') }}</dt><dd class="col-sm-8" style="white-space: pre-line">{{ $order->customer_note }}</dd>
                @endif
            </dl>
        </div>

        <div class="card card-body">
            <h2 class="h6">{{ __('Historial') }}</h2>
            <ul class="list-unstyled small mb-0">
                @foreach ($order->statusChanges as $change)
                    <li>{{ $change->created_at->setTimezone($tz)->format('d/m/Y H:i') }} · {{ __($statuses[$change->to_status] ?? $change->to_status) }}
                        @if ($change->user) · {{ $change->user->name }} @endif
                        @if ($change->note) — {{ $change->note }} @endif</li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="col-lg-5">
        <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="card card-body" novalidate>
            @csrf
            @method('PUT')
            @if ($order->allowedTransitions() !== [])
                <div class="mb-3">
                    <label for="status" class="form-label">{{ __('Cambiar estado a') }}</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">{{ __('Sin cambio') }}</option>
                        @foreach ($order->allowedTransitions() as $next)
                            <option value="{{ $next }}" @selected(old('status') === $next)>{{ __($statuses[$next]) }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('Cancelar devuelve las unidades al inventario.') }}</div>
                </div>
                <x-field name="note" :label="__('Nota para el cliente (opcional)')" maxlength="500" />
                <input type="hidden" name="notify" value="0">
                <x-check name="notify" :label="__('Avisar al cliente por correo si cambia el estado')" :checked="true" />
            @else
                <p class="small text-body-secondary">{{ __('Este pedido está cerrado; su estado ya no cambia.') }}</p>
            @endif
            <x-field name="tracking_number" :label="__('Número de guía')" :value="$order->tracking_number" maxlength="80" />
            <div class="mb-3">
                <label for="admin_note" class="form-label">{{ __('Notas internas') }}</label>
                <textarea id="admin_note" name="admin_note" rows="3" maxlength="2000" class="form-control">{{ old('admin_note', $order->admin_note) }}</textarea>
            </div>
            <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
        </form>
    </div>
</div>
@endsection
