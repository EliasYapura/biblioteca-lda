<?php

namespace App\Http\Resources;

use App\Models\Socio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * El socio dentro de un préstamo, una reserva o una solicitud: lo que el personal necesita
 * para saber de quién es, sin el resto de la ficha.
 *
 * @mixin Socio
 */
class SocioResumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_socio' => $this->id_socio,
            'apellido' => $this->apellido,
            'nombres' => $this->nombres,
            'dni' => $this->dni,
            // El contacto: los informes de vencidos y de reservas del día sirven para
            // avisarle al socio. El socio sólo recibe sus propios datos.
            'telefono' => $this->telefono,
            'correo' => $this->correo,
        ];
    }
}
