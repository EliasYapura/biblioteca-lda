<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * GET /api/v1/catalogo/circulacion?libros=1,2,3 — circulación de una página del catálogo.
 */
class CirculacionRequest extends FormRequest
{
    public const MAXIMO_LIBROS = 50;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'libros' => ['required', 'string', 'regex:/^\d+(,\d+)*$/'],
            'ids' => ['array', 'max:'.self::MAXIMO_LIBROS],
        ];
    }

    public function messages(): array
    {
        return [
            'libros.required' => 'Los libros son obligatorios, separados por comas.',
            'libros.regex' => 'Los libros deben ser números separados por comas, sin espacios.',
            'ids.max' => 'Se pueden consultar hasta '.self::MAXIMO_LIBROS.' libros a la vez.',
        ];
    }

    /**
     * @return array<int, int>
     */
    public function ids(): array
    {
        return $this->validated('ids');
    }

    protected function prepareForValidation(): void
    {
        $lista = (string) $this->query('libros');

        $ids = preg_match('/^\d+(,\d+)*$/', $lista)
            ? array_values(array_unique(array_map('intval', explode(',', $lista))))
            : [];

        $this->merge(['ids' => $ids]);
    }
}
