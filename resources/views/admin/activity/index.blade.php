@extends('layouts.admin')

@section('title', __('Actividad'))

@section('content')
<form method="GET" class="row g-2 mb-3">
    <div class="col-auto">
        <select name="accion" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">{{ __('Todas las acciones') }}</option>
            @foreach ($actions as $item)
                <option value="{{ $item }}" @selected($action === $item)>{{ $item }}</option>
            @endforeach
        </select>
    </div>
</form>

@include('admin.activity.table')
{{ $logs->links('pagination::bootstrap-5') }}
@endsection
