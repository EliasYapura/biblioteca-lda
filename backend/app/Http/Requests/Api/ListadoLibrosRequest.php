<?php

namespace App\Http\Requests\Api;

/**
 * GET /api/v1/libros (docs/api-contrato.md, 7.1): búsqueda, paginado y, con
 * `disponibles=1`, sólo los libros con algún ejemplar disponible (la búsqueda de los
 * formularios de préstamo y reserva).
 */
class ListadoLibrosRequest extends ListadoRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'disponibles' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'disponibles.boolean' => 'El filtro de disponibles tiene que ser 0 o 1.',
        ];
    }

    public function soloDisponibles(): bool
    {
        return (bool) $this->validated('disponibles');
    }
}
