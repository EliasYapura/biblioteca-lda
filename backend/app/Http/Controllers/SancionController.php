<?php

namespace App\Http\Controllers;

use App\Http\Requests\LevantarSancionRequest;
use App\Models\Socio;
use Illuminate\Http\RedirectResponse;

/**
 * Gestión de sanciones (funcionalidad nueva de la Etapa 1).
 * En el legacy la sanción solo podía quitarse editando la base de datos.
 */
class SancionController extends Controller
{
    public function destroy(LevantarSancionRequest $request, Socio $socio): RedirectResponse
    {
        $socio->quitarSancion($request->user()->id_usuario, $request->validated('motivo'));

        return redirect()->route('socios.show', $socio)->with('success', 'La sanción del socio fue levantada.');
    }
}
