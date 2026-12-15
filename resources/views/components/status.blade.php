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
{{-- Avisos tipo "toast": los de éxito desaparecen solos; los errores se quedan también arriba del contenido. --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toasts" aria-live="polite" aria-atomic="false">
    @php
        // "Deshacer" justo después de guardar algo con historial (ver RevisionRecorder).
        $undo = session('undo') && request()->routeIs('admin.*') ? \App\Models\Revision::query()->find(session('undo')) : null;
        if ($undo && ! app(\App\Services\History\RevisionRecorder::class)->canManage(auth()->user(), $undo->area)) {
            $undo = null;
        }
    @endphp
    @if ($status)
        <div class="toast align-items-center text-bg-success border-0" role="status" data-autoshow @if ($undo) data-bs-autohide="false" @endif>
            <div class="d-flex">
                <div class="toast-body">{{ $status }}</div>
                @if ($undo)
                    <form method="POST" action="{{ route('admin.history.restore', $undo) }}" class="m-auto">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-light">{{ __('Deshacer') }}</button>
                    </form>
                @endif
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="{{ __('Cerrar') }}"></button>
            </div>
        </div>
    @endif
</div>
@php
    $uiLabels = [
        'close' => __('Cerrar'),
        'offline' => __('Sin conexión a internet. Puedes seguir mirando esta página; lo que envíes tendrá que esperar a que vuelva la conexión.'),
        'online' => __('La conexión volvió.'),
        'offlineSaved' => __('Sin conexión: lo guardamos y se agregará a tu carrito cuando vuelva internet.'),
        'offlineQueued' => __('Volvió la conexión: agregamos al carrito :count producto(s) que elegiste sin internet.'),
        'offlineSubmit' => __('No hay conexión a internet. Revisa tu wifi o datos e inténtalo de nuevo cuando vuelva.'),
        'imageTooBig' => __('La imagen «:name» pesa demasiado aun después de achicarla. Usa una foto de menos de :size MB.'),
        'imageResized' => __('Achicamos :count imagen(es) para que suban más rápido.'),
    ];
@endphp
<script type="application/json" id="ui-labels">@json($uiLabels)</script>
@if ($errors->any())
    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
@endif
@foreach (['updateProfileInformation', 'updatePassword'] as $bag)
    @if ($errors->getBag($bag)->any())
        <div class="alert alert-danger" role="alert">{{ $errors->getBag($bag)->first() }}</div>
    @endif
@endforeach
