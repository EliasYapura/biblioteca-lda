<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/sesiones — ingreso desde la aplicación móvil.
 */
class IngresoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_usuario' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
            // Nombre del dispositivo: identifica el token, para poder cerrar la sesión
            // de un teléfono sin cerrar la de los demás.
            'dispositivo' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.max' => 'El nombre de usuario no puede superar los 50 caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'dispositivo.required' => 'Falta identificar el dispositivo.',
            'dispositivo.max' => 'El nombre del dispositivo no puede superar los 100 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nombre_usuario' => trim((string) $this->input('nombre_usuario')),
            'dispositivo' => trim((string) $this->input('dispositivo')),
        ]);
    }
}
