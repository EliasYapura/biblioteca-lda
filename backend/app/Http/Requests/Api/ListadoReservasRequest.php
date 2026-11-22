<?php

namespace App\Http\Requests\Api;

use App\Support\Permiso;

/**
 * GET /api/v1/reservas — listado compartido por el personal y el socio
 * (docs/api-contrato.md, 10.1).
 *
 * `id_socio` es del personal: para el socio se ignora.
 */
class ListadoReservasRequest extends ListadoRequest
{
    public const PENDIENTES = 'pendientes';

    public const VENCIDAS = 'vencidas';

    public const EJECUTADAS = 'ejecutadas';

    public const CANCELADAS = 'canceladas';

    /** Ejecutadas y canceladas: el historial que muestra la aplicación. */
    public const FINALIZADAS = 'finalizadas';

    public const TODAS = 'todas';

    protected function estados(): array
    {
        return [self::PENDIENTES, self::VENCIDAS, self::EJECUTADAS, self::CANCELADAS, self::FINALIZADAS, self::TODAS];
    }

    public function rules(): array
    {
        return [
            ...parent::rules(),
            'retiro' => ['nullable', 'date_format:Y-m-d'],
            'id_socio' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            ...parent::messages(),
            'retiro.date_format' => 'La fecha de retiro tiene que tener el formato AAAA-MM-DD.',
            'id_socio.integer' => 'El socio tiene que ser un número.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function filtros(): array
    {
        $filtros = $this->safe()->only(['retiro', 'id_socio']);

        if (! $this->user()->tienePermiso(Permiso::RESERVAS_GESTIONAR)) {
            unset($filtros['id_socio']);
        }

        return array_filter($filtros, fn ($valor) => $valor !== null && $valor !== '');
    }
}
