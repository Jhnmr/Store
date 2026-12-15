<?php

namespace App\Services\Backups;

use App\Support\Settings;
use Illuminate\Support\Facades\File;

/**
 * Las copias de seguridad guardadas: en storage/app/backups y, si está configurada,
 * en la carpeta externa (STORE_BACKUPS_COPY_PATH).
 */
class BackupFiles
{
    public const PATTERN = '/^respaldo-\d{4}-\d{2}-\d{2}-\d{6}\.zip$/';

    public function __construct(private readonly Settings $settings) {}

    public static function dir(): string
    {
        return storage_path('app/backups');
    }

    /** Cuántas copias se guardan (se cambia en el panel; por defecto STORE_BACKUPS_KEEP). */
    public function keep(): int
    {
        return max(1, min(90, (int) $this->settings->get('backups.keep', config('store.backups.keep', 14))));
    }

    public function copyPath(): ?string
    {
        $path = trim((string) config('store.backups.copy_path'));

        return $path === '' ? null : rtrim($path, '/');
    }

    /** ¿La carpeta externa existe y se puede escribir? */
    public function copyPathWritable(): bool
    {
        $path = $this->copyPath();

        return $path !== null && is_dir($path) && is_writable($path);
    }

    /**
     * Copias, de la más nueva a la más vieja.
     *
     * @return list<array{name: string, size: int, created_at: int, copied: bool}>
     */
    public function all(): array
    {
        $copyPath = $this->copyPath();
        $files = [];
        foreach (File::glob(self::dir().'/respaldo-*.zip') as $path) {
            $name = basename($path);
            if (! preg_match(self::PATTERN, $name)) {
                continue;
            }
            $files[] = [
                'name' => $name,
                'size' => (int) filesize($path),
                'created_at' => (int) filemtime($path),
                'copied' => $copyPath !== null && is_file($copyPath.'/'.$name),
            ];
        }
        usort($files, fn ($a, $b) => strcmp($b['name'], $a['name']));

        return $files;
    }

    /** Ruta de una copia por su nombre, o null si el nombre no es válido o no existe. */
    public function path(string $name): ?string
    {
        if (! preg_match(self::PATTERN, $name)) {
            return null;
        }
        $path = self::dir().'/'.$name;

        return is_file($path) ? $path : null;
    }
}
