<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateConfiguracionRequest;
use App\Models\Configuracion;
use App\Models\Socio;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Parámetros que define la administración.
 *
 * Por ahora sólo la duración de la suspensión por sanciones acumuladas. Es exclusivo
 * del administrador: cambia una política de la biblioteca, no una operación diaria.
 */
class ConfiguracionController extends Controller
{
    public function edit(): View
    {
        return view('configuracion.edit', [
            'diasSuspension' => Configuracion::diasDeSuspension(),
            'sancionesParaSuspender' => Socio::SANCIONES_PARA_SUSPENDER,
            'minimo' => Configuracion::SUSPENSION_DIAS_MINIMO,
            'maximo' => Configuracion::SUSPENSION_DIAS_MAXIMO,
            'diasNovedad' => Configuracion::diasDeNovedad(),
            'novedadMinimo' => Configuracion::NOVEDAD_DIAS_MINIMO,
            'novedadMaximo' => Configuracion::NOVEDAD_DIAS_MAXIMO,
        ]);
    }

    public function update(UpdateConfiguracionRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        Configuracion::guardar(
            Configuracion::SUSPENSION_DIAS,
            (string) $datos['suspension_dias'],
            $request->user()->id_usuario,
        );

        Configuracion::guardar(
            Configuracion::NOVEDAD_DIAS,
            (string) $datos['novedad_dias'],
            $request->user()->id_usuario,
        );

        return redirect()
            ->route('configuracion.edit')
            ->with('success', 'Configuración actualizada.');
    }
}
