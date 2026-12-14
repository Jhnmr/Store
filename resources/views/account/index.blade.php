@extends('layouts.app')

@section('title', __('Mi cuenta'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">{{ __('Mi cuenta') }}</h1>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Cerrar sesión') }}</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 card-title">{{ __('Mis datos') }}</h2>
                <form method="POST" action="{{ route('user-profile-information.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-field name="name" bag="updateProfileInformation" :label="__('Nombre completo')" :value="$user->name" required />
                    <x-field name="email" type="email" bag="updateProfileInformation" :label="__('Correo electrónico')" :value="$user->email" required
                        :help="__('Si cambias el correo tendrás que verificarlo de nuevo.')" />
                    <x-field name="phone" bag="updateProfileInformation" :label="__('Teléfono')" :value="$user->phone" />
                    <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h2 class="h5 card-title">{{ __('Cambiar contraseña') }}</h2>
                <form method="POST" action="{{ route('user-password.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <x-field name="current_password" type="password" bag="updatePassword" :label="__('Contraseña actual')" required autocomplete="current-password" />
                    <x-field name="password" type="password" bag="updatePassword" :label="__('Contraseña nueva')" required autocomplete="new-password"
                        :help="__('Mínimo 10 caracteres, con letras y números.')" />
                    <x-field name="password_confirmation" type="password" bag="updatePassword" :label="__('Repite la contraseña')" required autocomplete="new-password" />
                    <button type="submit" class="btn btn-primary">{{ __('Cambiar contraseña') }}</button>
                </form>
            </div>
        </div>
    </div>
</div>

<p class="text-body-secondary small mt-4">{{ __('Aquí verás tus pedidos cuando la tienda abra.') }}</p>
@endsection
