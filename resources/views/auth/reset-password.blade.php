@extends('layouts.app')

@section('title', __('Nueva contraseña'))

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <h1 class="h3 mb-4">{{ __('Nueva contraseña') }}</h1>

        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $request->route('token') }}">
            <x-field name="email" type="email" :label="__('Correo electrónico')" :value="$request->query('email')" required autocomplete="email" />
            <x-field name="password" type="password" :label="__('Contraseña nueva')" required autocomplete="new-password"
                :help="__('Mínimo 10 caracteres, con letras y números.')" />
            <x-field name="password_confirmation" type="password" :label="__('Repite la contraseña')" required autocomplete="new-password" />
            <button type="submit" class="btn btn-primary w-100">{{ __('Guardar contraseña') }}</button>
        </form>
    </div>
</div>
@endsection
