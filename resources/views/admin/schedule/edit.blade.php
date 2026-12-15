@extends('layouts.admin')

@section('title', __('Horario y vacaciones'))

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
            <x-check name="closed_notice" :label="__('Avisar en la tienda los días que no trabajamos')" :checked="$rules['closed_notice']" />
            <p class="form-text mt-n1">{{ __('Los días sin horario y los bloqueados, los clientes ven: «Hoy no trabajamos. Puedes comprar igual: revisaremos tu pedido el…» con el siguiente día de trabajo.') }}</p>
            <div><button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button></div>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card card-body">
            <h2 class="h6">{{ __('Días sin atención y vacaciones') }}</h2>
            <p class="small text-body-secondary">{{ __('Feriados, vacaciones o días sin atención. No se podrá reservar en ellos y la tienda avisará que los pedidos se revisan al volver.') }}</p>
            <form method="POST" action="{{ route('admin.schedule.block') }}" class="row g-2 mb-3" novalidate>
                @csrf
                <div class="col-6">
                    <label for="block-date" class="form-label small mb-1">{{ __('Desde') }}</label>
                    <input type="date" id="block-date" name="date" required min="{{ now()->format('Y-m-d') }}" value="{{ old('date') }}" class="form-control form-control-sm @error('date') is-invalid @enderror">
                </div>
                <div class="col-6">
                    <label for="block-until" class="form-label small mb-1">{{ __('Hasta (opcional)') }}</label>
                    <input type="date" id="block-until" name="until" min="{{ now()->format('Y-m-d') }}" value="{{ old('until') }}" class="form-control form-control-sm @error('until') is-invalid @enderror">
                </div>
                <div class="col-sm-8"><input type="text" name="reason" maxlength="120" value="{{ old('reason') }}" class="form-control form-control-sm" placeholder="{{ __('Motivo (opcional), p. ej. Vacaciones') }}" aria-label="{{ __('Motivo') }}"></div>
                <div class="col-sm-4"><button class="btn btn-sm btn-outline-primary w-100">{{ __('Bloquear') }}</button></div>
                @error('date')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
                @error('until')<div class="col-12 text-danger small">{{ $message }}</div>@enderror
            </form>
            <ul class="list-group list-group-flush">
                @forelse ($blocked as $group)
                    <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                        <span>
                            @if ($group['days'] === 1)
                                {{ $group['from']->date->format('d/m/Y') }}
                            @else
                                {{ __(':from al :to', ['from' => $group['from']->date->format('d/m/Y'), 'to' => $group['to']->date->format('d/m/Y')]) }}
                                <span class="badge text-bg-light border">{{ trans_choice(':count día|:count días', $group['days'], ['count' => $group['days']]) }}</span>
                            @endif
                            <span class="text-body-secondary small">{{ $group['reason'] }}</span>
                        </span>
                        <form method="POST" action="{{ $group['days'] === 1 ? route('admin.schedule.unblock', $group['from']) : route('admin.schedule.unblock-range') }}">
                            @csrf
                            @method('DELETE')
                            @if ($group['days'] > 1)
                                <input type="hidden" name="from" value="{{ $group['from']->date->format('Y-m-d') }}">
                                <input type="hidden" name="to" value="{{ $group['to']->date->format('Y-m-d') }}">
                            @endif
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
