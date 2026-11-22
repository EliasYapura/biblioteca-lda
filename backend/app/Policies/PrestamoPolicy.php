<?php

namespace App\Policies;

use App\Models\Prestamo;
use App\Models\Usuario;
use App\Policies\Concerns\AccesoDelSocio;
use App\Support\Permiso;
use Illuminate\Auth\Access\Response;

/**
 * Préstamos: el personal los gestiona todos; el socio consulta los suyos y pide su
 * renovación (docs/api-contrato.md, sección 9).
 */
class PrestamoPolicy
{
    use AccesoDelSocio;

    /** Listado: el filtro por socio lo pone Prestamo::scopeVisiblesPara. */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->tienePermiso(Permiso::PRESTAMOS_GESTIONAR)
            || $usuario->tienePermiso(Permiso::CUENTA_PROPIA);
    }

    public function view(Usuario $usuario, Prestamo $prestamo): Response
    {
        return $this->delPersonalODelSocio($usuario, (int) $prestamo->id_socio, Permiso::PRESTAMOS_GESTIONAR);
    }

    /** Registrar, devolver y renovar en el mostrador. */
    public function gestionar(Usuario $usuario): bool
    {
        return $usuario->tienePermiso(Permiso::PRESTAMOS_GESTIONAR);
    }

    /** Pedir la renovación: sólo el socio dueño del préstamo. */
    public function solicitarRenovacion(Usuario $usuario, Prestamo $prestamo): Response
    {
        return $this->delSocio($usuario, (int) $prestamo->id_socio);
    }
}
