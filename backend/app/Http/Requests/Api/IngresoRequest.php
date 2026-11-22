<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * POST /api/v1/sesiones — ingreso desde la aplicación móvil o desde el navegador.
 */
class IngresoRequest extends FormRequest
{
    public const CLIENTE_APP = 'app';

    public const CLIENTE_WEB = 'web';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_usuario' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
            // De qué cliente viene el ingreso: define la vigencia del token y si reemplaza
            // al anterior del mismo dispositivo (docs/api-contrato.md, 1.4).
            'cliente' => ['required', Rule::in([self::CLIENTE_APP, self::CLIENTE_WEB])],
            // Nombre del teléfono o del navegador: identifica el token en la base.
            'dispositivo' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.max' => 'El nombre de usuario no puede superar los 50 caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'cliente.required' => 'Falta indicar desde qué cliente se ingresa.',
            'cliente.in' => 'El cliente tiene que ser app o web.',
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
