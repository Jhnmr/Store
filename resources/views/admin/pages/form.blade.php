@extends('layouts.admin')

@section('title', $page->exists ? $page->translate('title') : __('Crear página'))

@section('actions')
    @if ($page->exists)
        @include('admin.history._button', ['area' => 'page', 'id' => $page->id])
    @endif
@endsection

@section('content')
<form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" class="card card-body mb-4" style="max-width: 960px" novalidate>
    @csrf
    @if ($page->exists) @method('PUT') @endif
    <div class="row">
        <div class="col-md-8"><x-field name="slug" :label="__('Dirección (/p/...)')" :value="$page->slug" maxlength="80" :help="__('Se genera del título si la dejas vacía.')" /></div>
        <div class="col-md-4"><x-field name="sort" type="number" min="0" :label="__('Orden')" :value="$page->sort" /></div>
    </div>
    <p class="small text-body-secondary">{{ __('Formato: ## para un subtítulo, **negrita**, - para listas y [texto](https://...) para enlaces. Puedes usar :placeholders y se reemplazan con los datos de la tienda.', ['placeholders' => implode(' ', $placeholders)]) }}</p>
    @foreach ($languages as $language)
        <fieldset class="border rounded p-3 mb-3">
            <legend class="fs-6 w-auto px-1 mb-0">{{ $language->native_name }}</legend>
            <x-field :name="'title['.$language->code.']'" :label="__('Título')" :value="$page->title[$language->code] ?? null" maxlength="120" />
            <div class="mb-3">
                <label for="body-{{ $language->code }}" class="form-label">{{ __('Contenido') }}</label>
                <textarea id="body-{{ $language->code }}" name="body[{{ $language->code }}]" rows="14" class="form-control font-monospace small @error('body.'.$language->code) is-invalid @enderror">{{ old('body.'.$language->code, $page->body[$language->code] ?? '') }}</textarea>
                @error('body.'.$language->code)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <x-field :name="'meta_description['.$language->code.']'" :label="__('Descripción para buscadores (opcional)')" :value="$page->meta_description[$language->code] ?? null" maxlength="160" />
        </fieldset>
    @endforeach
    <input type="hidden" name="published" value="0">
    <x-check name="published" :label="__('Publicada')" :checked="$page->published" />
    <input type="hidden" name="in_footer" value="0">
    <x-check name="in_footer" :label="__('Mostrar enlace en el pie de página')" :checked="$page->in_footer" />
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.pages.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>
@if ($page->exists)
    <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" data-confirm="{{ __('¿Borrar esta página?') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Borrar página') }}</button>
    </form>
@endif
@endsection
