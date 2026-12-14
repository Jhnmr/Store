@extends('layouts.admin')

@section('title', __('Pedidos'))

@section('content')
<ul class="nav nav-pills small mb-3 gap-1">
    <li class="nav-item"><a href="{{ route('admin.orders.index') }}" @class(['nav-link py-1', 'active' => ! $status])>{{ __('Todos') }}</a></li>
    @foreach ($statuses as $key => $label)
        <li class="nav-item"><a href="{{ route('admin.orders.index', ['estado' => $key]) }}" @class(['nav-link py-1', 'active' => $status === $key])>{{ __($label) }} <span class="badge text-bg-light border">{{ $counts[$key] ?? 0 }}</span></a></li>
    @endforeach
    <li class="nav-item ms-md-auto"><a href="{{ route('admin.orders.index', ['pago' => 'under_review']) }}" @class(['nav-link py-1', 'active' => $payment === 'under_review'])>{{ __('Comprobantes por revisar') }} <span class="badge {{ $toReview > 0 ? 'text-bg-warning' : 'text-bg-light border' }}">{{ $toReview }}</span></a></li>
</ul>
<form method="GET" class="row g-2 mb-3">
    @if ($status)<input type="hidden" name="estado" value="{{ $status }}">@endif
    @if ($payment)<input type="hidden" name="pago" value="{{ $payment }}">@endif
    <div class="col-md-4"><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('Número, correo, teléfono o nombre') }}"></div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">{{ __('Buscar') }}</button></div>
</form>

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Pedido') }}</th><th>{{ __('Fecha') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Entrega') }}</th><th>{{ __('Estado') }}</th><th class="text-end">{{ __('Total') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($orders as $order)
        <tr>
            <td class="fw-semibold">{{ $order->reference }}<div class="small text-body-secondary">{{ trans_choice(':count artículo|:count artículos', $order->items_count, ['count' => $order->items_count]) }}</div></td>
            <td class="small">{{ $order->created_at->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i') }}</td>
            <td>{{ $order->name }}<div class="small text-body-secondary">{{ $order->phone }}</div></td>
            <td class="small">{{ $order->region_name ?? $order->shipping_label }}</td>
            <td>@include('admin.orders._status', ['order' => $order])<div class="small text-body-secondary">{{ $order->paymentStatusLabel() }}</div></td>
            <td class="text-end small text-nowrap">{{ $order->money($order->total) }}</td>
            <td class="text-end"><a href="{{ route('admin.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary">{{ __('Abrir') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-body-secondary">{{ __('No hay pedidos.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $orders->links('pagination::bootstrap-5') }}</div>
@endsection
