<?php

namespace App\Http\Controllers;

use App\Http\Requests\DarDeBajaRequest;
use App\Http\Requests\StoreSocioRequest;
use App\Http\Requests\UpdateSocioRequest;
use App\Models\Socio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SocioController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));

        $socios = Socio::activos()
            ->buscar($buscar)
            ->orderBy('apellido')
            ->orderBy('nombres')
            ->paginate(15)
            ->withQueryString();

        return view('socios.index', compact('socios', 'buscar'));
    }

    public function create(): View
    {
        return view('socios.create', ['socio' => new Socio(['provincia' => 'Santa Cruz'])]);
    }

    public function store(StoreSocioRequest $request): RedirectResponse
    {
        $socio = new Socio($request->safe()->except(['dni_frente', 'dni_dorso']));
        foreach (Socio::LADOS_DNI as $lado) {
            $socio->asignarImagenDni($lado, $request->file("dni_{$lado}"));
        }
        $socio->save();

        return redirect()->route('socios.index')->with('success', 'Socio creado exitosamente.');
    }

    public function show(Socio $socio): View
    {
        $socio->load(['auditoriaSanciones' => fn ($q) => $q->with('usuario')->latest('fecha_hora')]);

        return view('socios.show', compact('socio'));
    }

    public function edit(Socio $socio): View
    {
        return view('socios.edit', compact('socio'));
    }

    public function update(UpdateSocioRequest $request, Socio $socio): RedirectResponse
    {
        $socio->fill($request->safe()->except(['dni_frente', 'dni_dorso']));

        // Solo se reemplazan las imágenes que se suben de nuevo; la anterior se elimina.
        foreach (Socio::LADOS_DNI as $lado) {
            if ($request->hasFile("dni_{$lado}")) {
                $socio->asignarImagenDni($lado, $request->file("dni_{$lado}"));
            }
        }

        $socio->save();

        return redirect()->route('socios.index')->with('success', 'Socio actualizado exitosamente.');
    }

    public function destroy(DarDeBajaRequest $request, Socio $socio): RedirectResponse
    {
        $socio->darDeBaja($request->user()->id_usuario, $request->validated('motivo'));

        return redirect()->route('socios.index')->with('success', 'Socio dado de baja exitosamente.');
    }

    public function imagenDni(Socio $socio, string $lado): StreamedResponse
    {
        $ruta = $socio->rutaImagenDni($lado);

        abort_unless($ruta && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta);
    }
}
