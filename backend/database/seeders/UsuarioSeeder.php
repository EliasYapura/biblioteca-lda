<?php

namespace Database\Seeders;

use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Usuarios de demostración. La contraseña NO está en el repositorio:
 * se toma de SEED_DEMO_PASSWORD (.env) o, si no está definida, se genera
 * una al azar y se muestra una única vez en la consola.
 */
class UsuarioSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('app.seed_demo_password') ?: Str::password(12, symbols: false);
        $hash = Hash::make($password);

        Usuario::create(['nombre_usuario' => 'admin', 'password_hash' => $hash, 'rol' => Usuario::ROL_ADMINISTRADOR]);
        Usuario::create(['nombre_usuario' => 'operador', 'password_hash' => $hash, 'rol' => Usuario::ROL_OPERADOR]);

        foreach (['30111222' => 'valeria.acosta', '28444555' => 'ramiro.dominguez', '36999000' => 'lorena.ibanez'] as $dni => $nombre) {
            Usuario::create([
                'nombre_usuario' => $nombre,
                'password_hash' => $hash,
                'rol' => Usuario::ROL_SOCIO,
                'id_socio' => Socio::where('dni', $dni)->value('id_socio'),
            ]);
        }

        if (! config('app.seed_demo_password')) {
            $this->command?->warn("Usuarios de demo: admin, operador, valeria.acosta, ramiro.dominguez, lorena.ibanez — contraseña generada: {$password}");
        }
    }
}
