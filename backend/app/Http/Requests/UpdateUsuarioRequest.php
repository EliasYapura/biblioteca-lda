<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * La contraseña no se edita aquí: tiene su propia acción (UsuarioController@updatePassword).
 */
class UpdateUsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::USUARIOS_GESTIONAR);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nombre_usuario' => mb_strtolower(trim((string) $this->input('nombre_usuario')))]);
    }

    public function rules(): array
    {
        $idUsuario = $this->route('usuario')->id_usuario;

        return [
            'nombre_usuario' => [
                'required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('usuarios', 'nombre_usuario')->ignore($idUsuario, 'id_usuario'),
            ],
            'rol' => ['required', Rule::in(Usuario::ROLES)],
            'id_socio' => [
                'nullable',
                'required_if:rol,'.Usuario::ROL_SOCIO,
                'integer',
                Rule::exists('socios', 'id_socio'),
                Rule::unique('usuarios', 'id_socio')->ignore($idUsuario, 'id_usuario'),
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
            'rol.required' => 'El rol es obligatorio.',
            'rol.in' => 'El rol seleccionado no es válido.',
            'id_socio.required_if' => 'Un usuario con rol socio necesita un socio vinculado.',
            'id_socio.exists' => 'El socio seleccionado no existe.',
            'id_socio.unique' => 'El socio seleccionado ya tiene un usuario asignado.',
        ];
    }
}
