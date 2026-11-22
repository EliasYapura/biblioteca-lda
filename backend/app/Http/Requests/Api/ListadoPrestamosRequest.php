<?php

namespace App\Http\Requests\Api;

use App\Support\Permiso;

/**
 * GET /api/v1/prestamos — listado compartido por el personal y el socio
 * (docs/api-contrato.md, 9.1).
 *
 * Los filtros por socio (`id_socio`, `socio`) y por libro (`libro`) son del personal: para
 * el socio se ignoran, porque el listado ya está limitado a sus propios préstamos.
 */
class ListadoPrestamosRequest extends ListadoRequest
{
    public const ACTIVOS = 'activos';

    public const VENCIDOS = 'vencidos';

    public const DEVUELTOS = 'devueltos';

    public const TODOS = 'todos';

    protected function estados(): array
    {
        return [self::ACTIVOS, self::VENCIDOS, self::DEVUELTOS, self::TODOS];
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'vence' => ['nullable', 'date_format:Y-m-d'],
            'retiro_desde' => ['nullable', 'date_format:Y-m-d'],
            'retiro_hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:retiro_desde'],
            'id_socio' => ['nullable', 'integer'],
            'socio' => ['nullable', 'string', 'max:100'],
            'libro' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'vence.date_format' => 'La fecha de vencimiento tiene que tener el formato AAAA-MM-DD.',
            'retiro_desde.date_format' => 'La fecha desde tiene que tener el formato AAAA-MM-DD.',
            'retiro_hasta.date_format' => 'La fecha hasta tiene que tener el formato AAAA-MM-DD.',
            'retiro_hasta.after_or_equal' => 'La fecha hasta no puede ser anterior a la fecha desde.',
            'id_socio.integer' => 'El socio tiene que ser un número.',
            'socio.max' => 'La búsqueda de socio no puede superar los 100 caracteres.',
            'libro.max' => 'La búsqueda de libro no puede superar los 100 caracteres.',
        ];
    }

    /**
     * Filtros que valen para quien pide: los del personal se descartan para el socio.
     *
     * @return array<string, mixed>
     */
    public function filtros(): array
    {
        $filtros = $this->safe()->only(['vence', 'retiro_desde', 'retiro_hasta', 'id_socio', 'socio', 'libro']);

        if (! $this->user()->tienePermiso(Permiso::PRESTAMOS_GESTIONAR)) {
            unset($filtros['id_socio'], $filtros['socio'], $filtros['libro']);
        }

        return array_filter($filtros, fn ($valor) => $valor !== null && $valor !== '');
    }
}
