<?php

namespace App\Http\Resources;

use App\Models\Libro;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ficha del libro dentro de un préstamo o una reserva: lo necesario para mostrarlo,
 * sin descripción, portada ni disponibilidad.
 *
 * @mixin Libro
 */
class LibroResumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_libro' => $this->id_libro,
            'titulo' => $this->titulo,
            'autor' => $this->autor,
            'isbn' => $this->isbn,
            'edicion' => $this->edicion,
            'editorial' => $this->editorial,
            'disciplina' => $this->disciplina,
            'fecha_alta' => $this->fecha_alta?->toIso8601String(),
        ];
    }
}
