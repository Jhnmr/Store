@extends('layouts.app')

@section('title', __('Iniciar sesión'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <h1 class="h3 mb-4">{{ __('Iniciar sesión') }}</h1>

        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <x-field name="email" type="email" :label="__('Correo electrónico')" required autofocus autocomplete="email" />
            <x-field name="password" type="password" :label="__('Contraseña')" required autocomplete="current-password" />
            <x-check name="remember" :label="__('Mantener la sesión iniciada')" />

            <button type="submit" class="btn btn-primary w-100 mt-2">{{ __('Entrar') }}</button>
        </form>

        <div class="d-flex justify-content-between mt-3 small">
            <a href="{{ route('password.request') }}">{{ __('¿Olvidaste tu contraseña?') }}</a>
            <a href="{{ route('register') }}">{{ __('Crear cuenta') }}</a>
        </div>
    </div>
</div>
@endsection
