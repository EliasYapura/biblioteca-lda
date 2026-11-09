<?php

namespace App\Http\Requests\Api;

/**
 * GET /api/v1/prestamos?estado=activos|historial
 */
class ListadoPrestamosRequest extends ListadoRequest
{
    public const ACTIVOS = 'activos';

    public const HISTORIAL = 'historial';

    protected function estados(): array
    {
        return [self::ACTIVOS, self::HISTORIAL];
    }
}
