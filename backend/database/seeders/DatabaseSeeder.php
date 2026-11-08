<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Carga datos ficticios de demostración. Los datos del sistema original
 * (incluido el dump de docs/legacy_schema.sql) no se importan.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            ConfiguracionSeeder::class,
            SocioSeeder::class,
            LibroSeeder::class,
            UsuarioSeeder::class,
            PrestamoSeeder::class,
            ReservaSeeder::class,
        ]);
    }
}
