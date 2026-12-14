@extends('layouts.admin')

@section('title', __('Roles y permisos'))

@section('actions')
    <a href="{{ route('admin.roles.create') }}" class="btn btn-primary btn-sm">{{ __('Agregar rol') }}</a>
@endsection

@section('content')
<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Rol') }}</th><th>{{ __('Permisos') }}</th><th>{{ __('Usuarios') }}</th><th></th></tr></thead>
    <tbody>
    @foreach ($roles as $role)
        <tr>
            <td>{{ $role->name }}</td>
            <td>{{ $role->name === \App\Support\Permissions::ROLE_ADMIN ? __('Todos') : $role->permissions_count }}</td>
            <td>{{ $role->users_count }}</td>
            <td class="text-end">
                @if ($role->name !== \App\Support\Permissions::ROLE_ADMIN)
                    <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a>
                @endif
                @unless (in_array($role->name, $protected, true))
                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="d-inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Eliminar') }}</button>
                    </form>
                @endunless
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div></div>
@endsection
