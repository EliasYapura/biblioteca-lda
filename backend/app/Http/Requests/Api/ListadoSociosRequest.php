<?php

namespace App\Http\Requests\Api;

/**
 * GET /api/v1/socios (docs/api-contrato.md, 8.1): búsqueda, paginado y, con
 * `sin_usuario=1`, sólo los socios que todavía no tienen una cuenta de acceso (los que se
 * pueden vincular al crear o editar un usuario).
 */
class ListadoSociosRequest extends ListadoRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'sin_usuario' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'sin_usuario.boolean' => 'El filtro sin_usuario tiene que ser 0 o 1.',
        ];
    }

    public function soloSinUsuario(): bool
    {
        return (bool) $this->validated('sin_usuario');
    }
}
