<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Language;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Catalog\ImageUploader;
use App\Services\History\RevisionRecorder;
use App\Support\ActivityLogger;
use App\Support\Settings;
use App\Support\StoreLayout;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Editor visual: ordenar arrastrando los bloques del inicio, el menú y el pie de página.
 * Los cambios se guardan solos como borrador (layout.draft) y se ven en la vista previa;
 * la tienda cambia recién al pulsar "Publicar".
 */
class LayoutEditorController extends Controller
{
    public function index(StoreLayout $layout): View
    {
        $types = [];
        foreach (StoreLayout::TYPES as $section => $sectionTypes) {
            foreach ($sectionTypes as $type => $definition) {
                $fields = [];
                foreach ($definition['fields'] as $field => $kind) {
                    [$base, $a, $b] = array_pad(explode(':', $kind), 3, null);
                    $fields[] = [
                        'name' => $field,
                        'kind' => $base,
                        'label' => __(StoreLayout::FIELD_LABELS[$field] ?? $field),
                        'min' => $base === 'number' ? (int) $a : null,
                        'max' => $base === 'number' ? (int) $b : null,
                        'options' => $base === 'select' ? collect(explode('|', (string) $a))->mapWithKeys(fn ($option) => [$option => __(StoreLayout::OPTION_LABELS[$option] ?? $option)]) : null,
                    ];
                }
                $types[$section][$type] = ['label' => __($definition['label']), 'fields' => $fields];
            }
        }

        return view('admin.editor.index', [
            'config' => [
                'layout' => $layout->draft(),
                'types' => $types,
                'languages' => Language::query()->where('active', true)->orderBy('sort')->get(['code', 'native_name'])->map(fn ($language) => ['code' => $language->code, 'name' => $language->native_name])->values(),
                'pages' => Page::query()->orderBy('sort')->get(['slug', 'title'])->map(fn ($page) => ['value' => $page->slug, 'label' => $page->translate('title')])->values(),
                'categories' => Category::query()->orderBy('sort')->get(['slug', 'name'])->map(fn ($category) => ['value' => $category->slug, 'label' => $category->translate('name')])->values(),
                'urls' => [
                    'draft' => route('admin.editor.draft'),
                    'image' => route('admin.editor.image'),
                    'preview' => route('home', ['vista-previa' => 1]),
                    'storage' => asset('storage'),
                ],
                'labels' => [
                    'saving' => __('Guardando borrador...'),
                    'saved' => __('Borrador guardado. Revísalo en la vista previa y pulsa «Publicar».'),
                    'error' => __('No se pudo guardar el borrador. Revisa tu conexión.'),
                    'up' => __('Subir'), 'down' => __('Bajar'), 'edit' => __('Editar'), 'remove' => __('Quitar'),
                    'visible' => __('Visible'), 'hidden' => __('Oculto'), 'drag' => __('Arrastra para mover'),
                    'confirmRemove' => __('¿Quitar este bloque?'), 'none' => __('— Elige —'), 'upload' => __('Subir imagen'),
                    'uploading' => __('Subiendo...'), 'removeImage' => __('Quitar imagen'), 'empty' => __('No hay bloques. Agrega uno abajo.'),
                ],
            ],
            'hasDraft' => $layout->hasDraft(),
        ]);
    }

    /** Guarda el borrador (lo manda el editor solo, cada vez que cambias algo). */
    public function draft(Request $request, Settings $settings): JsonResponse
    {
        $locales = Language::query()->pluck('code')->all();
        $draft = [];
        foreach (StoreLayout::SECTIONS as $section) {
            $draft[$section] = StoreLayout::sanitize($section, $request->input($section, []), $locales);
        }
        $settings->set('layout.draft', $draft);

        return response()->json(['ok' => true, 'layout' => $draft]);
    }

    public function publish(Settings $settings, StoreLayout $layout, RevisionRecorder $history, ActivityLogger $logger): RedirectResponse
    {
        if (! $layout->hasDraft()) {
            return back()->with('status', __('No hay cambios para publicar.'));
        }
        $draft = $layout->draft();
        $values = ['layout.home' => $draft['home'], 'layout.menu' => $draft['menu'], 'layout.footer' => $draft['footer']];
        $history->recordSettings('layout', $values);
        $settings->setMany($values);
        $this->forgetDraft($settings);
        $logger->log('layout.published', 'Editor visual: cambios publicados');

        return to_route('admin.editor.index')->with('status', __('¡Publicado! La tienda ya muestra los cambios.'));
    }

    public function discard(Settings $settings): RedirectResponse
    {
        $this->forgetDraft($settings);

        return to_route('admin.editor.index')->with('status', __('Borrador descartado.'));
    }

    /** Imagen para un bloque (portada o banner): se achica, pasa a WebP y pierde los metadatos. */
    public function image(Request $request, ImageUploader $images): JsonResponse
    {
        $request->validate(['image' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120']]);
        $path = $images->store($request->file('image'), 'banners', 2000);

        return response()->json(['path' => $path, 'url' => asset('storage/'.$path)]);
    }

    private function forgetDraft(Settings $settings): void
    {
        Setting::query()->where('key', 'layout.draft')->delete();
        $settings->flush();
    }
}
