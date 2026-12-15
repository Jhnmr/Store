<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Language;
use App\Models\Location;
use App\Services\Catalog\ImageUploader;
use App\Support\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Sucursales: dirección, fotos, enlace de Google Maps y WhatsApp de cada una. */
class LocationController extends Controller
{
    public function index(): View
    {
        return view('admin.locations.index', [
            'locations' => Location::query()->orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Location(['active' => true]));
    }

    public function store(Request $request, ImageUploader $images, ActivityLogger $logger): RedirectResponse
    {
        $location = new Location;
        $this->save($request, $location, $images);
        $logger->log('location.created', "Sucursal {$location->name} creada", $location);

        return to_route('admin.locations.index')->with('status', __('Sucursal guardada.'));
    }

    public function edit(Location $location): View
    {
        return $this->form($location);
    }

    public function update(Request $request, Location $location, ImageUploader $images, ActivityLogger $logger): RedirectResponse
    {
        $this->save($request, $location, $images);
        $logger->log('location.updated', "Sucursal {$location->name} actualizada", $location);

        return to_route('admin.locations.index')->with('status', __('Sucursal guardada.'));
    }

    public function destroy(Location $location, ImageUploader $images, ActivityLogger $logger): RedirectResponse
    {
        foreach ($location->photos ?? [] as $path) {
            $images->delete($path);
        }
        $logger->log('location.deleted', "Sucursal {$location->name} eliminada", properties: ['name' => $location->name]);
        $location->delete();

        return to_route('admin.locations.index')->with('status', __('Sucursal eliminada.'));
    }

    private function form(Location $location): View
    {
        return view('admin.locations.form', [
            'location' => $location,
            'languages' => Language::query()->orderBy('sort')->get(),
        ]);
    }

    private function save(Request $request, Location $location, ImageUploader $images): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s+().-]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[\d\s+().-]+$/'],
            'email' => ['nullable', 'email', 'max:150'],
            'map_url' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail) {
                if (! Location::isMapUrl((string) $value)) {
                    $fail(__('Pega el enlace de Google Maps (empieza con https://maps.app.goo.gl/ o https://www.google.com/maps/).'));
                }
            }],
            'hours' => ['nullable', 'array'],
            'hours.*' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'array'],
            'notes.*' => ['nullable', 'string', 'max:1000'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'remove_photos' => ['nullable', 'array'],
            'remove_photos.*' => ['string'],
        ], [
            'phone.regex' => __('Escribe solo números, espacios y el signo +.'),
            'whatsapp.regex' => __('Escribe solo números, espacios y el signo +.'),
        ]);

        $current = $location->photos ?? [];
        $remove = array_values(array_intersect($current, $data['remove_photos'] ?? []));
        $kept = array_values(array_diff($current, $remove));
        $new = $request->file('photos', []);
        if (count($kept) + count($new) > Location::MAX_PHOTOS) {
            throw ValidationException::withMessages(['photos' => __('Una sucursal puede tener como máximo :max fotos.', ['max' => Location::MAX_PHOTOS])]);
        }

        foreach ($remove as $path) {
            $images->delete($path);
        }
        foreach ($new as $file) {
            $kept[] = $images->store($file, 'locations', 1600);
        }

        $location->fill([
            'name' => $data['name'],
            'address' => $data['address'],
            'city' => $data['city'] ?? null,
            'phone' => $data['phone'] ?? null,
            'whatsapp' => $data['whatsapp'] ?? null,
            'email' => $data['email'] ?? null,
            'map_url' => $data['map_url'] ?? null,
            'hours' => array_filter($data['hours'] ?? []) ?: null,
            'notes' => array_filter($data['notes'] ?? []) ?: null,
            'sort' => $data['sort'] ?? 0,
            'active' => $request->boolean('active'),
            'photos' => $kept ?: null,
        ])->save();
    }
}
