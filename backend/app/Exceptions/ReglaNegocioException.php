<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando una operación viola una regla de negocio (p. ej. un socio
 * con 3 préstamos activos pide otro). Se muestra al usuario como alerta,
 * volviendo al formulario anterior con los datos cargados (ver bootstrap/app.php).
 */
class ReglaNegocioException extends RuntimeException
{
    /**
     * @param  array<int, string>  $errores
     */
    public function __construct(private array $errores)
    {
        parent::__construct(implode(' ', $errores));
    }

    public static function con(string $mensaje): self
    {
        return new self([$mensaje]);
    }

    /**
     * @return array<int, string>
     */
    public function errores(): array
    {
        return $this->errores;
    }
}
