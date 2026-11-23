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
            // Las reglas del alta de usuarios del sistema web, más un mínimo de 4
            // caracteres: el mismo que pide la aplicación, para que un pedido directo a
            // la API no pueda crear un usuario que la aplicación no permite.
            'nombre_usuario' => ['required', 'string', 'min:4', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('usuarios', 'nombre_usuario')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.min' => 'El nombre de usuario debe tener al menos 4 caracteres.',
            'nombre_usuario.max' => 'El nombre de usuario no puede superar los 50 caracteres.',
            'nombre_usuario.regex' => 'El nombre de usuario solo puede contener minúsculas, números, puntos, guiones y guiones bajos.',
            'nombre_usuario.unique' => 'Ese nombre de usuario ya está en uso.',
            'password.required' => 'La contraseña es obligatoria.',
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
