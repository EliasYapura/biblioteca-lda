<?php

namespace App\Http\Requests;

use App\Models\Prestamo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filtros (GET) del informe de historial completo de préstamos.
 */
class FiltroHistorialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionar-biblioteca');
    }

    public function rules(): array
    {
        return [
            'fecha_desde' => ['nullable', 'date_format:Y-m-d'],
            'fecha_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:fecha_desde'],
            'socio' => ['nullable', 'string', 'max:100'],
            'libro' => ['nullable', 'string', 'max:200'],
            'estado' => ['nullable', Rule::in([Prestamo::ESTADO_ACTIVO, Prestamo::ESTADO_DEVUELTO])],
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_desde.date_format' => 'La fecha "desde" no es válida.',
            'fecha_hasta.date_format' => 'La fecha "hasta" no es válida.',
            'fecha_hasta.after_or_equal' => 'La fecha "hasta" debe ser igual o posterior a la fecha "desde".',
            'socio.max' => 'El filtro de socio es demasiado largo.',
            'libro.max' => 'El filtro de libro es demasiado largo.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ];
    }
}
