<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Concerns\ValidaDatosDeCatalogo;
use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/libros/{libro}/portada (docs/api-contrato.md, 7.5): las mismas reglas
 * de la portada que el alta, pero el archivo es obligatorio.
 */
class PortadaRequest extends FormRequest
{
    use ValidaDatosDeCatalogo;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $portada = $this->reglasDeCatalogo()['portada'];
        $portada[array_search('nullable', $portada, true)] = 'required';

        return ['portada' => $portada];
    }

    public function messages(): array
    {
        return [
            ...$this->mensajesDeCatalogo(),
            'portada.required' => 'La portada es obligatoria.',
        ];
    }
}
