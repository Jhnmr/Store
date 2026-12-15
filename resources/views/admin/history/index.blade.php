@extends('layouts.admin')

@section('title', __('Historial').' · '.$title)

@section('actions')
    <a href="{{ $back }}" class="btn btn-outline-secondary">{{ __('Volver') }}</a>
@endsection

@section('content')
@php
    $tz = \App\Models\Booking::timezone();
@endphp
<p class="text-body-secondary small">{{ __('Cada vez que alguien guarda un cambio, anotamos cómo estaba antes. Puedes volver a cualquiera de estas versiones; lo que hay ahora también queda guardado, por si te arrepientes.') }}
    @if ($subject && in_array($area, ['product', 'category', 'location'], true)) {{ __('Las fotos no se guardan en el historial.') }} @endif</p>
@error('revision')<div class="alert alert-danger">{{ $message }}</div>@enderror

@forelse ($revisions as $revision)
    @php
        $now = $history->current($revision);
        $changed = collect($now)->keys()->filter(fn ($key) => json_encode($history->valueIn($revision, $key)) !== json_encode($now[$key]));
    @endphp
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <div class="fw-semibold">{{ __('Antes del cambio del :date', ['date' => $revision->created_at->setTimezone($tz)->format('d/m/Y H:i')]) }}</div>
                    <div class="small text-body-secondary">
                        {{ $revision->user?->name ?? __('Sistema') }}
                        @if ($revision->restored_from_id) · <span class="badge text-bg-light border">{{ __('al volver a otra versión') }}</span> @endif
                    </div>
                </div>
                @if ($changed->isNotEmpty())
                    <form method="POST" action="{{ route('admin.history.restore', $revision) }}" data-confirm="{{ __('¿Volver a esta versión? Lo que hay ahora queda guardado en el historial.') }}">
                        @csrf
                        <input type="hidden" name="volver" value="historial">
                        <button type="submit" class="btn btn-sm btn-primary">{{ __('Volver a esta versión') }}</button>
                    </form>
                @endif
            </div>
            @if ($changed->isEmpty())
                <p class="small text-body-secondary mb-0">{{ __('Igual que ahora.') }}</p>
            @else
                <div class="table-responsive">
                    <table class="table table-sm small align-middle mb-0">
                        <thead><tr><th>{{ __('Campo') }}</th><th>{{ __('En esta versión') }}</th><th>{{ __('Ahora') }}</th></tr></thead>
                        <tbody>
                            @foreach ($changed as $key)
                                @php
                                    $old = $history->valueIn($revision, $key);
                                @endphp
                                <tr>
                                    <td class="text-nowrap">{{ \App\Services\History\RevisionRecorder::label($key) }}</td>
                                    <td>
                                        @if (is_string($old) && preg_match('/^#[0-9a-f]{3,6}$/i', $old))<span class="d-inline-block rounded border align-middle me-1" style="width: 1rem; height: 1rem; background: {{ $old }}"></span>@endif
                                        {{ \App\Services\History\RevisionRecorder::display($old) }}
                                    </td>
                                    <td class="text-body-secondary">
                                        @if (is_string($now[$key]) && preg_match('/^#[0-9a-f]{3,6}$/i', $now[$key]))<span class="d-inline-block rounded border align-middle me-1" style="width: 1rem; height: 1rem; background: {{ $now[$key] }}"></span>@endif
                                        {{ \App\Services\History\RevisionRecorder::display($now[$key]) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="card card-body text-body-secondary">{{ __('Todavía no hay cambios guardados.') }}</div>
@endforelse
{{ $revisions->links() }}
@endsection
