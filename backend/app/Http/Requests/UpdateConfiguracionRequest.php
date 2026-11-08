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
        ];
    }
}
