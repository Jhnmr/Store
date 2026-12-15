<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Backups\BackupFiles;
use App\Services\History\RevisionRecorder;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Copias de seguridad desde el panel. Traen todos los datos de la tienda (clientes, pedidos, contraseñas
 * cifradas), así que solo las ve quien tiene el permiso de copias, y cada descarga queda en Actividad.
 */
class BackupController extends Controller
{
    public function index(BackupFiles $backups): View
    {
        return view('admin.backups.index', [
            'files' => $backups->all(),
            'keep' => $backups->keep(),
            'copyPath' => $backups->copyPath(),
            'copyPathWritable' => $backups->copyPathWritable(),
        ]);
    }

    /** "Crear copia ahora". */
    public function store(ActivityLogger $logger): RedirectResponse
    {
        @set_time_limit(600);
        $code = Artisan::call('store:backup');
        $logger->log('backup.created', 'Copia de seguridad creada desde el panel');

        if ($code !== 0) {
            return to_route('admin.backups.index')->withErrors(['backup' => __('La copia no se pudo completar. Revisa el registro de errores del servidor.')]);
        }

        return to_route('admin.backups.index')->with('status', __('Copia de seguridad creada.'));
    }

    public function download(string $name, BackupFiles $backups, ActivityLogger $logger): BinaryFileResponse
    {
        $path = $backups->path($name) ?? abort(404);
        $logger->log('backup.downloaded', 'Copia de seguridad descargada: '.$name);

        return response()->download($path, $name, ['Content-Type' => 'application/zip', 'Cache-Control' => 'no-store']);
    }

    public function destroy(string $name, BackupFiles $backups, ActivityLogger $logger): RedirectResponse
    {
        $path = $backups->path($name) ?? abort(404);
        if (count($backups->all()) <= 1) {
            return back()->withErrors(['backup' => __('No se puede borrar la única copia que hay.')]);
        }
        unlink($path);
        $logger->log('backup.deleted', 'Copia de seguridad borrada: '.$name);

        return to_route('admin.backups.index')->with('status', __('Copia borrada.'));
    }

    /** Cuántas copias guardar. */
    public function settings(Request $request, Settings $settings, RevisionRecorder $history): RedirectResponse
    {
        $data = $request->validate(['keep' => ['required', 'integer', 'min:1', 'max:90']], [], ['keep' => __('Copias a guardar')]);
        $values = ['backups.keep' => (int) $data['keep']];
        $history->recordSettings('backups', $values);
        $settings->setMany($values);

        return to_route('admin.backups.index')->with('status', __('Guardado. Las copias que sobren se borran en la próxima copia.'));
    }
}
