<?php

namespace App\Policies;

use App\Models\Reserva;
use App\Models\Usuario;
use App\Policies\Concerns\AccesoDelSocio;
use App\Support\Permiso;
use Illuminate\Auth\Access\Response;

/**
 * Reservas: el personal las gestiona todas; el socio, las suyas (docs/api-contrato.md,
 * sección 10).
 */
class ReservaPolicy
{
    use AccesoDelSocio;

    /** Listado y alta: los dos roles; quién reserva para quién lo resuelve la validación. */
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->tienePermiso(Permiso::RESERVAS_GESTIONAR)
            || $usuario->tienePermiso(Permiso::CUENTA_PROPIA);
    }

    public function create(Usuario $usuario): bool
    {
        return $this->viewAny($usuario);
    }

    public function view(Usuario $usuario, Reserva $reserva): Response
    {
        return $this->delPersonalODelSocio($usuario, (int) $reserva->id_socio, Permiso::RESERVAS_GESTIONAR);
    }

    public function cancelar(Usuario $usuario, Reserva $reserva): Response
    {
        return $this->view($usuario, $reserva);
    }

    /** Registrar el retiro: la reserva pasa a préstamo en el mostrador. */
    public function ejecutar(Usuario $usuario): bool
    {
        return $usuario->tienePermiso(Permiso::RESERVAS_GESTIONAR);
    }
}
