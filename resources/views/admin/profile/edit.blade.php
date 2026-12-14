@extends('layouts.admin')

@section('title', __('Clonar la tienda'))

@section('content')
<div style="max-width: 760px">
    <p>{{ __('El perfil guarda lo que define a la tienda: nombre, tipo de negocio, contacto, diseño con logo e ícono, países, monedas, idiomas y páginas. Úsalo para crear otra tienda con la misma base (por ejemplo, una de zapatos o de servicios) o como copia de tu configuración.') }}</p>
    <p class="small text-body-secondary">{{ __('No incluye productos, pedidos, clientes ni los datos de tus cuentas de pago.') }}</p>

    <div class="card card-body mb-4">
        <h2 class="h6">{{ __('Exportar') }}</h2>
        <div><a href="{{ route('admin.profile.export') }}" class="btn btn-outline-primary">{{ __('Descargar perfil (JSON)') }}</a></div>
    </div>

    <form method="POST" action="{{ route('admin.profile.import') }}" enctype="multipart/form-data" class="card card-body" data-confirm="{{ __('Importar reemplaza el diseño, los ajustes y las páginas con los del archivo. ¿Continuar?') }}" novalidate>
        @csrf
        <h2 class="h6">{{ __('Importar') }}</h2>
        <p class="small text-body-secondary">{{ __('Reemplaza los ajustes, el diseño y las páginas con los del archivo; agrega o actualiza países, monedas e idiomas. Los productos y pedidos no cambian.') }}</p>
        <x-field name="profile" type="file" :label="__('Archivo de perfil')" accept="application/json,.json" />
        <div><button type="submit" class="btn btn-primary">{{ __('Importar perfil') }}</button></div>
    </form>
</div>
@endsection
