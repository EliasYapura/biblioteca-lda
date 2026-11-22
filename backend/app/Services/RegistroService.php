<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Socio;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Registro de la cuenta de un socio desde la aplicación móvil (RF-01).
 *
 * El registro no crea socios: el socio ya existe porque se asoció en el mostrador,
 * con su DNI y su documentación. Lo que crea es la cuenta de acceso para un socio
 * activo que todavía no la tiene.
 */
class RegistroService
{
    /**
     * Mismo mensaje para todos los casos (DNI inexistente, correo que no coincide,
     * socio dado de baja, socio que ya tiene cuenta): si fueran distintos, el
     * formulario serviría para averiguar qué DNI son socios y cuáles tienen cuenta.
     */
    public const MENSAJE_NO_HABILITADO = 'No se pudo habilitar el registro con esos datos. '
        .'Si la cuenta ya existe, hay que ingresar con ella; si no, consultar en la biblioteca.';

    /**
     * Verifica que el DNI y el correo correspondan a un socio activo sin cuenta.
     *
     * @throws ReglaNegocioException con un mensaje genérico
     */
    public function verificar(string $dni, string $correo): Socio
    {
        return $this->socioHabilitado(Socio::query()->where('dni', $dni)->first(), $correo);
    }

    /**
     * Crea la cuenta y la devuelve. No abre sesión: el socio ingresa a continuación
     * con la cuenta nueva, igual que lo haría cualquier otro día.
     *
     * @param  array{dni: string, correo: string, nombre_usuario: string, password: string}  $datos
     *
     * @throws ReglaNegocioException con un mensaje genérico
     */
    public function registrar(array $datos): Usuario
    {
        return DB::transaction(function () use ($datos) {
            // Bloquear la ficha evita que dos registros simultáneos del mismo socio
            // terminen creando dos cuentas.
            $socio = $this->socioHabilitado(
                Socio::query()->where('dni', $datos['dni'])->lockForUpdate()->first(),
                $datos['correo'],
            );

            $usuario = Usuario::create([
                'nombre_usuario' => $datos['nombre_usuario'],
                'password_hash' => Hash::make($datos['password']),
                'rol' => Usuario::ROL_SOCIO,
                'id_socio' => $socio->id_socio,
            ]);

            // Relee los valores por defecto de la base (activo, fecha_creacion).
            return $usuario->fresh();
        });
    }

    private function socioHabilitado(?Socio $socio, string $correo): Socio
    {
        $habilitado = $socio !== null
            && $socio->activo
            && mb_strtolower(trim($socio->correo)) === mb_strtolower(trim($correo))
            && ! $socio->usuario()->exists();

        if (! $habilitado) {
            throw ReglaNegocioException::con(self::MENSAJE_NO_HABILITADO);
        }

        return $socio;
    }
}
