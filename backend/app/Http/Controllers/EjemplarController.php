<?php

namespace App\Http\Controllers;

use App\Http\Requests\DarDeBajaRequest;
use App\Http\Requests\StoreEjemplarRequest;
use App\Http\Requests\UpdateEjemplarRequest;
use App\Models\Ejemplar;
use App\Models\Libro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Gestión de ejemplares de un libro (legacy: libros/ejemplares.php y procesar_ejemplar.php).
 */
class EjemplarController extends Controller
{
    public function index(Libro $libro): View
    {
        return view('ejemplares.index', [
            'libro' => $libro,
            'ejemplares' => $libro->ejemplares()->activos()->orderBy('codigo_ejemplar')->get(),
            'estadisticas' => $libro->estadisticasEjemplares(),
        ]);
    }

    public function store(StoreEjemplarRequest $request, Libro $libro): RedirectResponse
    {
        DB::transaction(function () use ($request, $libro) {
            $libro->ejemplares()->create($request->validated());
            $libro->sincronizarCantidad();
        });

        return redirect()->route('libros.ejemplares.index', $libro)->with('success', 'Ejemplar creado exitosamente.');
    }

    public function update(UpdateEjemplarRequest $request, Ejemplar $ejemplar): RedirectResponse
    {
        $ejemplar->update($request->validated());

        return redirect()->route('libros.ejemplares.index', $ejemplar->id_libro)
            ->with('success', 'Ejemplar actualizado exitosamente.');
    }

    public function destroy(DarDeBajaRequest $request, Ejemplar $ejemplar): RedirectResponse
    {
        $ejemplar->darDeBaja($request->user()->id_usuario, $request->validated('motivo'));

        return redirect()->route('libros.ejemplares.index', $ejemplar->id_libro)
            ->with('success', 'Ejemplar dado de baja exitosamente.');
    }
}
