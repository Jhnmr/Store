@extends('layouts.admin')

@section('title', $user->name)

@section('content')
<form method="POST" action="{{ route('admin.users.update', $user) }}" class="card card-body" style="max-width: 560px">
    @csrf
    @method('PUT')
    <p class="mb-3">{{ $user->email }}</p>

    <h2 class="h6">{{ __('Roles') }}</h2>
    @foreach ($roles as $role)
        <x-check name="roles[]" :value="$role->name" :label="$role->name" :checked="$user->hasRole($role->name)" />
    @endforeach

    <hr>
    <x-check name="active" :label="__('Cuenta activa (puede iniciar sesión)')" :checked="$user->active" />

    <div class="mt-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>
@endsection
