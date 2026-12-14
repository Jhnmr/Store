<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\StoreProfile;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

/** Exportar e importar el perfil de la tienda para clonarla en otra instalación. */
class StoreProfileController extends Controller
{
    public function edit(): View
    {
        return view('admin.profile.edit');
    }

    public function export(StoreProfile $profile, Settings $settings, ActivityLogger $logger): Response
    {
        $logger->log('profile.exported', 'Perfil de la tienda exportado');
        $json = json_encode($profile->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $filename = 'perfil-'.(Str::slug((string) $settings->get('name')) ?: 'tienda').'-'.now()->format('Y-m-d').'.json';

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function import(Request $request, StoreProfile $profile, ActivityLogger $logger): RedirectResponse
    {
        $request->validate(['profile' => ['required', 'file', 'max:4096']]);
        $data = json_decode((string) file_get_contents($request->file('profile')->getRealPath()), true);

        try {
            $result = $profile->import(is_array($data) ? $data : []);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['profile' => $e->getMessage()]);
        }

        $logger->log('profile.imported', 'Perfil de la tienda importado', properties: $result);

        return to_route('admin.profile.edit')->with('status', __('Perfil importado: :settings ajustes, :countries países, :languages idiomas, :pages páginas.', $result));
    }
}
