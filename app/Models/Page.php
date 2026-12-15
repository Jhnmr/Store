<?php

namespace App\Models;

use App\Models\Concerns\HasRevisions;
use App\Models\Concerns\HasTranslations;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

#[Fillable(['slug', 'title', 'body', 'meta_description', 'published', 'in_footer', 'sort'])]
class Page extends Model
{
    use HasRevisions, HasTranslations;

    /** Datos de la tienda que se pueden escribir en el texto y se reemplazan al mostrarlo. */
    public const PLACEHOLDERS = ['{tienda}', '{correo}', '{telefono}', '{direccion}'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'body' => 'array',
            'meta_description' => 'array',
            'published' => 'boolean',
            'in_footer' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @param Builder<Page> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('published', true);
    }

    /**
     * Texto con los datos de la tienda en lugar de los marcadores, convertido a HTML.
     * El HTML que alguien escriba se elimina y los enlaces inseguros (javascript:) no se permiten.
     */
    public function html(?string $locale = null): HtmlString
    {
        $settings = app(Settings::class);
        $text = str_replace(self::PLACEHOLDERS, [
            (string) $settings->get('name'),
            (string) $settings->get('contact.email'),
            (string) ($settings->get('contact.phone') ?: $settings->get('contact.whatsapp')),
            (string) $settings->get('contact.address'),
        ], $this->translate('body', $locale));

        return new HtmlString(Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    public function description(?string $locale = null): string
    {
        $description = $this->translate('meta_description', $locale);

        return $description !== '' ? $description : Str::limit(trim(strip_tags((string) $this->html($locale))), 155);
    }

    /** @return list<string> */
    public function revisionFields(): array
    {
        return ['slug', 'title', 'body', 'meta_description', 'published', 'in_footer', 'sort'];
    }
}
