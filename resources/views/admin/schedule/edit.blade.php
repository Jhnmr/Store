@extends('layouts.admin')

@section('title', __('Horario de atención'))

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('admin.schedule.update') }}" class="card card-body" novalidate>
            @csrf
            @method('PUT')
            <h2 class="h6">{{ __('Horario semanal') }}</h2>
            <p class="small text-body-secondary">{{ __('Escribe los tramos como 08:00-12:00, separados por comas. Deja vacío el día que no atiendes.') }}</p>
            @foreach ($weekdays as $index => $dayName)
                @php
                    $value = ($hours[$index] ?? collect())->map(fn ($hour) => substr($hour->opens_at, 0, 5).'-'.substr($hour->closes_at, 0, 5))->implode(', ');
                @endphp
                <div class="row align-items-center mb-2">
                    <label for="hours-{{ $index }}" class="col-sm-3 col-form-label">{{ __($dayName) }}</label>
                    <div class="col-sm-9">
                        <input type="text" id="hours-{{ $index }}" name="hours[{{ $index }}]" value="{{ old('hours.'.$index, $value) }}" placeholder="{{ __('Cerrado') }}"
                            class="form-control form-control-sm @error('hours.'.$index) is-invalid @enderror">
                        @error('hours.'.$index)<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            @endforeach

            <h2 class="h6 mt-4">{{ __('Reglas de las reservas') }}</h2>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="timezone" class="form-label">{{ __('Zona horaria') }}</label>
                    <select id="timezone" name="timezone" class="form-select">
                        @foreach ($timezones as $timezone)
                            <option value="{{ $timezone }}" @selected(old('timezone', $rules['timezone']) === $timezone)>{{ $timezone }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label for="slot_minutes" class="form-label">{{ __('Mostrar horas cada') }}</label>
                    <select id="slot_minutes" name="slot_minutes" class="form-select">
                        @foreach ([15, 30, 60] as $minutes)
                            <option value="{{ $minutes }}" @selected((int) old('slot_minutes', $rules['slot_minutes']) === $minutes)>{{ $minutes }} {{ __('minutos') }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4"><x-field name="capacity" type="number" min="1" max="50" :label="__('Reservas a la vez')" :value="$rules['capacity']" :help="__('Cuántos equipos o personas atienden al mismo tiempo.')" /></div>
                <div class="col-md-4"><x-field name="min_notice_hours" type="number" min="0" max="720" :label="__('Anticipación mínima (horas)')" :value="$rules['min_notice_hours']" /></div>
                <div class="col-md-4"><x-field name="max_days_ahead" type="number" min="1" max="365" :label="__('Reservar hasta (días)')" :value="$rules['max_days_ahead']" /></div>
            </div>
            <x-field name="notifications_email" type="email" :label="__('Correo para avisos de cotizaciones y reservas')" :value="$rules['notifications_email']" :help="__('Si lo dejas vacío se usa el correo de contacto de la tienda.')" />
            <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card card-body">
            <h2 class="h6">{{ __('Días bloqueados') }}</h2>
            <p class="small text-body-secondary">{{ __('Feriados, vacaciones o días sin atención. No se podrá reservar en ellos.') }}</p>
            <form method="POST" action="{{ route('admin.schedule.block') }}" class="row g-2 mb-3" novalidate>
                @csrf
                <div class="col-sm-5"><input type="date" name="date" required min="{{ now()->format('Y-m-d') }}" class="form-control form-control-sm @error('date') is-invalid @enderror" aria-label="{{ __('Fecha') }}"></div>
                <div class="col-sm-5"><input type="text" name="reason" maxlength="120" class="form-control form-control-sm" placeholder="{{ __('Motivo (opcional)') }}"></div>
                <div class="col-sm-2"><button class="btn btn-sm btn-outline-primary w-100">{{ __('Bloquear') }}</button></div>
            </form>
            <ul class="list-group list-group-flush">
                @forelse ($blocked as $day)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>{{ $day->date->format('d/m/Y') }} <span class="text-body-secondary small">{{ $day->reason }}</span></span>
                        <form method="POST" action="{{ route('admin.schedule.unblock', $day) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-link text-danger">{{ __('Quitar') }}</button>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-body-secondary small">{{ __('No hay días bloqueados.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
