<?php

namespace App\Http\Controllers;

use App\Http\Requests\DarDeBajaRequest;
use App\Http\Requests\StoreSocioRequest;
use App\Http\Requests\UpdateSocioRequest;
use App\Models\Socio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SocioController extends Controller
{
    /**
     * Carpeta del disco privado "local" (storage/app/private/dni). Las imágenes
     * del DNI no se exponen públicamente: se sirven por imagenDni() a usuarios autorizados.
     */
    private const CARPETA_DNI = 'dni';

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
        $datos = $request->safe()->except(['dni_frente', 'dni_dorso']);
        $datos['dni_frente_imagen'] = $this->guardarImagenDni($request->file('dni_frente'), $datos['dni'], 'frente');
        $datos['dni_dorso_imagen'] = $this->guardarImagenDni($request->file('dni_dorso'), $datos['dni'], 'dorso');

        Socio::create($datos);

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
        $datos = $request->safe()->except(['dni_frente', 'dni_dorso']);

        // Solo se reemplazan las imágenes que se suben de nuevo; la anterior se elimina.
        foreach (['frente', 'dorso'] as $lado) {
            if ($request->hasFile("dni_{$lado}")) {
                $anterior = $socio->{"dni_{$lado}_imagen"};
                $datos["dni_{$lado}_imagen"] = $this->guardarImagenDni($request->file("dni_{$lado}"), $datos['dni'], $lado);

                if ($anterior) {
                    Storage::disk('local')->delete(self::CARPETA_DNI.'/'.$anterior);
                }
            }
        }

        $socio->update($datos);

        return redirect()->route('socios.index')->with('success', 'Socio actualizado exitosamente.');
    }

    public function destroy(DarDeBajaRequest $request, Socio $socio): RedirectResponse
    {
        $socio->darDeBaja($request->user()->id_usuario, $request->validated('motivo'));

        return redirect()->route('socios.index')->with('success', 'Socio dado de baja exitosamente.');
    }

    public function imagenDni(Socio $socio, string $lado): StreamedResponse
    {
        $archivo = $socio->{"dni_{$lado}_imagen"};
        $ruta = self::CARPETA_DNI.'/'.$archivo;

        abort_unless($archivo && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta);
    }

    /**
     * Mismo formato de nombre que el legacy: {dni}_dni_{lado}_{timestamp}.jpg
     */
    private function guardarImagenDni(UploadedFile $archivo, string $dni, string $lado): string
    {
        $nombre = "{$dni}_dni_{$lado}_".now()->timestamp.'.'.strtolower($archivo->getClientOriginalExtension());

        $archivo->storeAs(self::CARPETA_DNI, $nombre, 'local');

        return $nombre;
    }
}
