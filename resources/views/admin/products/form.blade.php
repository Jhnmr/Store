@extends('layouts.admin')

@section('title', $product->exists ? __('Editar producto') : __('Agregar producto'))

@section('actions')
    <div class="d-flex gap-2">
        @if ($product->exists)
            @include('admin.history._button', ['area' => 'product', 'id' => $product->id])
        @endif
        @if ($product->exists && $product->active)
            <a href="{{ route('catalog.product', $product) }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">{{ __('Ver en la tienda') }}</a>
        @endif
    </div>
@endsection

@section('content')
@php
    $languageNames = $languages->pluck('native_name')->implode(' | ');
@endphp
<form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card card-body mb-4">
                <h2 class="h6 mb-3">{{ __('Información') }}</h2>
                <div class="row">
                    @foreach ($languages as $language)
                        <div class="col-md"><x-field :name="'name['.$language->code.']'" :label="__('Nombre').' ('.$language->native_name.')'" :value="$product->name[$language->code] ?? null" maxlength="150" /></div>
                    @endforeach
                </div>
                @foreach ($languages as $language)
                    <x-field :name="'short_description['.$language->code.']'" :label="__('Resumen').' ('.$language->native_name.')'" :value="$product->short_description[$language->code] ?? null" maxlength="300" />
                @endforeach
                @foreach ($languages as $language)
                    <div class="mb-3">
                        <label for="description-{{ $language->code }}" class="form-label">{{ __('Descripción') }} ({{ $language->native_name }})</label>
                        <textarea id="description-{{ $language->code }}" name="description[{{ $language->code }}]" rows="5" maxlength="10000" class="form-control">{{ old('description.'.$language->code, $product->description[$language->code] ?? null) }}</textarea>
                    </div>
                @endforeach
            </div>

            <div class="card card-body mb-4">
                <h2 class="h6">{{ __('Opciones (talla, color...)') }}</h2>
                <p class="small text-body-secondary">{{ __('Se crea una variante por cada combinación, cada una con su propio stock. Escribe cada texto en todos los idiomas separados por |, en este orden:') }} <strong>{{ $languageNames }}</strong>. {{ __('Ejemplo: "Color | Color" y los valores "Negro | Black", uno por línea. Deja todo vacío si el producto no tiene opciones.') }}</p>
                <div class="row g-3">
                    @foreach ($optionRows as $index => $row)
                        <div class="col-md-4">
                            <x-field :name="'options['.$index.'][name]'" :label="__('Opción').' '.($index + 1)" :value="$row['name']" maxlength="120" />
                            <label for="option-values-{{ $index }}" class="form-label small">{{ __('Valores (uno por línea)') }}</label>
                            <textarea id="option-values-{{ $index }}" name="options[{{ $index }}][values]" rows="5" class="form-control form-control-sm @error('options.'.$index.'.values') is-invalid @enderror">{{ old('options.'.$index.'.values', $row['values']) }}</textarea>
                        </div>
                    @endforeach
                </div>
                @if ($product->exists)
                    <p class="small text-body-secondary mt-3 mb-0">{{ __('Cambiar las opciones conserva el stock de las combinaciones que siguen existiendo. Las que desaparecen y tienen historial se desactivan.') }}</p>
                @endif
            </div>

            <div class="card card-body mb-4">
                <h2 class="h6">{{ __('Imágenes') }}</h2>
                @if ($product->exists && $product->images->isNotEmpty())
                    <div class="row g-3 mb-3">
                        @foreach ($product->images as $image)
                            <div class="col-6 col-md-3">
                                <img src="{{ $image->url() }}" alt="" class="img-fluid rounded border mb-1 w-100 object-fit-cover" style="aspect-ratio: 1">
                                <div class="form-check small">
                                    <input class="form-check-input" type="radio" name="cover_image" value="{{ $image->id }}" id="cover-{{ $image->id }}" @checked($loop->first)>
                                    <label class="form-check-label" for="cover-{{ $image->id }}">{{ __('Portada') }}</label>
                                </div>
                                <div class="form-check small">
                                    <input class="form-check-input" type="checkbox" name="remove_images[]" value="{{ $image->id }}" id="remove-{{ $image->id }}">
                                    <label class="form-check-label" for="remove-{{ $image->id }}">{{ __('Quitar') }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
                <input type="file" name="images[]" multiple accept="image/png,image/jpeg,image/webp" class="form-control @error('images') is-invalid @enderror @error('images.*') is-invalid @enderror">
                <div class="form-text">{{ __('Hasta :max imágenes de 5 MB (PNG, JPG o WebP). Se reducen y convierten a WebP, sin metadatos.', ['max' => $maxImages]) }}</div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-body mb-4">
                <h2 class="h6 mb-3">{{ __('Organización') }}</h2>
                <div class="mb-3">
                    <label for="type" class="form-label">{{ __('Tipo') }}</label>
                    <select id="type" name="type" class="form-select">
                        <option value="physical" @selected(old('type', $product->type) === 'physical')>{{ __('Producto físico') }}</option>
                        <option value="service" @selected(old('type', $product->type) === 'service')>{{ __('Servicio') }}</option>
                    </select>
                    <div class="form-text">{{ __('Los servicios no llevan inventario ni peso.') }}</div>
                </div>
                <div class="mb-3">
                    <label for="service_mode" class="form-label">{{ __('Si es un servicio, cómo se contrata') }}</label>
                    <select id="service_mode" name="service_mode" class="form-select @error('service_mode') is-invalid @enderror">
                        @foreach (\App\Models\Product::SERVICE_MODES as $mode => $label)
                            <option value="{{ $mode }}" @selected(old('service_mode', $product->service_mode ?? 'quote') === $mode)>{{ __($label) }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="duration_minutes" type="number" min="15" max="1440" step="15" :label="__('Duración de cada reserva (minutos)')" :value="$product->duration_minutes"
                    :help="__('Solo para servicios con reserva. El precio del producto es el precio desde.')" />
                <div class="mb-3">
                    <label for="category_id" class="form-label">{{ __('Categoría') }}</label>
                    <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                        @foreach ($tree as $row)
                            <option value="{{ $row['category']->id }}" @selected((int) old('category_id', $product->category_id) === $row['category']->id)>{{ str_repeat('— ', $row['depth']) }}{{ $row['category']->translate('name') }}</option>
                        @endforeach
                    </select>
                </div>
                <x-field name="brand" :label="__('Marca')" :value="$product->brand" maxlength="80" />
                <x-check name="active" :label="__('Activo (visible en la tienda)')" :checked="$product->active" />
                <x-check name="featured" :label="__('Destacado en el inicio')" :checked="$product->featured" />
            </div>

            <div class="card card-body mb-4">
                <h2 class="h6 mb-3">{{ __('Precio') }}</h2>
                <x-field name="price" type="number" step="0.01" min="0" :label="__('Precio en :currency', ['currency' => app(\App\Support\Settings::class)->get('base_currency', 'USD')])" :value="$product->price" />
                <x-field name="compare_at_price" type="number" step="0.01" min="0" :label="__('Precio anterior (opcional)')" :value="$product->compare_at_price" :help="__('Si es mayor que el precio, se muestra como descuento.')" />
            </div>

            <div class="card card-body mb-4">
                <h2 class="h6 mb-3">{{ __('Inventario y envío') }}</h2>
                <x-check name="track_inventory" :label="__('Controlar inventario')" :checked="$product->track_inventory" />
                @unless ($product->exists)
                    <x-field name="initial_stock" type="number" min="0" :label="__('Stock inicial por variante')" value="0" />
                @endunless
                <x-field name="weight_grams" type="number" min="0" :label="__('Peso (gramos)')" :value="$product->weight_grams" :help="__('Se usará para calcular el envío.')" />
            </div>

            <button type="submit" class="btn btn-primary w-100">{{ __('Guardar') }}</button>
        </div>
    </div>
</form>

@if ($product->exists)
    <form method="POST" action="{{ route('admin.products.variants', $product) }}" class="card mt-4" novalidate>
        @csrf
        @method('PUT')
        <div class="card-body pb-0">
            <h2 class="h6">{{ __('Variantes') }}</h2>
            <p class="small text-body-secondary">{{ __('Deja el precio vacío para usar el del producto. El stock se cambia desde Inventario, donde queda el historial.') }}</p>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>{{ __('Combinación') }}</th><th>{{ __('SKU') }}</th><th>{{ __('Precio propio') }}</th><th>{{ __('Stock') }}</th><th>{{ __('Activa') }}</th><th></th></tr></thead>
                <tbody>
                @foreach ($product->variants as $variant)
                    @php
                        $retired = str_starts_with($variant->option_key, 'retired-');
                    @endphp
                    <tr @class(['text-body-secondary' => $retired])>
                        <td>{{ $variant->label() ?: __('Única') }} @if ($retired) <span class="badge text-bg-secondary">{{ __('Retirada') }}</span> @endif</td>
                        <td><input type="text" name="variants[{{ $variant->id }}][sku]" value="{{ old('variants.'.$variant->id.'.sku', $variant->sku) }}" maxlength="64" class="form-control form-control-sm @error('variants.'.$variant->id.'.sku') is-invalid @enderror"></td>
                        <td style="max-width: 140px"><input type="number" step="0.01" min="0" name="variants[{{ $variant->id }}][price]" value="{{ old('variants.'.$variant->id.'.price', $variant->price) }}" class="form-control form-control-sm" placeholder="{{ number_format((float) $product->price, 2, '.', '') }}"></td>
                        <td>{{ $product->track_inventory ? $variant->stock : '—' }}</td>
                        <td><input type="checkbox" class="form-check-input" name="variants[{{ $variant->id }}][active]" value="1" @checked($variant->active) @disabled($retired) aria-label="{{ __('Activa') }}"></td>
                        <td class="text-end">
                            @if ($product->track_inventory)
                                <a href="{{ route('admin.inventory.show', $variant) }}" class="btn btn-sm btn-outline-secondary">{{ __('Inventario') }}</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <div class="card-body"><button type="submit" class="btn btn-outline-primary">{{ __('Guardar variantes') }}</button></div>
    </form>

    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-4" data-confirm="{{ __('¿Eliminar este producto? Dejará de verse en la tienda.') }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger">{{ __('Eliminar producto') }}</button>
    </form>
@endif
@endsection
