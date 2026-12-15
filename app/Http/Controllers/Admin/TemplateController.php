<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\RevisionRecorder;
use App\Support\ActivityLogger;
use App\Support\Settings;
use App\Support\StoreLayout;
use App\Support\StoreTemplates;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Plantillas: cambian con un clic los colores, la letra, los bordes y los bloques del inicio.
 * Lo anterior queda en el Historial, así que se puede deshacer.
 */
class TemplateController extends Controller
{
    public function index(Settings $settings): View
    {
        $current = array_map(fn ($key) => $settings->get('theme.'.$key), StoreTemplates::THEME_KEYS);
        $templates = [];
        foreach (StoreTemplates::TEMPLATES as $key => $template) {
            $templates[$key] = $template + ['active' => $template['theme'] === $current && $settings->get('layout.home') === $template['home']];
        }

        return view('admin.templates.index', ['templates' => $templates]);
    }

    public function apply(string $key, Settings $settings, StoreLayout $layout, RevisionRecorder $history, ActivityLogger $logger): RedirectResponse
    {
        abort_unless(StoreTemplates::exists($key), 404);
        $values = StoreTemplates::values($key);

        $history->recordSettings('template', $values);
        $settings->setMany($values);
        // Si había un borrador en el editor visual, su inicio pasa a ser el de la plantilla (el menú y el pie se conservan).
        if ($layout->hasDraft()) {
            $settings->set('layout.draft', ['home' => $values['layout.home']] + (array) $settings->get('layout.draft', []));
        }
        $name = StoreTemplates::TEMPLATES[$key]['name'];
        $logger->log('template.applied', 'Plantilla aplicada: '.$name, properties: ['template' => $key]);

        return to_route('admin.templates.index')->with('status', __('Plantilla «:name» aplicada. Puedes ajustarla en Diseño y en el Editor visual.', ['name' => __($name)]));
    }
}
