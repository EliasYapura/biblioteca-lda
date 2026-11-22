<?php

namespace App\Http\Resources;

use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Cuenta de acceso. Nunca incluye el hash de la contraseña.
 *
 * @mixin Usuario
 */
class UsuarioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_usuario' => $this->id_usuario,
            'nombre_usuario' => $this->nombre_usuario,
            'rol' => $this->rol,
            'id_socio' => $this->id_socio,
            'activo' => (bool) $this->activo,
            'fecha_creacion' => $this->fecha_creacion?->toIso8601String(),
            // Sólo en la gestión de usuarios, que muestra a quién pertenece cada cuenta.
            'socio' => $this->when(
                $request->routeIs('api.usuarios.*'),
                fn () => $this->socio ? new SocioResumenResource($this->socio) : null,
            ),
        ];
    }
}
