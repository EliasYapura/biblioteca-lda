<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActualizarLibroRequest;
use App\Http\Requests\Api\ListadoLibrosRequest;
use App\Http\Requests\Api\PortadaRequest;
use App\Http\Requests\DarDeBajaRequest;
use App\Http\Requests\StoreLibroRequest;
use App\Http\Resources\LibroPublicoResource;
use App\Http\Resources\LibroResource;
use App\Models\Configuracion;
use App\Models\Libro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Libros, para el personal (docs/api-contrato.md, sección 7).
 *
 * Valida con los mismos Form Requests que el mostrador y aplica las reglas del modelo
 * Libro: el ingreso por ISBN, la portada y la baja lógica con auditoría.
 */
class LibroController extends Controller
{
    /**
     * GET /api/v1/libros?buscar=&disponibles=1
     */
    public function index(ListadoLibrosRequest $request): AnonymousResourceCollection
    {
        $this->fijarCriterioDeNovedad();

        $libros = Libro::activos()
            ->buscar(trim((string) $request->query('buscar')))
            ->when($request->soloDisponibles(), fn ($q) => $q->conEjemplaresDisponibles())
            ->conDisponibles()
            ->orderBy('titulo')
            ->orderBy('id_libro')
            ->paginate($request->porPagina())
            ->withQueryString();

        return LibroResource::collection($libros);
    }

    /**
     * POST /api/v1/libros (multipart/form-data, con la portada opcional)
     *
     * Igual que en el mostrador, un ISBN que ya existe no crea otro libro: suma los
     * ejemplares al existente y no toca sus datos. Responde 201 si el libro es nuevo y
     * 200 si ya existía; `meta` lo informa en los dos casos.
     */
    public function store(StoreLibroRequest $request): JsonResponse
    {
        $datos = $request->safe()->except(['portada', 'cantidad_ejemplares']);
        $cantidad = (int) $request->validated('cantidad_ejemplares');

        [$libro, $esNuevo] = Libro::registrarIngreso($datos, $cantidad);

        if ($esNuevo && $request->hasFile('portada')) {
            $libro->guardarPortada($request->file('portada'));
        }

        $respuesta = $this->recurso($libro)
            ->additional(['meta' => ['isbn_existente' => ! $esNuevo, 'ejemplares_agregados' => $cantidad]])
            ->response();

        return $esNuevo
            ? $respuesta->setStatusCode(201)->header('Location', route('api.libros.show', $libro))
            : $respuesta;
    }

    /**
     * GET /api/v1/libros/{libro} — con el plazo de novedad vigente, para explicar por qué
     * el libro es novedad o no, igual que el listado del catálogo.
     */
    public function show(Libro $libro): LibroResource
    {
        return $this->recurso($libro)
            ->additional(['criterios' => ['novedad_dias' => LibroPublicoResource::$diasNovedad]]);
    }

    /**
     * PATCH /api/v1/libros/{libro}
     */
    public function update(ActualizarLibroRequest $request, Libro $libro): LibroResource
    {
        $libro->update($request->validated());

        return $this->recurso($libro);
    }

    /**
     * DELETE /api/v1/libros/{libro} — baja lógica, con el motivo en el cuerpo. No se
     * puede dar de baja un libro con ejemplares prestados o reservados (409).
     */
    public function destroy(DarDeBajaRequest $request, Libro $libro): Response
    {
        $libro->darDeBaja($request->user()->id_usuario, $request->validated('motivo'));

        return response()->noContent();
    }

    /**
     * POST /api/v1/libros/{libro}/portada — sube o reemplaza la portada y borra la
     * anterior.
     */
    public function portada(PortadaRequest $request, Libro $libro): LibroResource
    {
        $libro->guardarPortada($request->file('portada'));

        return $this->recurso($libro);
    }

    /**
     * DELETE /api/v1/libros/{libro}/portada
     */
    public function quitarPortada(Libro $libro): Response
    {
        $libro->quitarPortada();

        return response()->noContent();
    }

    private function recurso(Libro $libro): LibroResource
    {
        $this->fijarCriterioDeNovedad();

        // El mismo conteo que Libro::conDisponibles() agrega en el listado.
        return new LibroResource($libro->fresh()->loadCount([
            'ejemplares as disponibles_count' => fn ($q) => $q->disponibles(),
        ]));
    }

    private function fijarCriterioDeNovedad(): void
    {
        LibroPublicoResource::$diasNovedad = Configuracion::diasDeNovedad();
    }
}
