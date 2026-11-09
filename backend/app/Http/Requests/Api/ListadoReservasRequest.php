<?php

namespace App\Http\Requests\Api;

/**
 * GET /api/v1/reservas?estado=pendientes|historial
 */
class ListadoReservasRequest extends ListadoRequest
{
    public const PENDIENTES = 'pendientes';

    public const HISTORIAL = 'historial';

    protected function estados(): array
    {
        return [self::PENDIENTES, self::HISTORIAL];
    }
}
