@extends('layouts.admin')

@section('title', __('Editor visual'))

@push('head')
    @vite('resources/js/editor.js')
@endpush

@section('actions')
    <div class="d-flex flex-wrap gap-2">
        @include('admin.history._button', ['area' => 'layout'])
        <form method="POST" action="{{ route('admin.editor.discard') }}" data-confirm="{{ __('¿Descartar el borrador y volver a lo publicado?') }}" data-editor-discard @if (! $hasDraft) hidden @endif>
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger">{{ __('Descartar borrador') }}</button>
        </form>
        <form method="POST" action="{{ route('admin.editor.publish') }}">
            @csrf
            <button type="submit" class="btn btn-primary">{{ __('Publicar') }}</button>
        </form>
    </div>
@endsection

@section('content')
<script type="application/json" id="editor-config">@json($config)</script>
<div class="row g-4" id="layout-editor">
    <div class="col-lg-5">
        <ul class="nav nav-pills mb-3 gap-1" role="tablist">
            <li class="nav-item"><button type="button" class="nav-link active" data-section="home">{{ __('Inicio') }}</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-section="menu">{{ __('Menú') }}</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-section="footer">{{ __('Pie de página') }}</button></li>
        </ul>
        <p class="small text-body-secondary">{{ __('Arrastra los bloques con ⠿ (o usa las flechas) para cambiar el orden. Los cambios se guardan solos como borrador; la tienda cambia cuando pulsas «Publicar».') }}</p>

        <div data-blocks class="d-grid gap-2 mb-3"></div>

        <div class="card card-body">
            <label for="add-block" class="form-label small fw-semibold mb-1">{{ __('Agregar un bloque') }}</label>
            <div class="input-group">
                <select id="add-block" class="form-select" data-add-type></select>
                <button type="button" class="btn btn-outline-primary" data-add>{{ __('Agregar') }}</button>
            </div>
        </div>
        <p class="small mt-2 mb-0" data-status role="status" aria-live="polite">{{ $hasDraft ? __('Tienes un borrador sin publicar.') : '' }}</p>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-semibold">{{ __('Vista previa') }}</span>
                <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Tamaño de la vista previa') }}">
                    <button type="button" class="btn btn-outline-secondary active" data-device="phone" aria-pressed="true">{{ __('Celular') }}</button>
                    <button type="button" class="btn btn-outline-secondary" data-device="desktop" aria-pressed="false">{{ __('Computadora') }}</button>
                </div>
            </div>
            <div class="card-body bg-body-tertiary p-2" data-preview-frame style="overflow: hidden">
                <iframe title="{{ __('Vista previa') }}" data-preview style="border: 0; background: #fff; display: block; margin: 0 auto; transform-origin: top left"></iframe>
            </div>
        </div>
    </div>
</div>
@endsection
