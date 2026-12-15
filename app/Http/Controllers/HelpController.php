<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\Help\HelpCenter;
use Illuminate\Contracts\View\View;

/** Centro de ayuda para compradores. */
class HelpController extends Controller
{
    public function index(HelpCenter $help): View
    {
        return view('help.index', [
            'guides' => $help->guides('clientes'),
            'pages' => Page::query()->published()->orderBy('sort')->get(['slug', 'title']),
        ]);
    }

    public function show(HelpCenter $help, string $slug): View
    {
        $guide = $help->guide('clientes', $slug);
        abort_if($guide === null, 404);

        return view('help.show', ['guide' => $guide, 'slug' => $slug, 'guides' => $help->guides('clientes')]);
    }
}
