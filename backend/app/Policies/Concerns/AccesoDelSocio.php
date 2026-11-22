<?php

namespace App\Policies\Concerns;

use App\Models\Usuario;
use App\Support\Permiso;
use Illuminate\Auth\Access\Response;

/**
 * Regla común a los recursos que comparten el personal y el socio (préstamos, reservas y
 * solicitudes): el personal con el permiso de gestión accede a cualquiera; el socio, sólo
 * a los suyos.
 *
 * Al socio, lo ajeno se le responde como inexistente (404) y no como prohibido (403):
 * así no puede averiguar si existe el préstamo o la reserva de otra persona.
 */
trait AccesoDelSocio
{
    private function delPersonalODelSocio(Usuario $usuario, int $idSocioDelRecurso, string $permisoDelPersonal): Response
    {
        if ($usuario->tienePermiso($permisoDelPersonal)) {
            return Response::allow();
        }

        return $this->delSocio($usuario, $idSocioDelRecurso);
    }

    private function delSocio(Usuario $usuario, int $idSocioDelRecurso): Response
    {
        if (! $usuario->tienePermiso(Permiso::CUENTA_PROPIA)) {
            return Response::deny();
        }

        return (int) $usuario->id_socio === $idSocioDelRecurso
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
