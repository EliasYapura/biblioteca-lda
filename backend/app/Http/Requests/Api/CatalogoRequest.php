<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * GET /api/v1/catalogo/libros — búsqueda, filtros, orden y paginado.
 *
 * Un parámetro inválido es un error, no se ignora: si la aplicación pide un orden que
 * no existe, mostrar resultados en otro orden sería mostrar algo distinto de lo pedido.
 */
class CatalogoRequest extends FormRequest
{
    /**
     * Valores de `orden`: campo ascendente, o con "-" delante para descendente.
     */
    public const ORDENES = ['titulo', '-titulo', 'fecha_alta', '-fecha_alta'];

    public const POR_PAGINA = 20;

    public const POR_PAGINA_MAXIMO = 50;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'disciplina' => ['nullable', 'string', 'max:100'],
            'editorial' => ['nullable', 'string', 'max:100'],
            'disponibles' => ['nullable', 'boolean'],
            'novedades' => ['nullable', 'boolean'],
            'destacados' => ['nullable', 'boolean'],
            'orden' => ['nullable', 'in:'.implode(',', self::ORDENES)],
            'page' => ['nullable', 'integer', 'min:1'],
            'por_pagina' => ['nullable', 'integer', 'min:1', 'max:'.self::POR_PAGINA_MAXIMO],
        ];
    }

    public function messages(): array
    {
        return [
            'q.max' => 'La búsqueda no puede superar los 100 caracteres.',
            'disponibles.boolean' => 'El filtro de disponibles debe ser 1 o 0.',
            'novedades.boolean' => 'El filtro de novedades debe ser 1 o 0.',
            'destacados.boolean' => 'El filtro de destacados debe ser 1 o 0.',
            'orden.in' => 'El orden debe ser uno de: '.implode(', ', self::ORDENES).'.',
            'page.integer' => 'La página debe ser un número entero.',
            'page.min' => 'La página debe ser 1 o mayor.',
            'por_pagina.integer' => 'La cantidad por página debe ser un número entero.',
            'por_pagina.min' => 'La cantidad por página debe ser al menos 1.',
            'por_pagina.max' => 'La cantidad por página no puede superar '.self::POR_PAGINA_MAXIMO.'.',
        ];
    }

    /**
     * @return array{0: string, 1: string} Columna y dirección.
     */
    public function orden(): array
    {
        $orden = $this->validated('orden') ?? 'titulo';

        return str_starts_with($orden, '-')
            ? [substr($orden, 1), 'desc']
            : [$orden, 'asc'];
    }

    public function porPagina(): int
    {
        return (int) ($this->validated('por_pagina') ?? self::POR_PAGINA);
    }

    public function filtroActivo(string $filtro): bool
    {
        return (bool) $this->validated($filtro);
    }

    protected function prepareForValidation(): void
    {
        $limpios = [];

        foreach (['q', 'disciplina', 'editorial'] as $campo) {
            if ($this->has($campo)) {
                $valor = trim((string) $this->query($campo));
                $limpios[$campo] = $valor === '' ? null : $valor;
            }
        }

        $this->merge($limpios);
    }
}
