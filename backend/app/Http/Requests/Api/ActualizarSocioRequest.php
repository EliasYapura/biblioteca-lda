<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\UpdateSocioRequest;

/**
 * PATCH /api/v1/socios/{socio} (docs/api-contrato.md, 8.3).
 *
 * Las mismas reglas y mensajes que la edición del mostrador, pero parcial: sólo se
 * validan los campos que llegan. Las imágenes del DNI no van acá, porque PHP no
 * interpreta multipart/form-data en PATCH: tienen su propio endpoint.
 */
class ActualizarSocioRequest extends UpdateSocioRequest
{
    public function rules(): array
    {
        $reglas = parent::rules();
        unset($reglas['dni_frente'], $reglas['dni_dorso']);

        return array_map(fn (array $regla) => ['sometimes', ...$regla], $reglas);
    }
}
