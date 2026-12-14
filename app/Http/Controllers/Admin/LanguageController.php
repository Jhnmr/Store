<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LanguageController extends Controller
{
    public function index(): View
    {
        return view('admin.languages.index', [
            'languages' => Language::query()->orderBy('sort')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.languages.form', ['language' => new Language(['active' => true])]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $language = new Language;
        $this->save($request, $language);
        $logger->log('language.created', "Idioma {$language->code} creado", $language);

        return to_route('admin.languages.index')->with('status', __('Idioma guardado.'));
    }

    public function edit(Language $language): View
    {
        return view('admin.languages.form', ['language' => $language]);
    }

    public function update(Request $request, Language $language, ActivityLogger $logger): RedirectResponse
    {
        $this->save($request, $language);
        $logger->log('language.updated', "Idioma {$language->code} actualizado", $language);

        return to_route('admin.languages.index')->with('status', __('Idioma guardado.'));
    }

    private function save(Request $request, Language $language): void
    {
        $data = $request->validate([
            'code' => ['required', 'regex:/^[a-z]{2}(_[A-Z]{2})?$/', Rule::unique('languages', 'code')->ignore($language->id)],
            'name' => ['required', 'string', 'max:60'],
            'native_name' => ['required', 'string', 'max:60'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $active = $request->boolean('active');
        $isDefault = $request->boolean('is_default');

        if ($isDefault && ! $active) {
            throw ValidationException::withMessages(['active' => __('El idioma predeterminado debe estar activo.')]);
        }

        if ($language->exists && $language->is_default && ! $isDefault) {
            throw ValidationException::withMessages(['is_default' => __('Marca otro idioma como predeterminado en lugar de quitar esta marca.')]);
        }

        DB::transaction(function () use ($language, $data, $active, $isDefault) {
            if ($isDefault) {
                Language::query()->whereKeyNot($language->id ?? 0)->update(['is_default' => false]);
            }

            $language->fill(array_merge($data, ['active' => $active, 'is_default' => $isDefault, 'sort' => $data['sort'] ?? 0]))->save();
        });
    }
}
