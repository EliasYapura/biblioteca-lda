<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidaDatosDeCatalogo;
use App\Models\Libro;
use App\Support\Permiso;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * El ISBN no se valida como único: igual que en el legacy, si ya existe
 * se incrementa el stock del libro existente en lugar de rechazar el alta.
 */
class StoreLibroRequest extends FormRequest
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
            'titulo' => ['required', 'string', 'max:200'],
            'isbn' => ['required', 'string', 'max:20'],
            'autor' => ['required', 'string', 'max:150'],
            'edicion' => ['required', 'string', 'max:50'],
            'editorial' => ['required', 'string', 'max:100'],
            'disciplina' => ['required', Rule::in(Libro::DISCIPLINAS)],
            'cantidad_ejemplares' => ['required', 'integer', 'min:1', 'max:999'],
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
            'autor.required' => 'El autor es obligatorio.',
            'autor.max' => 'El autor no puede superar los 150 caracteres.',
            'edicion.required' => 'La edición es obligatoria.',
            'edicion.max' => 'La edición no puede superar los 50 caracteres.',
            'editorial.required' => 'La editorial es obligatoria.',
            'editorial.max' => 'La editorial no puede superar los 100 caracteres.',
            'disciplina.required' => 'La disciplina es obligatoria.',
            'disciplina.in' => 'La disciplina seleccionada no es válida.',
            'cantidad_ejemplares.required' => 'La cantidad de ejemplares es obligatoria.',
            'cantidad_ejemplares.integer' => 'La cantidad de ejemplares debe ser un número entero.',
            'cantidad_ejemplares.min' => 'La cantidad mínima es 1 ejemplar.',
            'cantidad_ejemplares.max' => 'No se pueden ingresar más de 999 ejemplares a la vez.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->prepararDatosDeCatalogo();
    }
}
