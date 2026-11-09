<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/reservas/{reserva}/cancelacion — el socio cancela su reserva (RF-09).
 *
 * El motivo es opcional para el socio: el personal lo exige al cancelar desde el
 * mostrador, pero al socio no se le pide que justifique cambiar de idea.
 */
class CancelarReservaApiRequest extends FormRequest
{
    public const MOTIVO_POR_DEFECTO = 'Cancelada por el socio desde la aplicación.';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'motivo' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.max' => 'El motivo no puede superar los 500 caracteres.',
        ];
    }

    public function motivo(): string
    {
        $motivo = trim((string) $this->validated('motivo'));

        return $motivo === '' ? self::MOTIVO_POR_DEFECTO : $motivo;
    }
}
