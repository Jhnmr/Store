@extends('layouts.admin')

@section('title', __('Monedas y tipo de cambio'))

@section('actions')
    <div class="d-flex gap-2">
        <form method="POST" action="{{ route('admin.currencies.refresh') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Actualizar tipos automáticos ahora') }}</button>
        </form>
        <a href="{{ route('admin.currencies.create') }}" class="btn btn-primary btn-sm">{{ __('Agregar moneda') }}</a>
    </div>
@endsection

@section('content')
<p class="text-body-secondary small">{{ __('Los precios se guardan en :base. El tipo de cambio indica cuántas unidades de cada moneda equivalen a 1 :base.', ['base' => $baseCode]) }}</p>
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Moneda') }}</th><th class="text-end">{{ __('Tipo de cambio') }}</th><th>{{ __('Actualización') }}</th><th>{{ __('Última actualización') }}</th><th></th></tr></thead>
    <tbody>
    @foreach ($currencies as $currency)
        <tr>
            <td>{{ $currency->symbol }} · {{ $currency->code }} <span class="text-body-secondary">{{ $currency->name }}</span>
                @if ($currency->code === $baseCode) <span class="badge text-bg-primary">{{ __('Base') }}</span> @endif</td>
            <td class="text-end font-monospace">{{ rtrim(rtrim((string) $currency->rate, '0'), '.') }}</td>
            <td>{{ $currency->code === $baseCode ? '—' : ($currency->auto_update ? __('Automática') : __('Manual')) }}</td>
            <td class="small text-body-secondary">{{ $currency->rate_updated_at?->format('Y-m-d H:i') ?? '—' }} {{ $currency->rate_source }}</td>
            <td class="text-end"><a href="{{ route('admin.currencies.edit', $currency) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div></div>
@endsection
