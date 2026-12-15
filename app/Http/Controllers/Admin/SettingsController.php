<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\History\RevisionRecorder;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public const BUSINESS_TYPES = ['retail', 'services', 'mixed'];

    public function edit(Settings $settings): View
    {
        return view('admin.settings.edit', [
            'values' => [
                'name' => $settings->get('name'),
                'tagline' => $settings->get('tagline'),
                'business_type' => $settings->get('business_type'),
                'contact' => $settings->group('contact'),
                'show_base_equivalent' => (bool) $settings->get('show_base_equivalent'),
                'reviews_enabled' => (bool) $settings->get('reviews.enabled'),
                'reviews_require_purchase' => (bool) $settings->get('reviews.require_purchase'),
            ],
            'businessTypes' => self::BUSINESS_TYPES,
        ]);
    }

    public function update(Request $request, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'business_type' => ['required', Rule::in(self::BUSINESS_TYPES)],
            'contact.email' => ['nullable', 'email', 'max:150'],
            'contact.phone' => ['nullable', 'string', 'max:30'],
            'contact.whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ]{6,20}$/'],
            'contact.address' => ['nullable', 'string', 'max:255'],
        ]);

        $values = [
            'name' => $data['name'],
            'tagline' => $data['tagline'] ?? null,
            'business_type' => $data['business_type'],
            'contact.email' => $data['contact']['email'] ?? null,
            'contact.phone' => $data['contact']['phone'] ?? null,
            'contact.whatsapp' => $data['contact']['whatsapp'] ?? null,
            'contact.address' => $data['contact']['address'] ?? null,
            'show_base_equivalent' => $request->boolean('show_base_equivalent'),
        ];
        // El formulario siempre envía estas casillas (con un campo oculto); otros formularios no las tocan.
        foreach (['reviews_enabled' => 'reviews.enabled', 'reviews_require_purchase' => 'reviews.require_purchase'] as $field => $key) {
            if ($request->has($field)) {
                $values[$key] = $request->boolean($field);
            }
        }

        $changes = self::changes($settings, $values);
        app(RevisionRecorder::class)->recordSettings('settings', $values);
        $settings->setMany($values);

        if ($changes !== []) {
            $logger->log('settings.updated', 'Ajustes de la tienda actualizados', properties: $changes);
        }

        return to_route('admin.settings.edit')->with('status', __('Ajustes guardados.'));
    }

    /**
     * Valores que cambian, con su valor anterior y el nuevo.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function changes(Settings $settings, array $values): array
    {
        $changes = [];
        foreach ($values as $key => $new) {
            $old = $settings->get($key);
            if ($old !== $new) {
                $changes[$key] = ['old' => $old, 'new' => $new];
            }
        }

        return $changes;
    }
}
