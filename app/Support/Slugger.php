<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Slugger
{
    /**
     * Slug único para la tabla del modelo, p. ej. "camisa-oxford", "camisa-oxford-2"...
     *
     * @param  class-string<Model>  $modelClass
     */
    public static function unique(string $modelClass, string $text, ?int $ignoreId = null): string
    {
        $base = Str::slug($text) ?: 'item';
        $base = Str::limit($base, 100, '');
        $slug = $base;
        $counter = 2;

        while ($modelClass::query()
            ->when(method_exists($modelClass, 'bootSoftDeletes'), fn ($query) => $query->withTrashed())
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
