@extends('layouts.app')

@section('title', __('Crear cuenta'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <h1 class="h3 mb-4">{{ __('Crear cuenta') }}</h1>

        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <x-field name="name" :label="__('Nombre completo')" required autofocus autocomplete="name" />
            <x-field name="email" type="email" :label="__('Correo electrónico')" required autocomplete="email" />
            <x-field name="password" type="password" :label="__('Contraseña')" required autocomplete="new-password"
                :help="__('Mínimo 10 caracteres, con letras y números.')" />
            <x-field name="password_confirmation" type="password" :label="__('Repite la contraseña')" required autocomplete="new-password" />

            <button type="submit" class="btn btn-primary w-100 mt-2">{{ __('Crear cuenta') }}</button>
        </form>

        <p class="mt-3 small">
            {{ __('¿Ya tienes cuenta?') }} <a href="{{ route('login') }}">{{ __('Iniciar sesión') }}</a>
        </p>
    </div>
</div>
@endsection
