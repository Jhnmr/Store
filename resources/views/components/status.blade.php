@php
    // Fortify guarda claves en lugar de mensajes; aquí se traducen.
    $status = match (session('status')) {
        null => null,
        'verification-link-sent' => __('Te enviamos un enlace nuevo.'),
        'profile-information-updated' => __('Datos guardados.'),
        'password-updated' => __('Contraseña actualizada.'),
        default => session('status'),
    };
@endphp
@if ($status)
    <div class="alert alert-success" role="status">{{ $status }}</div>
@endif
@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
@foreach (['updateProfileInformation', 'updatePassword'] as $bag)
    @if ($errors->getBag($bag)->any())
        <div class="alert alert-danger" role="alert">{{ $errors->getBag($bag)->first() }}</div>
    @endif
@endforeach
