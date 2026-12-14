@extends('layouts.admin')

@section('title', __('Países'))

@section('actions')
    <a href="{{ route('admin.countries.create') }}" class="btn btn-primary btn-sm">{{ __('Agregar país') }}</a>
@endsection

@section('content')
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr>
        <th>{{ __('País') }}</th><th>{{ __('Moneda') }}</th><th>{{ __('Impuesto') }}</th><th>{{ __('Idioma') }}</th><th>{{ __('Estado') }}</th><th></th>
    </tr></thead>
    <tbody>
    @foreach ($countries as $country)
        <tr>
            <td>{{ $country->localizedName() }} <span class="text-body-secondary">({{ $country->code }})</span>
                @if ($country->is_default) <span class="badge text-bg-primary">{{ __('Predeterminado') }}</span> @endif</td>
            <td>{{ $country->currency->code }}</td>
            <td>{{ $country->tax_name }} {{ rtrim(rtrim((string) $country->tax_rate, '0'), '.') }} %</td>
            <td>{{ $country->default_locale }}</td>
            <td>{!! $country->active ? '<span class="badge text-bg-success">'.e(__('Activo')).'</span>' : '<span class="badge text-bg-secondary">'.e(__('Inactivo')).'</span>' !!}</td>
            <td class="text-end"><a href="{{ route('admin.countries.edit', $country) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div></div>
@endsection
