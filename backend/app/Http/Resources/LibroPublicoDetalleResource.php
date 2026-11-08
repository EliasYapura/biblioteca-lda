<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Detalle público de un libro: lo mismo que el listado, con la descripción completa.
 */
class LibroPublicoDetalleResource extends LibroPublicoResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'descripcion' => $this->descripcion,
        ];
    }
}
