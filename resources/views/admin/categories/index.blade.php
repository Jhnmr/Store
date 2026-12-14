@extends('layouts.admin')

@section('title', __('Categorías'))

@section('actions')
    <a href="{{ route('admin.categories.create') }}" class="btn btn-primary">{{ __('Agregar categoría') }}</a>
@endsection

@section('content')
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Nombre') }}</th><th>{{ __('Productos') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Orden') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($tree as $row)
        @php
            $category = $row['category'];
        @endphp
        <tr>
            <td>
                <span style="padding-left: {{ $row['depth'] * 1.5 }}rem">@if ($row['depth'] > 0)<span class="text-body-secondary">└</span> @endif{{ $category->translate('name') }}</span>
                <div class="small text-body-secondary" style="padding-left: {{ $row['depth'] * 1.5 }}rem">/tienda/{{ $category->slug }}</div>
            </td>
            <td>{{ $counts[$category->id] ?? 0 }}</td>
            <td>{!! $category->active ? '<span class="badge text-bg-success">'.e(__('Activa')).'</span>' : '<span class="badge text-bg-secondary">'.e(__('Inactiva')).'</span>' !!}</td>
            <td>{{ $category->sort }}</td>
            <td class="text-end text-nowrap">
                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a>
                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" class="d-inline" data-confirm="{{ __('¿Eliminar esta categoría?') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Eliminar') }}</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-body-secondary">{{ __('Aún no hay categorías.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
@endsection
