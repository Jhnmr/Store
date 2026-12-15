@extends('layouts.admin')

@section('title', __('Horas extra del equipo'))

@section('actions')
    <a href="{{ route('admin.overtime-review.excel', ['mes' => $month->format('Y-m')]) }}" class="btn btn-outline-secondary">{{ __('Descargar Excel del mes') }}</a>
@endsection

@section('content')
@php($h = fn ($hours) => rtrim(rtrim(number_format((float) $hours, 2, '.', ''), '0'), '.'))
@include('admin.overtime._month')

<div class="card mb-4">
    <div class="card-body pb-0"><h2 class="h6">{{ __('Total del mes por persona') }}</h2></div>
    @if ($summary === [])
        <div class="card-body pt-0 text-body-secondary small">{{ __('Nadie registró horas extra en este mes.') }}</div>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th class="ps-3">{{ __('Persona') }}</th><th class="text-end">{{ __('Aprobadas') }}</th><th class="text-end">{{ __('Por revisar') }}</th><th class="text-end pe-3">{{ __('Rechazadas') }}</th></tr></thead>
                <tbody>
                    @foreach ($summary as $row)
                        <tr>
                            <td class="ps-3"><a href="{{ request()->fullUrlWithQuery(['persona' => $row['user_id'], 'page' => null]) }}">{{ $row['name'] }}</a></td>
                            <td class="text-end fw-semibold">{{ $h($row['approved']) }}</td>
                            <td class="text-end">{{ $h($row['pending']) }}</td>
                            <td class="text-end text-body-secondary pe-3">{{ $h($row['rejected']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<form method="GET" class="d-flex flex-wrap gap-2 mb-3">
    <input type="hidden" name="mes" value="{{ $month->format('Y-m') }}">
    <label for="estado" class="visually-hidden">{{ __('Estado') }}</label>
    <select id="estado" name="estado" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        <option value="">{{ __('Todos los estados') }}</option>
        @foreach ($statuses as $key => $label)
            <option value="{{ $key }}" @selected($status === $key)>{{ __($label) }}</option>
        @endforeach
    </select>
    <label for="persona" class="visually-hidden">{{ __('Persona') }}</label>
    <select id="persona" name="persona" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
        <option value="">{{ __('Todo el equipo') }}</option>
        @foreach ($people as $user)
            <option value="{{ $user->id }}" @selected($person === $user->id)>{{ $user->name }}</option>
        @endforeach
    </select>
    <noscript><button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Filtrar') }}</button></noscript>
</form>
@error('decision')<div class="alert alert-danger">{{ $message }}</div>@enderror
@error('review_note')<div class="alert alert-danger">{{ $message }}</div>@enderror

@forelse ($entries as $entry)
    <div class="card card-body mb-2">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <div class="fw-semibold">{{ $entry->user?->name }} · {{ $entry->worked_on->format('d/m/Y') }} · {{ __(':hours h', ['hours' => $entry->hoursLabel()]) }}</div>
                <div class="small">{{ $entry->reason }}</div>
                @if ($entry->reviewer)
                    <div class="small text-body-secondary">{{ __('Revisó: :name', ['name' => $entry->reviewer->name]) }}@if ($entry->review_note) — {{ $entry->review_note }}@endif</div>
                @endif
            </div>
            <div>@include('admin.overtime._badge')</div>
        </div>
        <form method="POST" action="{{ route('admin.overtime-review.update', $entry) }}" class="d-flex flex-wrap gap-2 mt-2">
            @csrf
            @method('PUT')
            @if ($entry->status === 'pending')
                <input type="text" name="review_note" maxlength="255" class="form-control form-control-sm" style="max-width: 20rem" placeholder="{{ __('Nota (obligatoria si rechazas)') }}" aria-label="{{ __('Nota') }}">
                <button type="submit" name="decision" value="approved" class="btn btn-sm btn-success">{{ __('Aprobar') }}</button>
                <button type="submit" name="decision" value="rejected" class="btn btn-sm btn-outline-danger">{{ __('Rechazar') }}</button>
            @else
                <button type="submit" name="decision" value="pending" class="btn btn-sm btn-link p-0">{{ __('Volver a revisar') }}</button>
            @endif
        </form>
    </div>
@empty
    <div class="card card-body text-body-secondary">{{ __('No hay registros con estos filtros.') }}</div>
@endforelse
{{ $entries->links() }}
@endsection
