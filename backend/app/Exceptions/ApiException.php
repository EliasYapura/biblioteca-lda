<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Error de la API con un código propio, para los casos que no son una regla de
 * negocio ni una validación de formulario: credenciales inválidas, cuenta del
 * personal que intenta usar la aplicación, etc.
 *
 * Se convierte en la respuesta de error uniforme de la API (ver App\Support\ErroresApi).
 */
class ApiException extends RuntimeException
{
    public function __construct(
        public readonly int $estado,
        public readonly string $codigo,
        string $mensaje,
    ) {
        parent::__construct($mensaje);
    }

    public static function credencialesInvalidas(): self
    {
        // Mismo mensaje que el sistema web: no revela si el usuario existe.
        return new self(401, 'credenciales_invalidas', 'Usuario o contraseña incorrectos, o usuario inactivo.');
    }

    public static function soloSocios(): self
    {
        return new self(
            403,
            'solo_socios',
            'La aplicación es para socios. El personal de la biblioteca trabaja desde el sistema web.',
        );
    }

    public static function cuentaInhabilitada(): self
    {
        return new self(403, 'cuenta_inhabilitada', 'La cuenta de socio no está habilitada. Consultar en la biblioteca.');
    }
}
