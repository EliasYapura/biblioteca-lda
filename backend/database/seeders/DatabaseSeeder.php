<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Carga datos ficticios de demostración (los datos reales del sistema
 * original no se versionan).
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            SocioSeeder::class,
            LibroSeeder::class,
            EjemplarSeeder::class,
            UsuarioSeeder::class,
            PrestamoSeeder::class,
            ReservaSeeder::class,
        ]);
    }
}
