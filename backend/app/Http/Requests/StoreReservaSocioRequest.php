<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Reserva hecha por el propio socio desde su portal. La fecha de fin no se
 * recibe: se calcula en el servidor (7 días hábiles desde el inicio), igual
 * que lo hacía el JavaScript del legacy.
 */
class StoreReservaSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('portal-socio');
    }

    public function rules(): array
    {
        return [
            'id_ejemplar' => ['required', 'integer', Rule::exists('ejemplares', 'id_ejemplar')],
            'fecha_inicio' => ['required', 'date_format:Y-m-d', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_ejemplar.required' => 'El ejemplar es obligatorio.',
            'id_ejemplar.exists' => 'El ejemplar seleccionado no existe.',
            'fecha_inicio.required' => 'La fecha de retiro es obligatoria.',
            'fecha_inicio.date_format' => 'La fecha de retiro no es válida.',
            'fecha_inicio.after' => 'La fecha de retiro debe ser, como mínimo, mañana.',
        ];
    }
}
