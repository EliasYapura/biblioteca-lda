<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/socios/{socio}/dni (docs/api-contrato.md, 8.3): reemplaza una o las dos
 * imágenes del DNI. Mismo formato y tamaño que en el alta.
 */
class ImagenesDniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $imagen = ['file', 'extensions:jpg,jpeg', 'mimes:jpg,jpeg', 'max:5120'];

        return [
            'dni_frente' => ['required_without:dni_dorso', ...$imagen],
            'dni_dorso' => ['required_without:dni_frente', ...$imagen],
        ];
    }

    public function messages(): array
    {
        return [
            'dni_frente.required_without' => 'Falta la imagen del frente o del dorso del DNI.',
            'dni_dorso.required_without' => 'Falta la imagen del frente o del dorso del DNI.',
            'dni_frente.extensions' => 'La imagen del frente del DNI debe ser JPG o JPEG.',
            'dni_frente.mimes' => 'La imagen del frente del DNI debe ser JPG o JPEG.',
            'dni_frente.max' => 'La imagen del frente del DNI no puede superar los 5 MB.',
            'dni_dorso.extensions' => 'La imagen del dorso del DNI debe ser JPG o JPEG.',
            'dni_dorso.mimes' => 'La imagen del dorso del DNI debe ser JPG o JPEG.',
            'dni_dorso.max' => 'La imagen del dorso del DNI no puede superar los 5 MB.',
        ];
    }
}
