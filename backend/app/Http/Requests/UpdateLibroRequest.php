<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaDatosDeCatalogo;
use App\Models\Libro;
use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * La cantidad de ejemplares no se edita aquí: se deriva de los ejemplares
 * activos (en el legacy el campo era de solo lectura y se resincronizaba).
 */
class UpdateLibroRequest extends FormRequest
{
    use ValidaDatosDeCatalogo;

    public function authorize(): bool
    {
        return $this->user()->tienePermiso(Permiso::LIBROS_GESTIONAR);
    }

    public function rules(): array
    {
        return [
            ...$this->reglasDeCatalogo(),
            // Quitar la portada actual sin subir otra.
            'quitar_portada' => ['boolean'],
            'titulo' => ['required', 'string', 'max:200'],
            'isbn' => [
                'required',
                'string',
                'max:20',
                Rule::unique('libros', 'isbn')->ignore($this->route('libro')->id_libro, 'id_libro'),
            ],
            'autor' => ['required', 'string', 'max:150'],
            'edicion' => ['required', 'string', 'max:50'],
            'editorial' => ['required', 'string', 'max:100'],
            'disciplina' => ['required', Rule::in(Libro::DISCIPLINAS)],
        ];
    }

    public function messages(): array
    {
        return [
            ...$this->mensajesDeCatalogo(),
            'titulo.required' => 'El título es obligatorio.',
            'titulo.max' => 'El título no puede superar los 200 caracteres.',
            'isbn.required' => 'El ISBN es obligatorio.',
            'isbn.max' => 'El ISBN no puede superar los 20 caracteres.',
            'isbn.unique' => 'Ya existe otro libro registrado con ese ISBN.',
            'autor.required' => 'El autor es obligatorio.',
            'autor.max' => 'El autor no puede superar los 150 caracteres.',
            'edicion.required' => 'La edición es obligatoria.',
            'edicion.max' => 'La edición no puede superar los 50 caracteres.',
            'editorial.required' => 'La editorial es obligatoria.',
            'editorial.max' => 'La editorial no puede superar los 100 caracteres.',
            'disciplina.required' => 'La disciplina es obligatoria.',
            'disciplina.in' => 'La disciplina seleccionada no es válida.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepararDatosDeCatalogo();
        $this->merge(['quitar_portada' => $this->boolean('quitar_portada')]);
    }
}
