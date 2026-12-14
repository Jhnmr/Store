@extends('layouts.admin')

@section('title', __('Páginas'))

@section('actions')
    <a href="{{ route('admin.pages.create') }}" class="btn btn-primary btn-sm">{{ __('Crear página') }}</a>
@endsection

@section('content')
<p class="small text-body-secondary">{{ __('Las páginas legales vienen con una plantilla. Revísalas y adáptalas a tu negocio antes de abrir la tienda; no son asesoría legal.') }}</p>
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Título') }}</th><th>{{ __('Dirección') }}</th><th>{{ __('Estado') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($pages as $page)
        <tr>
            <td>{{ $page->translate('title') }} @if ($page->in_footer)<span class="badge text-bg-light border">{{ __('En el pie de página') }}</span>@endif</td>
            <td class="small"><a href="{{ route('pages.show', $page) }}" target="_blank" rel="noopener">/p/{{ $page->slug }}</a></td>
            <td class="small">{{ $page->published ? __('Publicada') : __('Borrador') }}</td>
            <td class="text-end"><a href="{{ route('admin.pages.edit', $page) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="4" class="text-body-secondary">{{ __('No hay páginas.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
@endsection
