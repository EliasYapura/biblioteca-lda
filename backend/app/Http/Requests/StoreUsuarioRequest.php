<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::USUARIOS_GESTIONAR);
    }

    /**
     * Igual que el legacy, el nombre de usuario se guarda en minúsculas y sin espacios alrededor.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['nombre_usuario' => mb_strtolower(trim((string) $this->input('nombre_usuario')))]);
    }

    public function rules(): array
    {
        return [
            'nombre_usuario' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('usuarios', 'nombre_usuario')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'rol' => ['required', Rule::in(Usuario::ROLES)],
            'id_socio' => [
                'nullable',
                'required_if:rol,'.Usuario::ROL_SOCIO,
                'integer',
                Rule::exists('socios', 'id_socio')->where('activo', true),
                Rule::unique('usuarios', 'id_socio'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_usuario.required' => 'El nombre de usuario es obligatorio.',
            'nombre_usuario.max' => 'El nombre de usuario no puede superar los 50 caracteres.',
            'nombre_usuario.regex' => 'El nombre de usuario solo puede contener letras, números, puntos, guiones y guiones bajos.',
            'nombre_usuario.unique' => 'Ese nombre de usuario ya existe.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.min' => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'rol.required' => 'El rol es obligatorio.',
            'rol.in' => 'El rol seleccionado no es válido.',
            'id_socio.required_if' => 'Un usuario con rol socio necesita un socio vinculado.',
            'id_socio.exists' => 'El socio seleccionado no existe o está dado de baja.',
            'id_socio.unique' => 'El socio seleccionado ya tiene un usuario asignado.',
        ];
    }
}
