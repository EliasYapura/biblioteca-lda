<?php

namespace App\Http\Resources;

use App\Models\Libro;
use Illuminate\Http\Request;

/**
 * El libro para la gestión: lo mismo que el detalle público, más la cantidad de
 * ejemplares activos y la de disponibles.
 *
 * Espera el atributo `disponibles_count`, que agrega Libro::conDisponibles().
 *
 * @mixin Libro
 */
class LibroResource extends LibroPublicoDetalleResource
{
    public function toArray(Request $request): array
    {
        $disponibles = (int) $this->disponibles_count;

        return [
            ...parent::toArray($request),
            'disponible' => $disponibles > 0,
            'activo' => (bool) $this->activo,
            'total_ejemplares' => $this->cantidad_ejemplares,
            'ejemplares_disponibles' => $disponibles,
        ];
    }
}
