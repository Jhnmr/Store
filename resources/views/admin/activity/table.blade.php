<div class="table-responsive">
<table class="table table-sm align-middle">
    <thead>
        <tr>
            <th>{{ __('Fecha') }}</th>
            <th>{{ __('Usuario') }}</th>
            <th>{{ __('Acción') }}</th>
            <th>{{ __('Detalle') }}</th>
            <th>{{ __('IP') }}</th>
        </tr>
    </thead>
    <tbody>
    @forelse ($logs as $log)
        <tr>
            <td class="text-nowrap small">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
            <td class="small">{{ $log->user?->email ?? '—' }}</td>
            <td><code class="small">{{ $log->action }}</code></td>
            <td class="small">{{ $log->description }}</td>
            <td class="small text-body-secondary">{{ $log->ip }}</td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-body-secondary">{{ __('Sin actividad.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div>
