@extends('layouts.admin')

@section('title', __('Usuarios'))

@section('content')
<form method="GET" class="row g-2 mb-3">
    <div class="col-md-4"><input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="{{ __('Buscar por nombre o correo') }}"></div>
    <div class="col-md-3">
        <select name="rol" class="form-select form-select-sm">
            <option value="">{{ __('Todos los roles') }}</option>
            @foreach ($roles as $name)
                <option value="{{ $name }}" @selected($role === $name)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-sm btn-outline-secondary">{{ __('Filtrar') }}</button></div>
</form>

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Nombre') }}</th><th>{{ __('Correo') }}</th><th>{{ __('Roles') }}</th><th>{{ __('Estado') }}</th><th>{{ __('Último acceso') }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($users as $user)
        <tr>
            <td>{{ $user->name }}</td>
            <td>{{ $user->email }} @unless ($user->email_verified_at) <span class="badge text-bg-warning">{{ __('Sin verificar') }}</span> @endunless</td>
            <td>@foreach ($user->roles as $r) <span class="badge text-bg-light border">{{ $r->name }}</span> @endforeach</td>
            <td>{!! $user->active ? '<span class="badge text-bg-success">'.e(__('Activo')).'</span>' : '<span class="badge text-bg-secondary">'.e(__('Inactivo')).'</span>' !!}</td>
            <td class="small text-body-secondary">{{ $user->last_login_at?->diffForHumans() ?? '—' }}</td>
            <td class="text-end"><a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-secondary">{{ __('Editar') }}</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="text-body-secondary">{{ __('No hay usuarios.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $users->links('pagination::bootstrap-5') }}</div>
@endsection
