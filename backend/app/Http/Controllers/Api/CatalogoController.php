<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CatalogoRequest;
use App\Http\Resources\LibroPublicoDetalleResource;
use App\Http\Resources\LibroPublicoResource;
use App\Models\Configuracion;
use App\Models\Libro;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Catálogo público (RF-03 a RF-06). Se consulta sin cuenta.
 *
 * Ningún endpoint de este controlador cambia su respuesta según haya o no un token:
 * lo protegido vive en CirculacionController.
 */
class CatalogoController extends Controller
{
    /**
     * GET /api/v1/catalogo/libros
     */
    public function index(CatalogoRequest $request): AnonymousResourceCollection
    {
        $dias = $this->fijarCriterioDeNovedad();
        [$columna, $direccion] = $request->orden();

        $libros = $this->librosPublicos()
            ->buscar($request->validated('q'))
            ->when($request->validated('disciplina'), fn (Builder $q, string $d) => $q->where('disciplina', $d))
            ->when($request->validated('editorial'), fn (Builder $q, string $e) => $q->where('editorial', $e))
            ->when($request->filtroActivo('disponibles'), fn (Builder $q) => $q->conEjemplaresDisponibles())
            ->when($request->filtroActivo('novedades'), fn (Builder $q) => $q->novedades($dias))
            ->when($request->filtroActivo('destacados'), fn (Builder $q) => $q->destacados())
            ->orderBy($columna, $direccion)
            // Desempate estable: sin él, dos libros con el mismo título podrían
            // aparecer en dos páginas o en ninguna.
            ->orderBy('id_libro')
            ->paginate($request->porPagina())
            ->withQueryString();

        return LibroPublicoResource::collection($libros)
            ->additional(['criterios' => ['novedad_dias' => $dias]]);
    }

    /**
     * GET /api/v1/catalogo/libros/{libro}
     *
     * Un libro dado de baja responde 404: para el público, ya no forma parte del catálogo.
     */
    public function show(int $libro): LibroPublicoDetalleResource
    {
        $this->fijarCriterioDeNovedad();

        return new LibroPublicoDetalleResource($this->librosPublicos()->findOrFail($libro));
    }

    /**
     * GET /api/v1/catalogo/disciplinas
     */
    public function disciplinas(): JsonResponse
    {
        return $this->valoresDistintos('disciplina');
    }

    /**
     * GET /api/v1/catalogo/editoriales
     */
    public function editoriales(): JsonResponse
    {
        return $this->valoresDistintos('editorial');
    }

    /**
     * GET /api/v1/catalogo/libros/{libro}/portada
     *
     * Las portadas se guardan en el disco privado y salen sólo por acá, así nunca se
     * publica por error otro archivo del almacenamiento.
     */
    public function portada(int $libro): StreamedResponse
    {
        $libro = Libro::activos()->findOrFail($libro);

        abort_unless($libro->tienePortada(), 404);

        return Storage::disk('local')->response($libro->rutaPortada(), headers: [
            // La dirección cambia con cada portada nueva (ver LibroPublicoResource).
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function librosPublicos(): Builder
    {
        return Libro::activos()
            ->withExists(['ejemplares as disponible' => fn (Builder $q) => $q->disponibles()]);
    }

    private function fijarCriterioDeNovedad(): int
    {
        return LibroPublicoResource::$diasNovedad = Configuracion::diasDeNovedad();
    }

    private function valoresDistintos(string $columna): JsonResponse
    {
        return response()->json([
            'data' => Libro::activos()
                ->distinct()
                ->orderBy($columna)
                ->pluck($columna)
                ->values(),
        ]);
    }
}
