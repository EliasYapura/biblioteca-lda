<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Parámetros que define la administración: la duración de la suspensión por sanciones
 * acumuladas y el plazo de novedad del catálogo. Es exclusivo del administrador: cambia
 * una política de la biblioteca, no una operación diaria.
 *
 * Sólo devuelve el diseño: los valores se leen y guardan por la API
 * (Api\ConfiguracionController), desde resources/js/paginas/configuracion.js.
 */
class ConfiguracionController extends Controller
{
    public function edit(): View
    {
        return view('configuracion.edit');
    }
}
