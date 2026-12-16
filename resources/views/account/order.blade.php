@extends('layouts.app')

@section('title', __('Pedido').' '.$order->reference)

@section('content')
<div style="max-width: 720px; margin: 0 auto">
    <a href="{{ route('account') }}" class="small">← {{ __('Mi cuenta') }}</a>
    <div class="d-flex justify-content-between align-items-center my-3">
        <h1 class="h4 mb-0">{{ __('Pedido') }} {{ $order->reference }}</h1>
        <span class="badge text-bg-light border fs-6">{{ $order->statusLabel() }}</span>
    </div>
    <p class="small text-body-secondary">{{ __('Realizado el :date', ['date' => $order->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i')]) }}
        @if ($order->tracking_code) · {{ __('Seguimiento') }}: <span class="font-monospace">{{ $order->tracking_code }}</span> @endif
        @if ($order->tracking_number) · {{ __('Número de guía: :number', ['number' => $order->tracking_number]) }} @endif</p>
    @include('account._order-summary', ['order' => $order])
    @include('account._payment', ['order' => $order])
    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
        @if ($order->trackingUrl())
            <a href="{{ $order->trackingUrl() }}" class="btn btn-primary">{{ __('Rastrear mi pedido') }}</a>
        @endif
        <a href="{{ route('support.create', ['tema' => 'order', 'pedido' => $order->reference]) }}" class="btn btn-outline-secondary">{{ __('¿Algún problema con este pedido?') }}</a>
        @include('partials.whatsapp-button', [
            'message' => __('Hola, tengo una consulta sobre mi pedido :reference.', ['reference' => $order->reference]),
            'label' => __('Consultar mi pedido por WhatsApp'),
        ])
    </div>

    <h2 class="h6 mt-4">{{ __('Historial') }}</h2>
    <ul class="list-unstyled small">
        @foreach ($order->statusChanges as $change)
            <li>{{ $change->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i') }} · {{ __(\App\Models\Order::STATUSES[$change->to_status] ?? $change->to_status) }} @if ($change->note) — {{ $change->note }} @endif</li>
        @endforeach
    </ul>
</div>
@endsection
