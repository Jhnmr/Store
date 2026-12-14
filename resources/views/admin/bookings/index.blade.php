@extends('layouts.admin')

@section('title', __('Reservas'))

@section('content')
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="ver" class="form-select form-select-sm">
            <option value="proximas" @selected($view === 'proximas')>{{ __('Próximas') }}</option>
            <option value="todas" @selected($view === 'todas')>{{ __('Todas') }}</option>
        </select>
    </div>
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
<p class="small text-body-secondary">{{ __('Horas en :timezone', ['timezone' => $timezone]) }}</p>

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Fecha y hora') }}</th><th>{{ __('Servicio') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Código') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($bookings as $booking)
        <tr>
            <td class="text-nowrap">{{ $booking->localStart()->format('d/m/Y H:i') }}–{{ $booking->localEnd()->format('H:i') }}</td>
            <td>{{ $booking->product?->translate('name') }}</td>
            <td>{{ $booking->name }}<div class="small text-body-secondary">{{ $booking->phone }}</div></td>
            <td>@include('admin.quotes._status', ['status' => $booking->status, 'label' => $booking->statusLabel()])</td>
            <td class="small">{{ $booking->reference }}</td>
            <td class="text-end"><a href="{{ route('admin.bookings.show', $booking) }}" class="btn btn-sm btn-outline-secondary">{{ __('Abrir') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-body-secondary">{{ __('No hay reservas.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $bookings->links('pagination::bootstrap-5') }}</div>
@endsection
