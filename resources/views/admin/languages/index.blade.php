@extends('layouts.admin')

@section('title', __('Idiomas'))

@section('actions')
    <a href="{{ route('admin.languages.create') }}" class="btn btn-primary btn-sm">{{ __('Agregar idioma') }}</a>
@endsection

@section('content')
<p class="text-body-secondary small">{{ __('Un idioma nuevo necesita su archivo de traducción (lang/código.json). Mientras no exista, los textos se muestran en español.') }}</p>
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Idioma') }}</th><th>{{ __('Código') }}</th><th>{{ __('Traducción') }}</th><th>{{ __('Estado') }}</th><th></th></tr></thead>
    <tbody>
    @foreach ($languages as $language)
        <tr>
            <td>{{ $language->native_name }} <span class="text-body-secondary">({{ $language->name }})</span>
                @if ($language->is_default) <span class="badge text-bg-primary">{{ __('Predeterminado') }}</span> @endif</td>
            <td><code>{{ $language->code }}</code></td>
            <td>{{ file_exists(lang_path($language->code.'.json')) ? __('Sí') : __('Falta el archivo') }}</td>
            <td>{!! $language->active ? '<span class="badge text-bg-success">'.e(__('Activo')).'</span>' : '<span class="badge text-bg-secondary">'.e(__('Inactivo')).'</span>' !!}</td>
            <td class="text-end"><a href="{{ route('admin.languages.edit', $language) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
        </tr>
    @endforeach
    </tbody>
</table>
</div></div>
@endsection
