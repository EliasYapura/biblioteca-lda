<?php

namespace App\Http\Requests\Api;

use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/reservas/{reserva}/cancelacion (docs/api-contrato.md, 10.4).
 *
 * El personal tiene que dejar el motivo, igual que en el mostrador. Para el socio es
 * opcional: si no lo indica, queda registrado que la canceló él.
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
        return $this->esDelPersonal()
            ? ['motivo' => ['required', 'string', 'max:1000']]
            : ['motivo' => ['nullable', 'string', 'max:500']];
    }

    public function messages(): array
    {
        return [
            'motivo.required' => 'El motivo de la cancelación es obligatorio.',
            'motivo.max' => $this->esDelPersonal()
                ? 'El motivo no puede superar los 1000 caracteres.'
                : 'El motivo no puede superar los 500 caracteres.',
        ];
    }

    public function motivo(): string
    {
        $motivo = trim((string) $this->validated('motivo'));

        return $motivo === '' ? self::MOTIVO_POR_DEFECTO : $motivo;
    }

    private function esDelPersonal(): bool
    {
        return $this->user()->tienePermiso(Permiso::RESERVAS_GESTIONAR);
    }
}
