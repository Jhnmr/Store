<?php

namespace App\Models;

use App\Models\Concerns\HasRevisions;
use App\Models\Concerns\HasTranslations;
use App\Support\WhatsApp;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Sucursal o punto de atención de la tienda. */
#[Fillable(['name', 'address', 'city', 'phone', 'whatsapp', 'email', 'map_url', 'hours', 'notes', 'photos', 'active', 'sort'])]
class Location extends Model
{
    use HasRevisions, HasTranslations;

    public const MAX_PHOTOS = 6;

    protected function casts(): array
    {
        return [
            'hours' => 'array',
            'notes' => 'array',
            'photos' => 'array',
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** @param Builder<Location> $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('active', true)->orderBy('sort')->orderBy('name');
    }

    /** Enlace de Google Maps: el que pegó el dueño o, si no hay, una búsqueda con la dirección. */
    public function mapLink(): string
    {
        return $this->map_url ?: 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(implode(', ', array_filter([$this->name, $this->address, $this->city])));
    }

    public function whatsappLink(): ?string
    {
        return WhatsApp::chat($this->whatsapp, __('Hola, les escribo por la sucursal :name.', ['name' => $this->name]));
    }

    /** @return list<string> */
    public function photoUrls(): array
    {
        return array_map(fn (string $path) => asset('storage/'.$path), $this->photos ?? []);
    }

    /** ¿El enlace es de Google Maps? Solo se aceptan esos para no llevar a los clientes a otras páginas. */
    public static function isMapUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (($parts['scheme'] ?? '') !== 'https' || ! isset($parts['host'])) {
            return false;
        }
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';

        return $host === 'maps.app.goo.gl'
            || ($host === 'goo.gl' && str_starts_with($path, '/maps'))
            || $host === 'maps.google.com'
            || (preg_match('/^(www\.)?google\.[a-z.]{2,6}$/', $host) === 1 && str_starts_with($path, '/maps'));
    }

    /** @return list<string> Sin las fotos: los archivos no se versionan. */
    public function revisionFields(): array
    {
        return ['name', 'address', 'city', 'phone', 'whatsapp', 'email', 'map_url', 'hours', 'notes', 'active', 'sort'];
    }
}
