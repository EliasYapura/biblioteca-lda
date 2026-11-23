<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ActualizarSocioRequest;
use App\Http\Requests\Api\ImagenesDniRequest;
use App\Http\Requests\Api\ListadoSociosRequest;
use App\Http\Requests\DarDeBajaRequest;
use App\Http\Requests\LevantarSancionRequest;
use App\Http\Requests\StoreSocioRequest;
use App\Http\Resources\SocioResource;
use App\Models\Socio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Socios y sanciones, para el personal (docs/api-contrato.md, sección 8).
 *
 * Valida con los mismos Form Requests que el mostrador y aplica las reglas del modelo
 * Socio: la baja lógica con auditoría y el levantamiento de la sanción.
 */
class SocioController extends Controller
{
    /**
     * GET /api/v1/socios?buscar=&sin_usuario=1
     */
    public function index(ListadoSociosRequest $request): AnonymousResourceCollection
    {
        $socios = Socio::activos()
            ->buscar(trim((string) $request->query('buscar')))
            ->when($request->soloSinUsuario(), fn ($q) => $q->whereDoesntHave('usuario'))
            ->withCount(['prestamos as prestamos_activos' => fn ($q) => $q->activos()])
            ->orderBy('apellido')
            ->orderBy('nombres')
            ->orderBy('id_socio')
            ->paginate($request->porPagina())
            ->withQueryString();

        return SocioResource::collection($socios);
    }

    /**
     * POST /api/v1/socios (multipart/form-data, con las dos imágenes del DNI)
     */
    public function store(StoreSocioRequest $request): JsonResponse
    {
        $socio = new Socio($request->safe()->except(['dni_frente', 'dni_dorso']));
        foreach (Socio::LADOS_DNI as $lado) {
            $socio->asignarImagenDni($lado, $request->file("dni_{$lado}"));
        }
        $socio->save();

        return (new SocioResource($socio->fresh()))
            ->response()
            ->setStatusCode(201)
            ->header('Location', route('api.socios.show', $socio));
    }

    /**
     * GET /api/v1/socios/{socio} — la ficha, con el historial de sanciones.
     */
    public function show(Socio $socio): SocioResource
    {
        return new SocioResource($this->conHistorial($socio));
    }

    /**
     * PATCH /api/v1/socios/{socio}
     */
    public function update(ActualizarSocioRequest $request, Socio $socio): SocioResource
    {
        $socio->update($request->validated());

        return new SocioResource($this->conHistorial($socio));
    }

    /**
     * DELETE /api/v1/socios/{socio} — baja lógica, con el motivo en el cuerpo. No se
     * puede dar de baja a un socio con préstamos activos (409).
     */
    public function destroy(DarDeBajaRequest $request, Socio $socio): Response
    {
        $socio->darDeBaja($request->user()->id_usuario, $request->validated('motivo'));

        return response()->noContent();
    }

    /**
     * POST /api/v1/socios/{socio}/dni — reemplaza las imágenes que llegan y borra las
     * anteriores.
     */
    public function imagenes(ImagenesDniRequest $request, Socio $socio): SocioResource
    {
        foreach (Socio::LADOS_DNI as $lado) {
            if ($request->hasFile("dni_{$lado}")) {
                $socio->asignarImagenDni($lado, $request->file("dni_{$lado}"));
            }
        }
        $socio->save();

        return new SocioResource($this->conHistorial($socio));
    }

    /**
     * GET /api/v1/socios/{socio}/dni/{lado}
     *
     * Desde el disco privado, sin caché: es el dato más sensible de la ficha.
     */
    public function imagen(Socio $socio, string $lado): StreamedResponse
    {
        return self::imagenDni($socio, $lado);
    }

    /**
     * DELETE /api/v1/socios/{socio}/sancion — levanta la sanción y lo registra en la
     * auditoría de sanciones con el usuario y el motivo. 409 si no está sancionado.
     */
    public function levantarSancion(LevantarSancionRequest $request, Socio $socio): SocioResource
    {
        $socio->quitarSancion($request->user()->id_usuario, $request->validated('motivo'));

        return new SocioResource($this->conHistorial($socio->fresh()));
    }

    /**
     * Imagen de un lado del DNI, o 404 si no está cargada. También la usa la cuenta del
     * socio para su propio DNI.
     */
    public static function imagenDni(Socio $socio, string $lado): StreamedResponse
    {
        $ruta = $socio->rutaImagenDni($lado);
        abort_unless($ruta !== null && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta, null, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function conHistorial(Socio $socio): Socio
    {
        return $socio->load(['auditoriaSanciones' => fn ($q) => $q->with('usuario')->latest('fecha_hora')]);
    }
}
