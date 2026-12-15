<?php

namespace App\Services\Pwa;

use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Typography\FontFactory;
use Throwable;

/**
 * Ícono de la app instalable, hecho a partir del diseño de la tienda:
 * el logo centrado sobre el color de fondo o, si no hay logo, la inicial del nombre sobre el color principal.
 * Se genera una vez por diseño y se guarda; cambiar el logo, el nombre o los colores crea uno nuevo.
 */
class AppIcon
{
    public const SIZES = [192, 512];

    private const FONT = 'vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf';

    public function __construct(private readonly Settings $settings, private readonly Theme $theme) {}

    /** Versión del ícono: cambia cuando cambia el diseño, para que el navegador lo vuelva a descargar. */
    public function version(): string
    {
        return substr(md5(implode('|', [
            $this->settings->get('name'), $this->settings->get('theme.logo'), $this->theme->primary(), $this->theme->background(),
        ])), 0, 10);
    }

    /** Ruta absoluta del PNG (lo crea si hace falta). */
    public function path(int $size): string
    {
        abort_unless(in_array($size, self::SIZES, true), 404);

        $relative = "pwa/icon-{$size}-{$this->version()}.png";
        $disk = Storage::disk('local');
        if (! $disk->exists($relative)) {
            foreach ($disk->files('pwa') as $old) {
                if (str_starts_with(basename($old), "icon-{$size}-")) {
                    $disk->delete($old);
                }
            }
            $disk->put($relative, $this->render($size));
        }

        return $disk->path($relative);
    }

    private function render(int $size): string
    {
        $manager = new ImageManager(new Driver);
        $logo = $this->logoPath();

        if ($logo !== null) {
            try {
                // Zona segura de los íconos "maskable": el logo ocupa el 70 % central.
                $inner = (int) round($size * 0.7);
                $image = $manager->decodePath($logo)->contain($inner, $inner, $this->theme->background());
                $canvas = $manager->createImage($size, $size)->fill($this->theme->background());

                return (string) $canvas->insert($image, 0, 0, 'center')->encodeUsingFileExtension('png');
            } catch (Throwable) {
                // Un logo dañado no debe impedir instalar la app: se usa la inicial.
            }
        }

        $letter = mb_strtoupper(mb_substr(Str::ascii(trim((string) $this->settings->get('name'))) ?: 'T', 0, 1));
        $canvas = $manager->createImage($size, $size)->fill($this->theme->primary());
        $canvas->text($letter, (int) ($size / 2), (int) ($size / 2), function (FontFactory $font) use ($size) {
            $font->filename(base_path(self::FONT));
            $font->size($size * 0.5);
            $font->color('#ffffff');
            $font->align('center', 'center');
        });

        return (string) $canvas->encodeUsingFileExtension('png');
    }

    private function logoPath(): ?string
    {
        $logo = (string) $this->settings->get('theme.logo');
        if (! str_starts_with($logo, 'storage/')) {
            return null;
        }
        $path = Storage::disk('public')->path(substr($logo, strlen('storage/')));

        return is_file($path) ? $path : null;
    }
}
