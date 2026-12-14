<?php

namespace App\Console\Commands;

use App\Services\StoreProfile;
use Illuminate\Console\Command;
use InvalidArgumentException;

class ImportStoreProfile extends Command
{
    protected $signature = 'store:import-profile {file : Archivo JSON exportado de otra tienda} {--force : No pedir confirmación}';

    protected $description = 'Importa un perfil de tienda: reemplaza ajustes, diseño y páginas; agrega países, monedas e idiomas';

    public function handle(StoreProfile $profile): int
    {
        $file = $this->argument('file');
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;
        if (! is_array($data)) {
            $this->error('No se pudo leer el archivo o no es JSON.');

            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('Esto reemplaza los ajustes, el diseño y las páginas de esta tienda. ¿Continuar?')) {
            return self::FAILURE;
        }

        try {
            $result = $profile->import($data);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Ajustes', 'Monedas', 'Idiomas', 'Países', 'Páginas'], [array_values($result)]);

        return self::SUCCESS;
    }
}
