<?php

namespace App\Http\Controllers;

use App\Support\StoreContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PreferencesController extends Controller
{
    /** Guarda el país y/o idioma que eligió el visitante. */
    public function update(Request $request, StoreContext $context): RedirectResponse
    {
        $data = $request->validate([
            'country' => ['nullable', 'string', 'size:2'],
            'locale' => ['nullable', 'string', 'max:10'],
        ]);

        $errors = [];

        if (! empty($data['country']) && ! $context->chooseCountry(strtoupper($data['country']))) {
            $errors['country'] = __('El país seleccionado no está disponible.');
        }

        if (! empty($data['locale']) && ! $context->chooseLocale($data['locale'])) {
            $errors['locale'] = __('El idioma seleccionado no está disponible.');
        }

        return back()->withErrors($errors);
    }
}
