@extends('layouts.admin')

@section('title', __('Mis horas extra'))

@section('content')
<div class="row g-4">
    <div class="col-lg-4 order-lg-2">
        <form method="POST" action="{{ route('admin.overtime.store') }}" class="card card-body" novalidate>
            @csrf
            <h2 class="h6">{{ __('Registrar horas extra') }}</h2>
            <x-field name="worked_on" type="date" :label="__('Día que las trabajaste')" :value="$today" min="{{ $earliest }}" max="{{ $today }}" required />
            <x-field name="hours" type="number" :label="__('Horas')" step="0.25" min="0.25" max="16" inputmode="decimal" required :help="__('Usa decimales para los minutos: 1.5 = una hora y media.')" />
            <x-field name="reason" :label="__('¿Qué hiciste?')" maxlength="255" required />
            <div><button type="submit" class="btn btn-primary">{{ __('Registrar') }}</button></div>
            <p class="small text-body-secondary mt-3 mb-0">{{ __('Puedes registrar hasta :days días hacia atrás. Una persona encargada las revisa.', ['days' => \App\Http\Controllers\Admin\OvertimeController::MAX_DAYS_BACK]) }}</p>
        </form>
    </div>

    <div class="col-lg-8 order-lg-1">
        @include('admin.overtime._month')
        <div class="d-flex gap-4 mb-3">
            <div><div class="small text-body-secondary">{{ __('Aprobadas este mes') }}</div><div class="fs-4 fw-semibold">{{ __(':hours h', ['hours' => rtrim(rtrim(number_format($totals['approved'], 2, '.', ''), '0'), '.')]) }}</div></div>
            <div><div class="small text-body-secondary">{{ __('Por revisar') }}</div><div class="fs-4 fw-semibold">{{ __(':hours h', ['hours' => rtrim(rtrim(number_format($totals['pending'], 2, '.', ''), '0'), '.')]) }}</div></div>
        </div>
        @error('entry')<div class="alert alert-danger">{{ $message }}</div>@enderror

        @forelse ($entries as $entry)
            <div class="card card-body mb-2">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="fw-semibold">{{ $entry->worked_on->format('d/m/Y') }} · {{ __(':hours h', ['hours' => $entry->hoursLabel()]) }}</div>
                        <div class="small">{{ $entry->reason }}</div>
                        @if ($entry->reviewer)
                            <div class="small text-body-secondary">{{ $entry->reviewer->name }}@if ($entry->review_note) — {{ $entry->review_note }}@endif</div>
                        @endif
                    </div>
                    <div class="text-end">
                        @include('admin.overtime._badge')
                        @if ($entry->status === 'pending')
                            <form method="POST" action="{{ route('admin.overtime.destroy', $entry) }}" class="mt-2">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-link text-danger p-0">{{ __('Borrar') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="card card-body text-body-secondary">{{ __('No registraste horas extra en este mes.') }}</div>
        @endforelse
    </div>
</div>
@endsection
