<?php

namespace App\Http\Resources;

use App\Models\Socio;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ficha del socio con el estado de su cuenta.
 *
 * Sólo se entrega al propio socio autenticado. No incluye las imágenes del DNI: la
 * aplicación no las necesita y son el dato más sensible de la ficha.
 *
 * @mixin Socio
 */
class SocioResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_socio' => $this->id_socio,
            'apellido' => $this->apellido,
            'nombres' => $this->nombres,
            'dni' => $this->dni,
            'domicilio' => $this->domicilio,
            'localidad' => $this->localidad,
            'provincia' => $this->provincia,
            'telefono' => $this->telefono,
            'correo' => $this->correo,
            'tipo' => $this->tipo,
            'carreras_o_materias' => $this->carreras_o_materias,
            'fecha_alta' => $this->fecha_alta?->toIso8601String(),
            'estado_cuenta' => [
                // Cumplida la suspensión, la sanción ya no rige aunque el registro todavía
                // no se haya saldado.
                'sancionado' => (bool) $this->sancionado && ! $this->suspensionCumplida(),
                // Lo guardado y lo que cuenta hoy: difieren si una suspensión ya se cumplió
                // y todavía no se saldó (ver Socio::regularizarSuspension).
                'sanciones_acumuladas' => (int) $this->sanciones_acumuladas,
                'sanciones_vigentes' => $this->sancionesVigentes(),
                'sanciones_para_suspender' => Socio::SANCIONES_PARA_SUSPENDER,
                'suspendido_hasta' => $this->suspensionVigente()
                    ? $this->suspendido_hasta->toIso8601String()
                    : null,
                'dias_de_suspension_restantes' => $this->diasDeSuspensionRestantes(),
            ],
        ];
    }
}
