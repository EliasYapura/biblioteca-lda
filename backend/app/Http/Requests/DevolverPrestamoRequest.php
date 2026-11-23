<?php

namespace App\Http\Requests;

use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;

class DevolverPrestamoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::PRESTAMOS_GESTIONAR);
    }

    public function rules(): array
    {
        return [
            'observacion' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'observacion.max' => 'La observación no puede superar los 1000 caracteres.',
        ];
    }
}
