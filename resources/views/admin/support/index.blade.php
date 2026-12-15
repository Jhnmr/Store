@extends('layouts.admin')

@section('title', __('Soporte'))

@section('content')
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
    <ul class="nav nav-pills">
        @foreach (\App\Models\SupportTicket::STATUSES + ['todas' => 'Todas'] as $key => $statusLabel)
            <li class="nav-item">
                <a href="{{ route('admin.support.index', ['estado' => $key]) }}" @class(['nav-link py-1', 'active' => $status === $key])>
                    {{ $key === 'open' ? __('Por responder') : __($statusLabel) }}
                    @if ($key !== 'todas')<span class="badge text-bg-light border ms-1">{{ $counts[$key] ?? 0 }}</span>@endif
                </a>
            </li>
        @endforeach
    </ul>
    <form method="GET" class="d-flex gap-2">
        <input type="hidden" name="estado" value="{{ $status }}">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="{{ __('Código, correo o asunto') }}" aria-label="{{ __('Buscar') }}">
        <button class="btn btn-sm btn-outline-secondary">{{ __('Buscar') }}</button>
    </form>
</div>

@if ($tickets->isEmpty())
    <div class="card card-body text-center text-body-secondary">{{ __('No hay solicitudes aquí.') }}</div>
@else
    <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>{{ __('Código') }}</th><th>{{ __('Asunto') }}</th><th>{{ __('Cliente') }}</th><th>{{ __('Tema') }}</th><th>{{ __('Último mensaje') }}</th><th>{{ __('Estado') }}</th></tr></thead>
            <tbody>
            @foreach ($tickets as $ticket)
                <tr>
                    <td><a href="{{ route('admin.support.show', $ticket) }}">{{ $ticket->reference }}</a></td>
                    <td>{{ $ticket->subject }} @if ($ticket->internal)<span class="badge text-bg-secondary ms-1">{{ __('Interno') }}</span>@endif</td>
                    <td class="small">{{ $ticket->name }}<div class="text-body-secondary">{{ $ticket->email }}</div></td>
                    <td class="small">{{ $ticket->categoryLabel() }}</td>
                    <td class="small text-nowrap">{{ $ticket->last_message_at?->diffForHumans() }}</td>
                    <td><span class="badge text-bg-{{ $ticket->statusColor() }}">{{ $ticket->statusLabel() }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div></div>
    <div class="mt-3">{{ $tickets->links() }}</div>
@endif
@endsection
