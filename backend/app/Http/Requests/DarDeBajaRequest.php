<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Baja lógica de socio, libro o ejemplar: el motivo es obligatorio
 * porque se registra en auditoria_bajas.
 */
class DarDeBajaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionar-biblioteca');
    }

    public function rules(): array
    {
        return [
            'motivo' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'El motivo de la baja es obligatorio.',
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.',
        ];
    }
}
