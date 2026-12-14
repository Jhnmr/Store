<?php

namespace App\Console\Commands;

use App\Services\StoreProfile;
use Illuminate\Console\Command;

class ExportStoreProfile extends Command
{
    protected $signature = 'store:export-profile {file : Archivo JSON de destino}';

    protected $description = 'Exporta el perfil de la tienda (ajustes, diseño, países, monedas, idiomas y páginas) a un archivo JSON';

    public function handle(StoreProfile $profile): int
    {
        $json = json_encode($profile->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (file_put_contents($this->argument('file'), $json) === false) {
            $this->error('No se pudo escribir el archivo.');

            return self::FAILURE;
        }
        $this->info('Perfil exportado a '.$this->argument('file'));

        return self::SUCCESS;
    }
}
