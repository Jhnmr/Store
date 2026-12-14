@extends('layouts.admin')

@section('title', $role->exists ? __('Editar rol') : __('Agregar rol'))

@section('content')
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="card card-body" style="max-width: 640px" novalidate>
    @csrf
    @if ($role->exists) @method('PUT') @endif

    <x-field name="name" :label="__('Nombre del rol')" :value="$role->name" required
        :readonly="in_array($role->name, \App\Support\Permissions::protectedRoles(), true)" />

    <h2 class="h6 mt-2">{{ __('Permisos') }}</h2>
    @foreach ($permissions as $permission => $description)
        <x-check name="permissions[]" :value="$permission" :label="__($description)" :checked="in_array($permission, $selected, true)"
            :disabled="! auth()->user()->can($permission)" />
    @endforeach

    <div class="mt-2">
        <button type="submit" class="btn btn-primary">{{ __('Guardar') }}</button>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-link">{{ __('Cancelar') }}</a>
    </div>
</form>
@endsection
