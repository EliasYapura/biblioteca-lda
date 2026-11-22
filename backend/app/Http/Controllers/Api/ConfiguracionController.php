<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActualizarConfiguracionRequest;
use App\Models\Configuracion;
use Illuminate\Http\JsonResponse;

/**
 * Plazos que define la administración (docs/api-contrato.md, 11.2).
 */
class ConfiguracionController extends Controller
{
    /**
     * GET /api/v1/configuracion
     */
    public function show(): JsonResponse
    {
        return $this->configuracion();
    }

    /**
     * PATCH /api/v1/configuracion — uno o los dos plazos. Las suspensiones en curso
     * conservan su fecha de fin: el plazo nuevo vale para las próximas.
     */
    public function update(ActualizarConfiguracionRequest $request): JsonResponse
    {
        foreach ($request->validated() as $clave => $dias) {
            Configuracion::guardar($clave, (string) $dias, $request->user()->id_usuario);
        }

        return $this->configuracion();
    }

    private function configuracion(): JsonResponse
    {
        return response()->json([
            'data' => [
                Configuracion::SUSPENSION_DIAS => Configuracion::diasDeSuspension(),
                Configuracion::NOVEDAD_DIAS => Configuracion::diasDeNovedad(),
            ],
        ]);
    }
}
