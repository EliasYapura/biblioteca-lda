<?php

namespace App\Http\Requests;

use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Igual que el legacy: de un ejemplar existente solo se edita la observación.
 */
class UpdateEjemplarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::LIBROS_GESTIONAR);
    }

    public function rules(): array
    {
        return [
            'observacion' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'observacion.required' => 'La observación es obligatoria.',
            'observacion.max' => 'La observación no puede superar los 1000 caracteres.',
        ];
    }
}
