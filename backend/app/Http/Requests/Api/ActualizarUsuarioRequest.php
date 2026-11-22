<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\UpdateUsuarioRequest;
use App\Models\Usuario;
use Illuminate\Validation\Validator;

/**
 * PATCH /api/v1/usuarios/{usuario} (docs/api-contrato.md, 11.1).
 *
 * Las mismas reglas y mensajes que la edición del mostrador, pero parcial: sólo se
 * validan los campos que llegan.
 */
class ActualizarUsuarioRequest extends UpdateUsuarioRequest
{
    public function rules(): array
    {
        return array_map(fn (array $regla) => ['sometimes', ...$regla], parent::rules());
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('nombre_usuario')) {
            parent::prepareForValidation();
        }
    }

    /**
     * Con la edición parcial, "rol: socio" puede llegar sin `id_socio`. Alcanza con el
     * socio que ya tenía vinculado; si no tenía ninguno, falta indicarlo.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            /** @var Usuario $usuario */
            $usuario = $this->route('usuario');
            $rol = $this->input('rol', $usuario->rol);
            $idSocio = $this->has('id_socio') ? $this->input('id_socio') : $usuario->id_socio;

            if ($rol === Usuario::ROL_SOCIO && $idSocio === null && ! $validator->errors()->has('id_socio')) {
                $validator->errors()->add('id_socio', $this->messages()['id_socio.required_if']);
            }
        }];
    }
}
