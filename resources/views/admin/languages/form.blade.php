@extends('layouts.admin')

@section('title', $language->exists ? __('Editar idioma') : __('Agregar idioma'))

@section('content')
<form method="POST" action="{{ $language->exists ? route('admin.languages.update', $language) : route('admin.languages.store') }}" class="card card-body" style="max-width: 560px" novalidate>
    @csrf
    @if ($language->exists) @method('PUT') @endif

    <x-field name="code" :label="__('Código')" :value="$language->code" required :help="__('Código ISO de 2 letras, p. ej. es, en, fr')" />
    <x-field name="name" :label="__('Nombre en español')" :value="$language->name" required />
    <x-field name="native_name" :label="__('Nombre en el propio idioma')" :value="$language->native_name" required />
    <x-field name="sort" type="number" min="0" :label="__('Orden')" :value="$language->sort" />
    <x-check name="active" :label="__('Activo (visible en el selector de idioma)')" :checked="$language->active" />
    <x-check name="is_default" :label="__('Idioma predeterminado')" :checked="$language->is_default" />

    <div class="mt-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.languages.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>
@endsection
