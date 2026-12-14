<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ __('Reporte de ventas') }}</title>
<style>
    body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #222; }
    h1 { font-size: 18px; margin: 0 0 4px; }
    h2 { font-size: 13px; margin: 18px 0 6px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 4px 6px; border-bottom: 1px solid #ddd; text-align: left; }
    th { background: #f3f3f3; }
    .right { text-align: right; }
    .muted { color: #666; }
    .kpi td { border: 0; width: 25%; }
    .kpi .value { font-size: 15px; font-weight: bold; }
</style>
</head>
<body>
<h1>{{ __('Reporte de ventas') }} · {{ $storeName }}</h1>
<div class="muted">{{ $report->from->format('d/m/Y') }} – {{ $report->to->format('d/m/Y') }} · {{ __('Montos en :currency. No incluye pedidos cancelados.', ['currency' => $baseCode]) }}</div>

<table class="kpi" style="margin-top: 12px">
    <tr>
        <td><div class="muted">{{ __('Ventas') }}</div><div class="value">{{ $money($summary['revenue']) }}</div></td>
        <td><div class="muted">{{ __('Cobrado') }}</div><div class="value">{{ $money($summary['collected']) }}</div></td>
        <td><div class="muted">{{ __('Pedidos') }}</div><div class="value">{{ $summary['orders'] }}</div></td>
        <td><div class="muted">{{ __('Ticket promedio') }}</div><div class="value">{{ $money($summary['average']) }}</div></td>
    </tr>
</table>
<p class="muted">{{ __('Descuentos: :discounts · Envíos cobrados: :shipping · Cancelados: :cancelled', ['discounts' => $money($summary['discounts']), 'shipping' => $money($summary['shipping']), 'cancelled' => $summary['cancelled']]) }}</p>

<h2>{{ __('Productos más vendidos') }}</h2>
<table>
    <thead><tr><th>{{ __('Producto') }}</th><th>SKU</th><th class="right">{{ __('Unidades') }}</th><th class="right">{{ __('Ventas') }}</th></tr></thead>
    <tbody>
    @forelse ($topProducts as $row)
        <tr><td>{{ $row->name }}</td><td>{{ $row->sku }}</td><td class="right">{{ $row->quantity }}</td><td class="right">{{ $money($row->revenue) }}</td></tr>
    @empty
        <tr><td colspan="4" class="muted">{{ __('Sin ventas en este periodo.') }}</td></tr>
    @endforelse
    </tbody>
</table>

<h2>{{ __('Por forma de pago') }}</h2>
<table><tbody>
@foreach ($byPayment as $row)
    <tr><td>{{ $row->label }}</td><td class="right">{{ trans_choice(':count pedido|:count pedidos', $row->orders, ['count' => $row->orders]) }}</td><td class="right">{{ $money($row->revenue) }}</td></tr>
@endforeach
</tbody></table>

<h2>{{ __('Ventas por día') }}</h2>
<table>
    <thead><tr><th>{{ __('Fecha') }}</th><th class="right">{{ __('Pedidos') }}</th><th class="right">{{ __('Ventas') }}</th></tr></thead>
    <tbody>
    @foreach ($daily as $day)
        @if ($day['orders'] > 0)
            <tr><td>{{ \Illuminate\Support\Carbon::parse($day['date'])->format('d/m/Y') }}</td><td class="right">{{ $day['orders'] }}</td><td class="right">{{ $money($day['revenue']) }}</td></tr>
        @endif
    @endforeach
    </tbody>
</table>
</body>
</html>
