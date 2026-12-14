<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos iniciales de la tienda. No se crea ningún usuario administrador con
     * contraseña conocida: el administrador se crea en la fase 2 con un comando
     * que pide la contraseña.
     */
    public function run(): void
    {
        $this->call(LocalizationSeeder::class);
    }
}
