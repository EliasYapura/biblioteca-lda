<?php

namespace App\Http\Requests\Api;

/**
 * GET /api/v1/solicitudes-renovacion — listado compartido por el personal y el socio
 * (docs/api-contrato.md, 9.7).
 */
class ListadoSolicitudesRequest extends ListadoRequest
{
    public const TODAS = 'todas';

    public const PENDIENTE = 'pendiente';

    public const APROBADA = 'aprobada';

    public const RECHAZADA = 'rechazada';

    /** Aprobadas y rechazadas: la pestaña de la bandeja del personal. */
    public const RESUELTAS = 'resueltas';

    protected function estados(): array
    {
        return [self::TODAS, self::PENDIENTE, self::APROBADA, self::RECHAZADA, self::RESUELTAS];
    }
}
