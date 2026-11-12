<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * El socio cancela su propia reserva desde el portal web (RF-09).
 *
 * Igual que en la aplicación móvil, el motivo es opcional: es el socio quien decide no
 * retirar el libro, y no tiene que justificarlo. Si no lo indica, queda registrado de
 * dónde vino la cancelación.
 */
class CancelarReservaSocioRequest extends FormRequest
{
    public const MOTIVO_POR_DEFECTO = 'Cancelada por el socio desde el portal web.';

    public function authorize(): bool
    {
        // La ruta ya exige el rol socio, y el controlador sólo busca entre sus reservas.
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
