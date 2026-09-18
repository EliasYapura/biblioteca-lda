<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionar-biblioteca');
    }

    public function rules(): array
    {
        return [
            'id_socio' => ['required', 'integer', Rule::exists('socios', 'id_socio')],
            'id_ejemplar' => ['required', 'integer', Rule::exists('ejemplares', 'id_ejemplar')],
            'fecha_inicio' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'fecha_fin' => ['required', 'date_format:Y-m-d', 'after:fecha_inicio'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_socio.required' => 'Debe seleccionar un socio.',
            'id_socio.exists' => 'El socio seleccionado no existe.',
            'id_ejemplar.required' => 'Debe seleccionar un ejemplar.',
            'id_ejemplar.exists' => 'El ejemplar seleccionado no existe.',
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date_format' => 'La fecha de inicio no es válida.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
            'fecha_fin.required' => 'La fecha de fin es obligatoria.',
            'fecha_fin.date_format' => 'La fecha de fin no es válida.',
            'fecha_fin.after' => 'La fecha de fin debe ser posterior a la fecha de inicio.',
        ];
    }
}
