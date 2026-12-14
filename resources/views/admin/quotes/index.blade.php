@extends('layouts.admin')

@section('title', __('Cotizaciones'))

@section('content')
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('Código, correo o nombre') }}"></div>
    <div class="col-md-3">
        <select name="estado" class="form-select form-select-sm">
            <option value="">{{ __('Todos los estados') }}</option>
            @foreach ($statuses as $key => $label)
                <option value="{{ $key }}" @selected($status === $key)>{{ __($label) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">{{ __('Filtrar') }}</button></div>
</form>

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Código') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Servicio') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Recibida') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($quotes as $quote)
        <tr>
            <td class="fw-semibold">{{ $quote->reference }}</td>
            <td>{{ $quote->name }}<div class="small text-body-secondary">{{ $quote->email }}</div></td>
            <td>{{ $quote->product?->translate('name') ?? '—' }}</td>
            <td>@include('admin.quotes._status', ['status' => $quote->status, 'label' => $quote->statusLabel()])</td>
            <td class="small text-body-secondary">{{ $quote->created_at->diffForHumans() }}</td>
            <td class="text-end"><a href="{{ route('admin.quotes.show', $quote) }}" class="btn btn-sm btn-outline-secondary">{{ __('Abrir') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-body-secondary">{{ __('No hay cotizaciones.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $quotes->links('pagination::bootstrap-5') }}</div>
@endsection
