@extends('layouts.app')

@section('title', __('Recuperar contraseña'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <h1 class="h3 mb-3">{{ __('Recuperar contraseña') }}</h1>
        <p class="text-body-secondary">{{ __('Escribe tu correo y te enviaremos un enlace para crear una contraseña nueva.') }}</p>

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf
            <x-field name="email" type="email" :label="__('Correo electrónico')" required autofocus autocomplete="email" />
            <button type="submit" class="btn btn-primary w-100">{{ __('Enviar enlace') }}</button>
        </form>
    </div>
</div>
@endsection
