@extends('layouts.admin')

@section('title', __('Reportes de ventas'))

@section('actions')
    @php($range = ['desde' => $report->from->format('Y-m-d'), 'hasta' => $report->to->format('Y-m-d')])
    <div class="d-flex gap-2">
        <a href="{{ route('admin.reports.pdf', $range) }}" class="btn btn-sm btn-outline-secondary">{{ __('Descargar PDF') }}</a>
        <a href="{{ route('admin.reports.excel', $range) }}" class="btn btn-sm btn-outline-secondary">{{ __('Descargar Excel') }}</a>
    </div>
@endsection

@section('content')
<form method="GET" class="row g-2 align-items-end mb-4">
    <div class="col-auto"><label for="desde" class="form-label small mb-1">{{ __('Desde') }}</label><input type="date" id="desde" name="desde" value="{{ $report->from->format('Y-m-d') }}" class="form-control form-control-sm"></div>
    <div class="col-auto"><label for="hasta" class="form-label small mb-1">{{ __('Hasta') }}</label><input type="date" id="hasta" name="hasta" value="{{ $report->to->format('Y-m-d') }}" class="form-control form-control-sm"></div>
    <div class="col-auto"><button class="btn btn-sm btn-primary">{{ __('Ver') }}</button></div>
    <div class="col-auto small text-body-secondary">{{ __('Montos en :currency. No incluye pedidos cancelados.', ['currency' => $baseCode]) }}</div>
</form>

<div class="row g-3 mb-4">
    @foreach ([
        [__('Ventas'), $money($summary['revenue'])],
        [__('Cobrado'), $money($summary['collected'])],
        [__('Pedidos'), number_format($summary['orders'])],
        [__('Ticket promedio'), $money($summary['average'])],
    ] as [$label, $value])
        <div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body">
            <div class="small text-body-secondary">{{ $label }}</div>
            <div class="fs-4 fw-semibold">{{ $value }}</div>
        </div></div></div>
    @endforeach
</div>
<p class="small text-body-secondary">{{ __('Descuentos: :discounts · Envíos cobrados: :shipping · Cancelados: :cancelled', ['discounts' => $money($summary['discounts']), 'shipping' => $money($summary['shipping']), 'cancelled' => $summary['cancelled']]) }}</p>

<div class="card card-body mb-4">@include('admin.reports._chart')</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card"><div class="card-body">
            <h2 class="h6">{{ __('Productos más vendidos') }}</h2>
            <table class="table table-sm mb-0">
                <thead><tr><th>{{ __('Producto') }}</th><th class="text-end">{{ __('Unidades') }}</th><th class="text-end">{{ __('Ventas') }}</th></tr></thead>
                <tbody>
                @forelse ($topProducts as $row)
                    <tr><td>{{ $row->name }} @if ($row->sku)<span class="text-body-secondary small">{{ $row->sku }}</span>@endif</td><td class="text-end">{{ $row->quantity }}</td><td class="text-end text-nowrap">{{ $money($row->revenue) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-body-secondary">{{ __('Sin ventas en este periodo.') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div></div>
    </div>
    <div class="col-lg-5">
        @foreach ([[__('Por forma de pago'), $byPayment], [__('Por país'), $byCountry]] as [$title, $rows])
            <div class="card mb-4"><div class="card-body">
                <h2 class="h6">{{ $title }}</h2>
                <table class="table table-sm mb-0"><tbody>
                @forelse ($rows as $row)
                    <tr><td>{{ $row->label }}</td><td class="text-end">{{ $row->orders }}</td><td class="text-end text-nowrap">{{ $money($row->revenue) }}</td></tr>
                @empty
                    <tr><td class="text-body-secondary">—</td></tr>
                @endforelse
                </tbody></table>
            </div></div>
        @endforeach
    </div>
</div>
@endsection
