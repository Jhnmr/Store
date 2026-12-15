@extends('layouts.admin')

@section('title', $category->exists ? __('Editar categoría') : __('Agregar categoría'))

@section('actions')
    @if ($category->exists)
        @include('admin.history._button', ['area' => 'category', 'id' => $category->id])
    @endif
@endsection

@section('content')
<form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="card card-body" style="max-width: 760px" novalidate>
    @csrf
    @if ($category->exists) @method('PUT') @endif

    <div class="row">
        @foreach ($languages as $language)
            <div class="col-md"><x-field :name="'name['.$language->code.']'" :label="__('Nombre').' ('.$language->native_name.')'" :value="$category->name[$language->code] ?? null" maxlength="100" /></div>
        @endforeach
    </div>

    @foreach ($languages as $language)
        <div class="mb-3">
            <label for="description-{{ $language->code }}" class="form-label">{{ __('Descripción') }} ({{ $language->native_name }})</label>
            <textarea id="description-{{ $language->code }}" name="description[{{ $language->code }}]" rows="2" maxlength="2000" class="form-control">{{ old('description.'.$language->code, $category->description[$language->code] ?? null) }}</textarea>
        </div>
    @endforeach

    <div class="row">
        <div class="col-md-8 mb-3">
            <label for="parent_id" class="form-label">{{ __('Categoría superior') }}</label>
            <select id="parent_id" name="parent_id" class="form-select">
                <option value="">{{ __('Ninguna (categoría principal)') }}</option>
                @foreach ($parents as $row)
                    <option value="{{ $row['category']->id }}" @selected((int) old('parent_id', $category->parent_id) === $row['category']->id)>{{ str_repeat('— ', $row['depth']) }}{{ $row['category']->translate('name') }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4"><x-field name="sort" type="number" min="0" :label="__('Orden')" :value="$category->sort ?? 0" /></div>
    </div>

    <div class="mb-3">
        <label for="image" class="form-label">{{ __('Imagen') }}</label>
        @if ($category->image)
            <div class="mb-2 d-flex align-items-center gap-3">
                <img src="{{ asset('storage/'.$category->image) }}" alt="" height="64" class="rounded border">
                <x-check name="remove_image" :label="__('Quitar imagen')" />
            </div>
        @endif
        <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp" data-max-bytes="4194304" class="form-control @error('image') is-invalid @enderror">
        <div class="form-text">{{ __('PNG, JPG o WebP de hasta 4 MB. Se convierte a WebP.') }}</div>
    </div>

    <x-check name="active" :label="__('Activa (visible en la tienda)')" :checked="$category->active" />

    <div class="mt-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.categories.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>
@endsection
