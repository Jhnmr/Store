<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Page;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Páginas de contenido (términos, privacidad, devoluciones, "quiénes somos"...). Las edita el rol con permiso de contenido. */
class PageController extends Controller
{
    public function index(): View
    {
        return view('admin.pages.index', ['pages' => Page::query()->orderBy('sort')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return $this->form(new Page(['published' => false, 'in_footer' => true]));
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $page = new Page;
        $this->save($request, $page);
        $logger->log('page.created', "Página {$page->slug} creada", $page);

        return to_route('admin.pages.index')->with('status', __('Página guardada.'));
    }

    public function edit(Page $page): View
    {
        return $this->form($page);
    }

    public function update(Request $request, Page $page, ActivityLogger $logger): RedirectResponse
    {
        $this->save($request, $page);
        $logger->log('page.updated', "Página {$page->slug} actualizada", $page);

        return to_route('admin.pages.index')->with('status', __('Página guardada.'));
    }

    public function destroy(Page $page, ActivityLogger $logger): RedirectResponse
    {
        $logger->log('page.deleted', "Página {$page->slug} borrada", properties: ['title' => $page->title]);
        $page->delete();

        return to_route('admin.pages.index')->with('status', __('Página borrada.'));
    }

    private function form(Page $page): View
    {
        return view('admin.pages.form', [
            'page' => $page,
            'languages' => Language::query()->orderBy('sort')->get(),
            'placeholders' => Page::PLACEHOLDERS,
        ]);
    }

    private function save(Request $request, Page $page): void
    {
        $fallback = config('app.fallback_locale');
        $request->merge(['slug' => Str::slug((string) $request->input('slug')) ?: Str::slug((string) $request->input('title.'.$fallback))]);

        $data = $request->validate([
            'slug' => ['required', 'string', 'max:80', Rule::unique('pages', 'slug')->ignore($page->id)],
            'title' => ['required', 'array'],
            'title.'.$fallback => ['required', 'string', 'max:120'],
            'title.*' => ['nullable', 'string', 'max:120'],
            'body' => ['required', 'array'],
            'body.'.$fallback => ['required', 'string', 'max:50000'],
            'body.*' => ['nullable', 'string', 'max:50000'],
            'meta_description' => ['nullable', 'array'],
            'meta_description.*' => ['nullable', 'string', 'max:160'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ], attributes: [
            'title.'.$fallback => __('Título'),
            'body.'.$fallback => __('Contenido'),
        ]);

        $page->fill([
            'slug' => $data['slug'],
            'title' => array_filter($data['title']),
            'body' => array_filter($data['body']),
            'meta_description' => array_filter($data['meta_description'] ?? []) ?: null,
            'sort' => $data['sort'] ?? 0,
            'published' => $request->boolean('published'),
            'in_footer' => $request->boolean('in_footer'),
        ])->save();
    }
}
