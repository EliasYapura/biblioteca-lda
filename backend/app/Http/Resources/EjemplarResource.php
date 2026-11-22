<?php

namespace App\Http\Resources;

use App\Models\Ejemplar;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un ejemplar para la gestión: el resumen y la observación.
 *
 * @mixin Ejemplar
 */
class EjemplarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...(new EjemplarResumenResource($this->resource))->toArray($request),
            'observacion' => $this->observacion,
            'fecha_alta' => $this->fecha_alta?->toIso8601String(),
        ];
    }
}
