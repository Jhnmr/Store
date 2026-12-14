<?php

namespace App\Services\Catalog;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Guarda imágenes subidas re-codificándolas: se reducen a un tamaño máximo,
 * se convierten a WebP y se pierden los metadatos (ubicación GPS, etc.) y
 * cualquier contenido extra que trajera el archivo.
 */
class ImageUploader
{
    public function store(UploadedFile $file, string $folder, int $maxSize = 1600, string $disk = 'public'): string
    {
        $image = (new ImageManager(new Driver))->decodePath($file->getRealPath());
        $image->scaleDown($maxSize, $maxSize);

        $path = trim($folder, '/').'/'.Str::random(32).'.webp';
        Storage::disk($disk)->put($path, (string) $image->encodeUsingFileExtension('webp', quality: 82));

        return $path;
    }

    public function delete(?string $path, string $disk = 'public'): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk($disk)->delete($path);
        }
    }
}
