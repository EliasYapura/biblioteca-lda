<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * POST /api/v1/registro/verificacion — primer paso del registro (RF-01).
 *
 * El socio prueba que es él con dos datos de su ficha: el DNI y el correo que dejó en
 * la biblioteca. Con el DNI solo no alcanza, porque es un dato que conoce mucha gente.
 */
class VerificarRegistroRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dni' => ['required', 'regex:/^[0-9]{8}$/'],
            'correo' => ['required', 'email', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'dni.required' => 'Ingrese su DNI.',
            'dni.regex' => 'El DNI debe tener 8 dígitos, sin puntos.',
            'correo.required' => 'Ingrese el correo electrónico que registró en la biblioteca.',
            'correo.email' => 'El correo electrónico no es válido.',
            'correo.max' => 'El correo electrónico no puede superar los 100 caracteres.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'dni' => trim((string) $this->input('dni')),
            'correo' => trim((string) $this->input('correo')),
        ]);
    }
}
