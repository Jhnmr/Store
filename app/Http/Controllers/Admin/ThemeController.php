<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLogger;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ThemeController extends Controller
{
    private const COLORS = ['primary_color', 'secondary_color', 'background_color', 'text_color'];

    public function edit(Settings $settings): View
    {
        return view('admin.theme.edit', [
            'theme' => $settings->group('theme'),
            'colors' => self::COLORS,
        ]);
    }

    public function update(Request $request, Settings $settings, ActivityLogger $logger): RedirectResponse
    {
        $hex = ['required', 'regex:/^#(?:[0-9a-fA-F]{3}){1,2}$/'];

        $data = $request->validate([
            'primary_color' => $hex,
            'secondary_color' => $hex,
            'background_color' => $hex,
            'text_color' => $hex,
            'border_radius' => ['required', 'regex:/^\d{1,3}(?:\.\d{1,3})?(?:px|rem|em)$/'],
            'font_family' => ['required', 'string', 'max:200', 'regex:/^[\w\s,"\'-]+$/u'],
            'color_scheme' => ['sometimes', 'in:auto,light,dark'],
            // Solo imágenes de mapa de bits: un SVG puede contener código.
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:max_width=2000,max_height=2000'],
            'favicon' => ['nullable', 'image', 'mimes:png', 'max:256', 'dimensions:max_width=512,max_height=512'],
        ]);

        $values = collect($data)->only([...self::COLORS, 'border_radius', 'font_family', 'color_scheme'])
            ->mapWithKeys(fn ($value, $key) => ["theme.{$key}" => str_ends_with($key, '_color') ? strtolower($value) : $value])
            ->all();

        foreach (['logo', 'favicon'] as $image) {
            if ($request->boolean("remove_{$image}")) {
                $this->deleteStored($settings->get("theme.{$image}"));
                $values["theme.{$image}"] = null;
            }

            if ($request->file($image) instanceof UploadedFile) {
                $this->deleteStored($settings->get("theme.{$image}"));
                $path = $request->file($image)->store('branding', 'public');
                $values["theme.{$image}"] = 'storage/'.$path;
            }
        }

        $changes = SettingsController::changes($settings, $values);
        $settings->setMany($values);

        if ($changes !== []) {
            $logger->log('theme.updated', 'Diseño de la tienda actualizado', properties: $changes);
        }

        return to_route('admin.theme.edit')->with('status', __('Diseño guardado.'));
    }

    private function deleteStored(?string $path): void
    {
        if ($path !== null && str_starts_with($path, 'storage/branding/')) {
            Storage::disk('public')->delete(substr($path, strlen('storage/')));
        }
    }
}
