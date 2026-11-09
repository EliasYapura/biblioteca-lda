<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Listado paginado de la API, con un filtro de estado opcional.
 *
 * Las subclases indican los estados admitidos y cuál se usa si no se pide ninguno.
 */
class ListadoRequest extends FormRequest
{
    public const POR_PAGINA = 20;

    public const POR_PAGINA_MAXIMO = 50;

    /**
     * Estados admitidos en el parámetro `estado`. Vacío si el listado no lo usa.
     *
     * @return array<int, string>
     */
    protected function estados(): array
    {
        return [];
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $reglas = [
            'page' => ['nullable', 'integer', 'min:1'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:'.self::POR_PAGINA_MAXIMO],
        ];

        if ($this->estados() !== []) {
            $reglas['estado'] = ['nullable', 'in:'.implode(',', $this->estados())];
        }

        return $reglas;
    }

    public function messages(): array
    {
        return [
            'estado.in' => 'El estado debe ser uno de: '.implode(', ', $this->estados()).'.',
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La página debe ser 1 o mayor.',
            'por_pagina.integer' => 'La cantidad por página debe ser un número entero.',
            'por_pagina.min' => 'La cantidad por página debe ser al menos 1.',
            'por_pagina.max' => 'La cantidad por página no puede superar '.self::POR_PAGINA_MAXIMO.'.',
        ];
    }

    /**
     * Estado pedido, o el primero de la lista si no se pidió ninguno.
     */
    public function estado(): ?string
    {
        return $this->validated('estado') ?? ($this->estados()[0] ?? null);
    }

    public function porPagina(): int
    {
        return (int) ($this->validated('por_pagina') ?? self::POR_PAGINA);
    }
}
