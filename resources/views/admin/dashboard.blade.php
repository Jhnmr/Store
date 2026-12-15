@extends('layouts.admin')

@section('title', __('Inicio'))

@section('content')
@php($pendingSteps = collect($steps)->where('done', false))
@if ($pendingSteps->isNotEmpty())
    {{-- Primeros pasos: desaparece cuando la tienda está lista. --}}
    <div class="card mb-4 border-primary-subtle">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <h2 class="h6 mb-0">{{ __('Primeros pasos para dejar lista tu tienda') }}</h2>
                <span class="small text-body-secondary">{{ __(':done de :total listos', ['done' => count($steps) - $pendingSteps->count(), 'total' => count($steps)]) }}</span>
            </div>
            <div class="progress mb-3" role="progressbar" aria-label="{{ __('Primeros pasos') }}" aria-valuenow="{{ count($steps) - $pendingSteps->count() }}" aria-valuemin="0" aria-valuemax="{{ count($steps) }}" style="height: 6px">
                <div class="progress-bar" style="width: {{ round((count($steps) - $pendingSteps->count()) / count($steps) * 100) }}%"></div>
            </div>
            <ul class="list-unstyled mb-0 row row-cols-1 row-cols-md-2 g-1">
                @foreach ($steps as $step)
                    <li class="col d-flex align-items-center gap-2">
                        @if ($step['done'])
                            <span class="text-success" aria-hidden="true">✓</span>
                            <span class="text-body-secondary text-decoration-line-through">{{ $step['label'] }}</span>
                            <span class="visually-hidden">{{ __('Listo') }}</span>
                        @else
                            <span class="text-body-tertiary" aria-hidden="true">○</span>
                            <a href="{{ $step['url'] }}">{{ $step['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@if ($checks !== [])
    {{-- Salud de la cuenta: semáforo con lo que necesita atención. --}}
    @php($scoreColor = $score >= 90 ? 'success' : ($score >= 60 ? 'warning' : 'danger'))
    <div class="card mb-4">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <div class="rounded-circle border border-4 border-{{ $scoreColor }} d-flex align-items-center justify-content-center fw-bold fs-5" style="width: 64px; height: 64px">{{ $score }}</div>
                <div>
                    <h2 class="h6 mb-0">{{ __('Salud de la cuenta') }}</h2>
                    <div class="small text-body-secondary">
                        {{ $score >= 90 ? __('Tu tienda está al día. ¡Bien hecho!') : ($score >= 60 ? __('Hay algunas cosas por atender.') : __('Hay clientes esperando: atiende lo marcado en rojo primero.')) }}
                    </div>
                </div>
            </div>
            <ul class="list-group list-group-flush">
                @foreach (collect($checks)->sortBy(fn ($check) => ['danger' => 0, 'warning' => 1, 'ok' => 2][$check['status']]) as $check)
                    <li class="list-group-item px-0 d-flex align-items-center gap-2">
                        <span class="badge rounded-pill text-bg-{{ ['ok' => 'success', 'warning' => 'warning', 'danger' => 'danger'][$check['status']] }}" style="width: .8rem; height: .8rem; padding: 0">
                            <span class="visually-hidden">{{ ['ok' => __('Bien'), 'warning' => __('Atención'), 'danger' => __('Urgente')][$check['status']] }}</span>
                        </span>
                        <span class="flex-grow-1">{{ $check['label'] }}</span>
                        @if ($check['url'])
                            <a href="{{ $check['url'] }}" class="small text-nowrap">{{ $check['detail'] }} →</a>
                        @else
                            <span class="small text-body-secondary text-end">{{ $check['detail'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

@if ($pending !== [])
    <div class="row g-3 mb-4">
        @foreach ($pending as [$label, $count, $url])
            <div class="col-6 col-md-4 col-xl-3">
                <a href="{{ $url }}" class="card h-100 text-decoration-none {{ $count > 0 ? 'border-warning' : '' }}">
                    <div class="card-body py-2">
                        <div class="small text-body-secondary">{{ $label }}</div>
                        <div class="fs-4 fw-semibold text-body">{{ $count }}</div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endif

@if ($sales)
    <div class="card card-body mb-4">
        <div class="d-flex flex-wrap gap-4 mb-3">
            <div><div class="small text-body-secondary">{{ __('Ventas (30 días)') }}</div><div class="fs-4 fw-semibold">{{ $money($sales['summary']['revenue']) }}</div></div>
            <div><div class="small text-body-secondary">{{ __('Cobrado') }}</div><div class="fs-4 fw-semibold">{{ $money($sales['summary']['collected']) }}</div></div>
            <div><div class="small text-body-secondary">{{ __('Pedidos') }}</div><div class="fs-4 fw-semibold">{{ $sales['summary']['orders'] }}</div></div>
            <div class="ms-auto align-self-center"><a href="{{ route('admin.reports.index') }}" class="btn btn-sm btn-outline-secondary">{{ __('Ver reportes') }}</a></div>
        </div>
        @include('admin.reports._chart', ['daily' => $sales['daily'], 'maxDaily' => $sales['maxDaily']])
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach ([
        ['customers', __('Clientes')],
        ['staff', __('Personal')],
        ['countries', __('Países activos')],
        ['languages', __('Idiomas activos')],
    ] as [$key, $label])
        <div class="col-6 col-lg-3">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-body-secondary small">{{ $label }}</div>
                    <div class="fs-3 fw-semibold">{{ number_format($stats[$key]) }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h6 card-title">{{ __('Tipos de cambio') }}</h2>
                <table class="table table-sm mb-0">
                    <tbody>
                    @foreach ($currencies as $currency)
                        <tr>
                            <td>{{ $currency->code }}</td>
                            <td class="text-end">{{ rtrim(rtrim((string) $currency->rate, '0'), '.') }}</td>
                            <td class="text-end text-body-secondary small">
                                {{ $currency->auto_update ? __('Automático') : __('Manual') }}
                                @if ($currency->rate_updated_at) · {{ $currency->rate_updated_at->diffForHumans() }} @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($activity->isNotEmpty())
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <h2 class="h6 card-title">{{ __('Actividad reciente') }}</h2>
                    @include('admin.activity.table', ['logs' => $activity])
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
