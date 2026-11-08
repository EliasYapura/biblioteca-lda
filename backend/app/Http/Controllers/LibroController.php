<?php

namespace App\Http\Controllers;

use App\Http\Requests\DarDeBajaRequest;
use App\Http\Requests\StoreLibroRequest;
use App\Http\Requests\UpdateLibroRequest;
use App\Models\Configuracion;
use App\Models\Libro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibroController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));

        $libros = Libro::activos()
            ->buscar($buscar)
            ->conDisponibles()
            ->orderBy('titulo')
            ->paginate(15)
            ->withQueryString();

        return view('libros.index', compact('libros', 'buscar'));
    }

    public function create(): View
    {
        return view('libros.create', ['libro' => new Libro]);
    }

    public function store(StoreLibroRequest $request): RedirectResponse
    {
        $datos = $request->safe()->except(['portada']);
        $cantidad = (int) $datos['cantidad_ejemplares'];
        unset($datos['cantidad_ejemplares']);

        [$libro, $esNuevo] = Libro::registrarIngreso($datos, $cantidad);

        // Si el ISBN ya existía sólo se suman ejemplares, como en el legacy: los datos
        // del formulario, portada incluida, no pisan los del libro existente.
        if ($esNuevo && $request->hasFile('portada')) {
            $libro->guardarPortada($request->file('portada'));
        }

        $mensaje = $esNuevo
            ? 'Libro creado exitosamente junto con sus ejemplares.'
            : "El ISBN ya existía: se agregaron {$cantidad} ejemplar(es) a \"{$libro->titulo}\".";

        return redirect()->route('libros.index')->with('success', $mensaje);
    }

    public function show(Libro $libro): View
    {
        $libro->load(['ejemplares' => fn ($q) => $q->disponibles()->orderBy('codigo_ejemplar')]);

        $diasNovedad = Configuracion::diasDeNovedad();

        return view('libros.show', [
            'libro' => $libro,
            'estadisticas' => $libro->estadisticasEjemplares(),
            'diasNovedad' => $diasNovedad,
            'esNovedad' => $libro->esNovedad($diasNovedad),
        ]);
    }

    public function edit(Libro $libro): View
    {
        return view('libros.edit', compact('libro'));
    }

    public function update(UpdateLibroRequest $request, Libro $libro): RedirectResponse
    {
        $libro->update($request->safe()->except(['portada', 'quitar_portada']));
        $libro->sincronizarCantidad();

        if ($request->hasFile('portada')) {
            $libro->guardarPortada($request->file('portada'));
        } elseif ($request->validated('quitar_portada')) {
            $libro->quitarPortada();
        }

        return redirect()->route('libros.index')->with('success', 'Libro actualizado exitosamente.');
    }

    public function destroy(DarDeBajaRequest $request, Libro $libro): RedirectResponse
    {
        $libro->darDeBaja($request->user()->id_usuario, $request->validated('motivo'));

        return redirect()->route('libros.index')->with('success', 'Libro dado de baja exitosamente.');
    }
}
