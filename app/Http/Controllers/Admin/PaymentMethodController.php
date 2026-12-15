<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Country;
use App\Models\Language;
use App\Services\History\RevisionRecorder;
use App\Services\Payments\PaymentRegistry;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentMethodController extends Controller
{
    public function edit(PaymentRegistry $payments): View
    {
        return view('admin.payments.edit', [
            'methods' => $payments->all(),
            'countries' => Country::query()->orderBy('sort')->get(),
            'languages' => Language::query()->orderBy('sort')->get(),
        ]);
    }

    public function update(Request $request, PaymentRegistry $payments, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $codes = Country::query()->pluck('code')->all();
        $locales = Language::query()->pluck('code')->all();

        $data = $request->validate([
            'methods' => ['nullable', 'array'],
            'methods.*.countries' => ['nullable', 'array'],
            'methods.*.countries.*' => [Rule::in($codes)],
            'methods.*.instructions' => ['nullable', 'array'],
            'methods.*.instructions.*' => ['nullable', 'string', 'max:2000'],
        ]);

        $values = [];
        foreach ($payments->all() as $key => $method) {
            $row = $data['methods'][$key] ?? [];
            $enabled = $request->boolean("methods.{$key}.enabled");

            // Una pasarela sin conectar no se puede activar.
            if ($enabled && ! $method->isConfigured()) {
                return back()->withErrors(["methods.{$key}.enabled" => __(':method todavía no está conectado y no se puede activar.', ['method' => $method->name()])]);
            }

            $instructions = array_filter(
                array_intersect_key((array) ($row['instructions'] ?? []), array_flip($locales)),
                fn ($text) => $text !== null && trim((string) $text) !== '',
            );

            // Transferencia y SINPE necesitan los datos de pago para poder activarse.
            if ($enabled && $method->requiresProof() && $instructions === []) {
                return back()->withInput()->withErrors(["methods.{$key}.instructions" => __('Escribe las instrucciones de :method (cuenta o número) antes de activarlo.', ['method' => $method->name()])]);
            }

            $values["payments.{$key}.enabled"] = $enabled;
            $values["payments.{$key}.countries"] = array_values($row['countries'] ?? []);
            $values["payments.{$key}.instructions"] = $instructions;
        }

        $changes = SettingsController::changes($settings, $values);
        app(RevisionRecorder::class)->recordSettings('payments', $values);
        $settings->setMany($values);
        // Los datos de cuentas no se guardan en el registro de actividad, solo qué cambió.
        $logger->log('payments.updated', 'Métodos de pago actualizados', properties: ['keys' => array_keys($changes)]);

        return to_route('admin.payments.edit')->with('status', __('Métodos de pago guardados.'));
    }
}
