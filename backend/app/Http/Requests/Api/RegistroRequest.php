<?php

namespace App\Http\Requests\Api;

use Illuminate\Validation\Rule;

/**
 * POST /api/v1/registro — crea la cuenta del socio verificado (RF-01).
 *
 * Repite el DNI y el correo: la verificación se vuelve a hacer en el servidor al crear
 * la cuenta, porque el primer paso no deja ningún estado guardado.
 */
class RegistroRequest extends VerificarRegistroRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // Mismas reglas que el alta de usuarios del sistema web.
            'nombre_usuario' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('usuarios', 'nombre_usuario')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'nombre_usuario.required' => 'Elija un nombre de usuario.',
            'nombre_usuario.max' => 'El nombre de usuario no puede superar los 50 caracteres.',
            'nombre_usuario.regex' => 'El nombre de usuario solo puede contener minúsculas, números, puntos, guiones y guiones bajos.',
            'nombre_usuario.unique' => 'Ese nombre de usuario ya está en uso. Elija otro.',
            'password.required' => 'Elija una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ];
    }

    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge(['nombre_usuario' => trim((string) $this->input('nombre_usuario'))]);
    }
}
