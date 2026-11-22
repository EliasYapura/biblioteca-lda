<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\UpdateConfiguracionRequest;

/**
 * PATCH /api/v1/configuracion (docs/api-contrato.md, 11.2).
 *
 * Los mismos límites y mensajes que el formulario del mostrador, pero alcanza con
 * enviar uno de los dos plazos.
 */
class ActualizarConfiguracionRequest extends UpdateConfiguracionRequest
{
    public function rules(): array
    {
        $reglas = parent::rules();
        $reglas['suspension_dias'][0] = 'required_without:novedad_dias';
        $reglas['novedad_dias'][0] = 'required_without:suspension_dias';

        return $reglas;
    }

    public function messages(): array
    {
        $falta = 'Falta indicar al menos uno de los dos plazos.';

        return [
            ...parent::messages(),
            'suspension_dias.required_without' => $falta,
            'novedad_dias.required_without' => $falta,
        ];
    }
}
