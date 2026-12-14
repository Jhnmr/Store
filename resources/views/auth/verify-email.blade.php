@extends('layouts.app')

@section('title', __('Verifica tu correo'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <h1 class="h3 mb-3">{{ __('Verifica tu correo') }}</h1>
        <p>{{ __('Te enviamos un enlace de verificación. Ábrelo para activar tu cuenta.') }}</p>


        <div class="d-flex gap-2">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <button type="submit" class="btn btn-primary">{{ __('Reenviar enlace') }}</button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary">{{ __('Cerrar sesión') }}</button>
            </form>
        </div>
    </div>
</div>
@endsection
