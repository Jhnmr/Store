<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Help\HelpCenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Guías del panel para el personal y acceso a "Pedir ayuda". */
class HelpController extends Controller
{
    public function index(HelpCenter $help): View
    {
        return view('admin.help.index', ['guides' => $help->guides('panel')]);
    }

    public function show(HelpCenter $help, string $slug): View
    {
        $guide = $help->guide('panel', $slug);
        abort_if($guide === null, 404);

        return view('admin.help.show', ['guide' => $guide, 'slug' => $slug, 'guides' => $help->guides('panel')]);
    }

    /** El personal pide ayuda con el mismo formulario de soporte, con el tema "Ayuda con el panel". */
    public function ask(): RedirectResponse
    {
        return to_route('support.create', ['tema' => 'panel']);
    }
}
