<?php

namespace App\Http\Requests;

use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSocioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::SOCIOS_GESTIONAR);
    }

    public function rules(): array
    {
        return [
            'apellido' => ['required', 'string', 'max:100'],
            'nombres' => ['required', 'string', 'max:100'],
            'dni' => ['required', 'regex:/^[0-9]{8}$/', Rule::unique('socios', 'dni')],
            'domicilio' => ['required', 'string', 'max:200'],
            'localidad' => ['required', 'string', 'max:100'],
            'provincia' => ['required', 'string', 'max:100'],
            'telefono' => ['required', 'string', 'max:20'],
            'correo' => ['required', 'email', 'max:100'],
            'tipo' => ['required', Rule::in(['alumno', 'profesor'])],
            'carreras_o_materias' => ['required', 'string'],
            // Igual que el legacy: ambas imágenes obligatorias, solo JPG/JPEG, máximo 5 MB.
            'dni_frente' => ['required', 'file', 'extensions:jpg,jpeg', 'mimes:jpg,jpeg', 'max:5120'],
            'dni_dorso' => ['required', 'file', 'extensions:jpg,jpeg', 'mimes:jpg,jpeg', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'apellido.required' => 'El apellido es obligatorio.',
            'apellido.max' => 'El apellido no puede superar los 100 caracteres.',
            'nombres.required' => 'Los nombres son obligatorios.',
            'nombres.max' => 'Los nombres no pueden superar los 100 caracteres.',
            'dni.required' => 'El DNI es obligatorio.',
            'dni.regex' => 'El DNI debe tener exactamente 8 dígitos numéricos.',
            'dni.unique' => 'Ya existe un socio registrado con ese DNI.',
            'domicilio.required' => 'La dirección es obligatoria.',
            'domicilio.max' => 'La dirección no puede superar los 200 caracteres.',
            'localidad.required' => 'La localidad es obligatoria.',
            'localidad.max' => 'La localidad no puede superar los 100 caracteres.',
            'provincia.required' => 'La provincia es obligatoria.',
            'telefono.required' => 'El teléfono es obligatorio.',
            'telefono.max' => 'El teléfono no puede superar los 20 caracteres.',
            'correo.required' => 'El correo electrónico es obligatorio.',
            'correo.email' => 'El correo electrónico no es válido.',
            'correo.max' => 'El correo no puede superar los 100 caracteres.',
            'tipo.required' => 'El tipo de socio es obligatorio.',
            'tipo.in' => 'El tipo de socio debe ser alumno o profesor.',
            'carreras_o_materias.required' => 'Las carreras (alumno) o materias a cargo (profesor) son obligatorias.',
            'dni_frente.required' => 'La imagen del frente del DNI es obligatoria.',
            'dni_frente.extensions' => 'La imagen del frente del DNI debe ser JPG o JPEG.',
            'dni_frente.mimes' => 'La imagen del frente del DNI debe ser JPG o JPEG.',
            'dni_frente.max' => 'La imagen del frente del DNI no puede superar los 5 MB.',
            'dni_dorso.required' => 'La imagen del dorso del DNI es obligatoria.',
            'dni_dorso.extensions' => 'La imagen del dorso del DNI debe ser JPG o JPEG.',
            'dni_dorso.mimes' => 'La imagen del dorso del DNI debe ser JPG o JPEG.',
            'dni_dorso.max' => 'La imagen del dorso del DNI no puede superar los 5 MB.',
        ];
    }
}
