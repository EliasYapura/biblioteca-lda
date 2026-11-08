<?php

namespace Database\Seeders;

use App\Models\Configuracion;
use Illuminate\Database\Seeder;

/**
 * Deja los parámetros de la biblioteca con sus valores por omisión.
 *
 * El sistema funciona igual sin estas filas, porque [Configuracion] cae en los valores
 * predeterminados. Se siembran para que la pantalla de configuración muestre el
 * parámetro con su descripción desde el primer arranque.
 */
class ConfiguracionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Configuracion::PREDETERMINADOS as $clave => $definicion) {
            Configuracion::query()->updateOrCreate(
                ['clave' => $clave],
                [
                    'valor' => $definicion['valor'],
                    'descripcion' => $definicion['descripcion'],
                ],
            );
        }
    }
}
