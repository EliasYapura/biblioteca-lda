<?php

namespace App\Http\Requests;

use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEjemplarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::LIBROS_GESTIONAR);
    }

    public function rules(): array
    {
        return [
            'codigo_ejemplar' => ['required', 'string', 'max:50', Rule::unique('ejemplares', 'codigo_ejemplar')],
            'observacion' => ['required', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo_ejemplar.required' => 'El código del ejemplar es obligatorio.',
            'codigo_ejemplar.max' => 'El código no puede superar los 50 caracteres.',
            'codigo_ejemplar.unique' => 'Ya existe un ejemplar con ese código.',
            'observacion.required' => 'La observación es obligatoria.',
            'observacion.max' => 'La observación no puede superar los 1000 caracteres.',
        ];
    }
}
