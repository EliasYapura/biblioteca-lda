<?php

namespace App\Http\Requests;

use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Resolución de una solicitud de renovación.
 *
 * El motivo es obligatorio al rechazar, porque el socio tiene que entender por qué no
 * se le concedió. Al aprobar es opcional: alcanza con la aprobación.
 */
class ResolverSolicitudRenovacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::SOLICITUDES_RESOLVER);
    }

    public function rules(): array
    {
        $obligatorio = $this->routeIs('api.solicitudes.rechazar');

        return [
            'motivo' => [
                $obligatorio ? 'required' : 'nullable',
                'string',
                'min:5',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'El motivo del rechazo es obligatorio: el socio lo va a ver.',
            'motivo.min' => 'El motivo debe tener al menos 5 caracteres.',
            'motivo.max' => 'El motivo no puede superar los 1000 caracteres.',
        ];
    }
}
