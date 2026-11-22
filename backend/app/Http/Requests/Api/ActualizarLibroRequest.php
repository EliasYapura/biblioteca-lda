<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\UpdateLibroRequest;

/**
 * PATCH /api/v1/libros/{libro} (docs/api-contrato.md, 7.3).
 *
 * Las mismas reglas y mensajes que la edición del mostrador, pero parcial: sólo se
 * validan y guardan los campos que llegan. La portada tiene su propio endpoint, porque
 * PHP no interpreta multipart/form-data en PATCH.
 */
class ActualizarLibroRequest extends UpdateLibroRequest
{
    public function rules(): array
    {
        $reglas = parent::rules();
        unset($reglas['portada'], $reglas['quitar_portada']);

        return array_map(fn (array $regla) => ['sometimes', ...$regla], $reglas);
    }

    /**
     * El formulario web no envía la casilla sin marcar y por eso la toma como "no
     * destacado". Acá un campo ausente significa "sin cambios": sólo se normaliza la
     * descripción, y sólo si llega.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('descripcion')) {
            $descripcion = trim((string) $this->input('descripcion'));
            $this->merge(['descripcion' => $descripcion === '' ? null : $descripcion]);
        }
    }
}
