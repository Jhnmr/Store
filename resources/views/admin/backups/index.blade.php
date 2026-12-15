@extends('layouts.admin')

@section('title', __('Copias de seguridad'))

@section('actions')
    <div class="d-flex flex-wrap gap-2">
        @include('admin.history._button', ['area' => 'backups'])
        <form method="POST" action="{{ route('admin.backups.store') }}" data-confirm="{{ __('¿Crear una copia ahora? Puede tardar un par de minutos.') }}">
            @csrf
            <button type="submit" class="btn btn-primary">{{ __('Crear copia ahora') }}</button>
        </form>
    </div>
@endsection

@section('content')
<p class="text-body-secondary">{{ __('Cada día se guarda sola una copia con la base de datos y los archivos subidos: fotos, logo y comprobantes. Sirve para recuperar la tienda si algo se daña.') }}</p>
<div class="alert alert-warning small">{{ __('Una copia trae todos los datos de tus clientes. Descárgala solo en un equipo de confianza y no la compartas.') }}</div>

<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card card-body h-100">
        <h2 class="h6">{{ __('Cuántas copias guardar') }}</h2>
        <form method="POST" action="{{ route('admin.backups.settings') }}" class="d-flex flex-wrap gap-2 align-items-end">
            @csrf
            @method('PUT')
            <div>
                <label for="keep" class="form-label small">{{ __('Copias a guardar') }}</label>
                <div class="input-group">
                    <input type="number" min="1" max="90" class="form-control" id="keep" name="keep" value="{{ old('keep', $keep) }}" required style="max-width: 7rem;">
                    <span class="input-group-text">{{ __('días') }}</span>
                </div>
            </div>
            <button type="submit" class="btn btn-outline-primary">{{ __('Guardar') }}</button>
        </form>
        <p class="small text-body-secondary mt-2 mb-0">{{ __('Se hace una copia por día. Las más viejas se borran solas.') }}</p>
    </div></div>
    <div class="col-md-6"><div class="card card-body h-100">
        <h2 class="h6">{{ __('Copia fuera del servidor') }}</h2>
        @if ($copyPath && $copyPathWritable)
            <p class="mb-1"><span class="badge text-bg-success">{{ __('Activa') }}</span></p>
            <p class="small text-body-secondary mb-0">{{ __('Cada copia se guarda también en la carpeta :path.', ['path' => $copyPath]) }}</p>
        @elseif ($copyPath)
            <p class="mb-1"><span class="badge text-bg-danger">{{ __('No funciona') }}</span></p>
            <p class="small text-body-secondary mb-0">{{ __('La carpeta :path no existe o la tienda no puede escribir en ella.', ['path' => $copyPath]) }}</p>
        @else
            <p class="mb-1"><span class="badge text-bg-secondary">{{ __('Sin configurar') }}</span></p>
            <p class="small text-body-secondary mb-0">{{ __('Si el servidor se pierde, se pierden también las copias que están en él. Mira en la guía cómo guardar una copia en otro disco o en Google Drive.') }}</p>
        @endif
    </div></div>
</div>

<div class="card"><div class="table-responsive">
<table class="table align-middle mb-0">
    <thead><tr><th>{{ __('Fecha') }}</th><th class="d-none d-md-table-cell">{{ __('Copia') }}</th><th class="text-end">{{ __('Tamaño') }}</th>@if ($copyPath)<th>{{ __('Fuera del servidor') }}</th>@endif<th></th></tr></thead>
    <tbody>
    @forelse ($files as $file)
        <tr>
            <td class="small text-nowrap">{{ \Illuminate\Support\Carbon::createFromTimestamp($file['created_at'])->setTimezone(\App\Models\Booking::timezone())->format('d/m/Y H:i') }}
                <div class="text-body-secondary">{{ \Illuminate\Support\Carbon::createFromTimestamp($file['created_at'])->diffForHumans() }}</div></td>
            <td class="small font-monospace d-none d-md-table-cell">{{ $file['name'] }}</td>
            <td class="small text-end text-nowrap">{{ \Illuminate\Support\Number::fileSize($file['size'], 1) }}</td>
            @if ($copyPath)
                <td class="small">{{ $file['copied'] ? '✓ '.__('Sí') : '—' }}</td>
            @endif
            <td class="text-end">
                <div class="d-flex flex-column flex-sm-row gap-1 justify-content-end align-items-end">
                    <a href="{{ route('admin.backups.download', $file['name']) }}" class="btn btn-sm btn-outline-secondary">{{ __('Descargar') }}</a>
                    @if (count($files) > 1)
                        <form method="POST" action="{{ route('admin.backups.destroy', $file['name']) }}" data-confirm="{{ __('¿Borrar esta copia? No se puede recuperar.') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Borrar') }}</button>
                        </form>
                    @endif
                </div>
            </td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-body-secondary">{{ __('Todavía no hay copias. Pulsa «Crear copia ahora» o espera a la copia de esta noche.') }}</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
@endsection
