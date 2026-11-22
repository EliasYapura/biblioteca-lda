<?php

namespace App\Policies;

use App\Models\Usuario;
use App\Support\Permiso;

/**
 * Solicitudes de renovación: el personal las resuelve; el socio consulta las suyas
 * (docs/api-contrato.md, sección 9).
 */
class SolicitudRenovacionPolicy
{
    /** Listado: el filtro por socio lo pone SolicitudRenovacion::scopeVisiblesPara. */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->tienePermiso(Permiso::SOLICITUDES_RESOLVER)
            || $usuario->tienePermiso(Permiso::CUENTA_PROPIA);
    }

    /** Aprobar o rechazar. */
    public function resolver(Usuario $usuario): bool
    {
        return $usuario->tienePermiso(Permiso::SOLICITUDES_RESOLVER);
    }
}
