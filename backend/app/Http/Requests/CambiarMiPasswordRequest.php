<?php

namespace App\Http\Requests;

use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Cambio de la propia contraseña del socio, desde el portal o por la API
 * (PUT /api/v1/cuenta/password). Exige la contraseña actual.
 */
class CambiarMiPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::CUENTA_PROPIA);
    }

    public function rules(): array
    {
        return [
            'password_actual' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed', 'different:password_actual'],
        ];
    }

    public function messages(): array
    {
        return [
            'password_actual.required' => 'La contraseña actual es obligatoria.',
            'password_actual.current_password' => 'La contraseña actual es incorrecta.',
            'password.required' => 'La nueva contraseña es obligatoria.',
            'password.min' => 'La nueva contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas nuevas no coinciden.',
            'password.different' => 'La nueva contraseña debe ser distinta de la actual.',
        ];
    }
}
