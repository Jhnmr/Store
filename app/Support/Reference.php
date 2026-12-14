<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Códigos cortos y difíciles de adivinar para mostrar al cliente, p. ej. "COT-7KQ2M9".
 * Se evitan letras que se confunden (O/0, I/1/L).
 */
class Reference
{
    private const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /** @param  class-string<Model>  $modelClass */
    public static function unique(string $prefix, string $modelClass, int $length = 6): string
    {
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $reference = $prefix.'-'.$code;
        } while ($modelClass::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
