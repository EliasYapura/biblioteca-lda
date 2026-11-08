<?php

namespace App\Http\Requests;

use App\Models\Configuracion;
use Illuminate\Foundation\Http\FormRequest;

class UpdateConfiguracionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('gestionar-usuarios');
    }

    public function rules(): array
    {
        return [
            'suspension_dias' => [
                'required',
                'integer',
                'min:'.Configuracion::SUSPENSION_DIAS_MINIMO,
                'max:'.Configuracion::SUSPENSION_DIAS_MAXIMO,
            ],
            'novedad_dias' => [
                'required',
                'integer',
                'min:'.Configuracion::NOVEDAD_DIAS_MINIMO,
                'max:'.Configuracion::NOVEDAD_DIAS_MAXIMO,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'suspension_dias.required' => 'Indique cuántos días dura la suspensión.',
            'suspension_dias.integer' => 'La duración debe ser un número entero de días.',
            'suspension_dias.min' => 'La suspensión debe durar al menos '
                .Configuracion::SUSPENSION_DIAS_MINIMO.' día.',
            'suspension_dias.max' => 'La suspensión no puede superar los '
                .Configuracion::SUSPENSION_DIAS_MAXIMO.' días: debe ser temporal, no una baja encubierta.',
            'novedad_dias.required' => 'Indique durante cuántos días un libro nuevo figura como novedad.',
            'novedad_dias.integer' => 'El plazo de novedad debe ser un número entero de días.',
            'novedad_dias.min' => 'El plazo de novedad debe ser de al menos '
                .Configuracion::NOVEDAD_DIAS_MINIMO.' día.',
            'novedad_dias.max' => 'El plazo de novedad no puede superar los '
                .Configuracion::NOVEDAD_DIAS_MAXIMO.' días.',
        ];
    }
}
