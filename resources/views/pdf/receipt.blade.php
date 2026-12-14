<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ __('Comprobante de pedido') }} {{ $order->reference }}</title>
<style>
    * { font-family: DejaVu Sans, sans-serif; }
    body { font-size: 11px; color: #222; margin: 0; }
    h1 { font-size: 18px; margin: 0 0 4px; color: {{ preg_match('/^#[0-9a-fA-F]{3,8}$/', (string) $store['color']) ? $store['color'] : '#0d6efd' }}; }
    .muted { color: #666; }
    table { width: 100%; border-collapse: collapse; }
    .items th { text-align: left; border-bottom: 1px solid #999; padding: 6px 4px; font-size: 10px; text-transform: uppercase; color: #555; }
    .items td { border-bottom: 1px solid #e5e5e5; padding: 6px 4px; vertical-align: top; }
    .right { text-align: right; }
    .totals td { padding: 3px 4px; }
    .total td { font-weight: bold; font-size: 13px; border-top: 1px solid #999; }
    .box { border: 1px solid #ddd; padding: 8px; margin-top: 14px; }
    .note { margin-top: 24px; font-size: 9px; color: #777; }
</style>
</head>
<body>
<table>
    <tr>
        <td>
            <h1>{{ $store['name'] }}</h1>
            <div class="muted">
                @if ($store['address']){{ $store['address'] }}<br>@endif
                @if ($store['phone']){{ $store['phone'] }} · @endif{{ $store['email'] }}
            </div>
        </td>
        <td class="right">
            <strong style="font-size: 14px">{{ __('Comprobante de pedido') }}</strong><br>
            {{ $order->reference }}<br>
            <span class="muted">{{ $date->format('d/m/Y H:i') }}</span><br>
            <span class="muted">{{ $order->statusLabel() }} · {{ $order->paymentStatusLabel() }}</span>
        </td>
    </tr>
</table>

<table style="margin-top: 16px">
    <tr>
        <td style="width: 50%; vertical-align: top">
            <strong>{{ __('Cliente') }}</strong><br>
            {{ $order->name }}<br>{{ $order->email }}<br>{{ $order->phone }}
        </td>
        <td style="vertical-align: top">
            <strong>{{ __('Entrega') }}</strong><br>
            {{ $order->shipping_label }}
            @if ($order->address)<br>{{ $order->address }}, {{ $order->city }}, {{ $order->region_name }}@endif
            @if ($order->tracking_number)<br>{{ __('Número de guía: :number', ['number' => $order->tracking_number]) }}@endif
        </td>
    </tr>
</table>

<table class="items" style="margin-top: 16px">
    <thead><tr><th>{{ __('Producto') }}</th><th>SKU</th><th class="right">{{ __('Cantidad') }}</th><th class="right">{{ __('Precio') }}</th><th class="right">{{ __('Subtotal') }}</th></tr></thead>
    <tbody>
    @foreach ($order->items as $item)
        <tr>
            <td>{{ $item->name }}@if ($item->variant_label)<br><span class="muted">{{ $item->variant_label }}</span>@endif</td>
            <td class="muted">{{ $item->sku }}</td>
            <td class="right">{{ $item->quantity }}</td>
            <td class="right">{{ $order->money($item->unit_price) }}</td>
            <td class="right">{{ $order->money($item->line_total) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<table class="totals" style="margin-top: 8px; width: 55%; margin-left: 45%">
    <tr><td>{{ __('Subtotal') }}</td><td class="right">{{ $order->money($order->subtotal) }}</td></tr>
    @if ((float) $order->discount_amount > 0)
        <tr><td>{{ __('Descuento (:code)', ['code' => $order->coupon_code]) }}</td><td class="right">-{{ $order->money($order->discount_amount) }}</td></tr>
    @endif
    <tr><td>{{ __('Envío') }}</td><td class="right">{{ (float) $order->shipping_cost > 0 ? $order->money($order->shipping_cost) : __('Gratis') }}</td></tr>
    @if ((float) $order->tax_amount > 0)
        <tr><td>{{ $order->tax_included ? __('Impuesto incluido (:rate %)', ['rate' => $order->tax_rate]) : __('Impuesto (:rate %)', ['rate' => $order->tax_rate]) }}</td><td class="right">{{ $order->money($order->tax_amount) }}</td></tr>
    @endif
    <tr class="total"><td>{{ __('Total') }}</td><td class="right">{{ $order->money($order->total) }}</td></tr>
</table>

@if ($order->payment_label)
    <div class="box">
        <strong>{{ __('Forma de pago') }}:</strong> {{ $order->payment_label }}
        @if ($order->paid_at) · {{ __('Pagado el :date', ['date' => $order->paid_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y')]) }}@endif
    </div>
@endif

<p class="note">{{ __('Este documento es un comprobante de pedido y no sustituye una factura fiscal.') }}
    {{ __('Tipo de cambio usado: 1 :base = :rate :currency.', ['base' => app(\App\Support\Settings::class)->get('base_currency', 'USD'), 'rate' => rtrim(rtrim((string) $order->exchange_rate, '0'), '.'), 'currency' => $order->currency_code]) }}</p>
</body>
</html>
