<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos iniciales de la tienda. No se crea ningún usuario administrador con
     * contraseña conocida: el administrador se crea con un comando que pide
     * la contraseña: `php artisan store:create-admin`.
     */
    public function run(): void
    {
        $this->call([LocalizationSeeder::class, RolesSeeder::class, RegionsSeeder::class, LegalPagesSeeder::class]);
    }
}
