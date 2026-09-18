<?php

namespace Database\Seeders;

use App\Models\Socio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Socios ficticios para la demostración (nombres y DNI inventados).
 */
class SocioSeeder extends Seeder
{
    public function run(): void
    {
        $socios = [
            ['Acosta', 'Valeria Inés', '30111222', 'alumno', 'Ingeniería en Sistemas'],
            ['Benítez', 'Tomás Agustín', '31222333', 'alumno', 'Analista de Sistemas'],
            ['Cabrera', 'Julieta Noemí', '32333444', 'alumno', 'Ingeniería en Sistemas'],
            ['Domínguez', 'Ramiro Esteban', '28444555', 'profesor', 'Laboratorio de Desarrollo de Aplicaciones'],
            ['Espinoza', 'Carla Belén', '33555666', 'alumno', 'Licenciatura en Administración'],
            ['Figueroa', 'Martín Ezequiel', '34666777', 'alumno', 'Ingeniería en Sistemas'],
            ['Gutiérrez', 'Paula Andrea', '27777888', 'profesor', 'Bases de Datos'],
            ['Herrera', 'Nicolás Iván', '35888999', 'alumno', 'Ingeniería en Sistemas'],
        ];

        foreach ($socios as [$apellido, $nombres, $dni, $tipo, $carreras]) {
            Socio::factory()->create([
                'apellido' => $apellido,
                'nombres' => $nombres,
                'dni' => $dni,
                'tipo' => $tipo,
                'carreras_o_materias' => $carreras,
                'correo' => Str::lower(Str::ascii(explode(' ', $nombres)[0].'.'.$apellido)).'@example.com',
            ]);
        }

        // Un socio sancionado para demostrar el levantamiento de sanciones.
        Socio::factory()->sancionado()->create([
            'apellido' => 'Ibáñez',
            'nombres' => 'Lorena Sofía',
            'dni' => '36999000',
            'tipo' => 'alumno',
            'correo' => 'lorena.ibanez@example.com',
        ]);
    }
}
