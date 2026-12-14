@extends('layouts.admin')

@section('title', __('Inicio'))

@section('content')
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
