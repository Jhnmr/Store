<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use ZipArchive;

/**
 * Copia de seguridad en un ZIP: la base de datos y los archivos subidos (fotos de
 * productos, logo, comprobantes de pago y fotos de cotizaciones). Se guardan en
 * storage/app/backups y se conservan las últimas N (store.backups.keep).
 * Para que sirvan de algo hay que copiarlas fuera del servidor (ver docs/PUBLICAR.md).
 */
class BackupStore extends Command
{
    protected $signature = 'store:backup {--keep= : Cuántas copias conservar}';

    protected $description = 'Crea una copia de seguridad de la base de datos y los archivos subidos';

    public function handle(): int
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir, 0700);
        $name = 'respaldo-'.now()->format('Y-m-d-His');
        $dump = $dir.'/'.$name.'.sql';
        $zipPath = $dir.'/'.$name.'.zip';

        try {
            $this->dumpDatabase($dump);

            $zip = new ZipArchive;
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo ZIP.');
            }
            $zip->addFile($dump, 'database/'.basename($dump));
            foreach (['public' => storage_path('app/public'), 'private' => storage_path('app/private')] as $label => $root) {
                if (! is_dir($root)) {
                    continue;
                }
                foreach (File::allFiles($root) as $file) {
                    if (! str_starts_with($file->getFilename(), '.')) {
                        $zip->addFile($file->getPathname(), 'files/'.$label.'/'.$file->getRelativePathname());
                    }
                }
            }
            $zip->close();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            report($e);

            return self::FAILURE;
        } finally {
            if (is_file($dump)) {
                unlink($dump);
            }
        }

        chmod($zipPath, 0600);
        $this->info('Copia creada: '.$zipPath.' ('.number_format(filesize($zipPath) / 1048576, 1).' MB)');
        $this->prune($dir, (int) ($this->option('keep') ?: config('store.backups.keep', 14)));

        return self::SUCCESS;
    }

    private function dumpDatabase(string $target): void
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");

        if ($config['driver'] === 'sqlite') {
            if (! @copy($config['database'], $target)) {
                throw new RuntimeException('No se pudo copiar la base de datos SQLite.');
            }

            return;
        }

        if (! in_array($config['driver'], ['mysql', 'mariadb'], true)) {
            throw new RuntimeException("Respaldo no disponible para la base de datos {$config['driver']}.");
        }

        // La contraseña va por variable de entorno, no en la línea de comandos (la verían otros procesos).
        $result = Process::env(['MYSQL_PWD' => (string) $config['password']])
            ->timeout(600)
            ->run([
                'mysqldump', '--single-transaction', '--quick', '--no-tablespaces', '--routines',
                '--host='.$config['host'], '--port='.$config['port'], '--user='.$config['username'],
                '--result-file='.$target, $config['database'],
            ]);

        if (! $result->successful()) {
            throw new RuntimeException('mysqldump falló: '.trim($result->errorOutput()));
        }
    }

    private function prune(string $dir, int $keep): void
    {
        $files = collect(File::glob($dir.'/respaldo-*.zip'))->sort()->values();
        foreach ($files->slice(0, max(0, $files->count() - max(1, $keep))) as $old) {
            unlink($old);
            $this->line('Copia antigua borrada: '.basename($old));
        }
    }
}
