@extends('layouts.app')

@section('title', __('Pedido recibido'))

@section('content')
<div style="max-width: 640px; margin: 0 auto">
    <div class="text-center mb-4">
        <h1 class="h3">{{ __('¡Gracias! Recibimos tu pedido') }}</h1>
        <p class="lead fs-6">{{ __('Número de pedido') }}: <strong>{{ $order->reference }}</strong></p>
        <p class="text-body-secondary">{{ __('Te enviamos el resumen por correo.') }}</p>
        @if ($order->trackingUrl())
            <p class="mb-0">{{ __('Código de seguimiento') }}: <strong class="font-monospace">{{ $order->tracking_code }}</strong>
                · <a href="{{ $order->trackingUrl() }}">{{ __('Rastrear mi pedido') }}</a></p>
        @endif
        @if ($order->created_at->isToday() && ($reviewNote = app(\App\Services\Schedule\WorkCalendar::class)->afterOrderMessage()))
            <p class="fw-semibold">{{ $reviewNote }}</p>
        @endif
    </div>
    @include('account._order-summary', ['order' => $order])
    @include('account._payment', ['order' => $order])
    <div class="text-center mt-3">
        @include('partials.whatsapp-button', [
            'message' => __('Hola, tengo una consulta sobre mi pedido :reference.', ['reference' => $order->reference]),
            'label' => __('Consultar mi pedido por WhatsApp'),
        ])
    </div>
    <div class="text-center mt-4"><a href="{{ route('catalog.index') }}" class="btn btn-outline-primary">{{ __('Volver a la tienda') }}</a></div>
</div>
@endsection
