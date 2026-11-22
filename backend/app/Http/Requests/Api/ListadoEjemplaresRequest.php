<?php

namespace App\Http\Requests\Api;

use App\Models\Ejemplar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * GET /api/v1/libros/{libro}/ejemplares?estado= (docs/api-contrato.md, 7.6).
 *
 * Sin paginar: un libro tiene pocos ejemplares. Sin `estado` vienen todos los activos.
 */
class ListadoEjemplaresRequest extends FormRequest
{
    public const ESTADOS = [
        Ejemplar::ESTADO_DISPONIBLE,
        Ejemplar::ESTADO_PRESTADO,
        Ejemplar::ESTADO_RESERVADO,
        Ejemplar::ESTADO_EN_SALA,
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::in(self::ESTADOS)],
        ];
    }

    public function messages(): array
    {
        return [
            'estado.in' => 'El estado debe ser uno de: '.implode(', ', self::ESTADOS).'.',
        ];
    }
}
