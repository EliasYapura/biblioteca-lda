<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarMiPasswordRequest;
use App\Http\Requests\CancelarReservaSocioRequest;
use App\Http\Requests\StoreReservaSocioRequest;
use App\Models\Libro;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use App\Services\ReservaService;
use App\Services\SolicitudRenovacionService;
use App\Support\DiasHabiles;
use App\Support\EstadoCuentaSocio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Portal del socio (legacy: views/socio/*). Todas las consultas se limitan a la
 * ficha vinculada al usuario autenticado: un socio nunca accede a datos de otro.
 */
class PortalSocioController extends Controller
{
    public function __construct(private ReservaService $reservas) {}

    public function perfil(Request $request): View
    {
        $socio = $this->socio($request);

        return view('portal.perfil', ['socio' => $socio, 'estado' => EstadoCuentaSocio::de($socio)]);
    }

    public function imagenDni(Request $request, string $lado): StreamedResponse
    {
        $ruta = $this->socio($request)->rutaImagenDni($lado);

        abort_unless($ruta && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta);
    }

    public function editPassword(): View
    {
        return view('portal.password');
    }

    public function updatePassword(CambiarMiPasswordRequest $request): RedirectResponse
    {
        $request->user()->forceFill(['password_hash' => Hash::make($request->validated('password'))])->save();

        // Una contraseña nueva cierra las sesiones de la aplicación abiertas con la anterior.
        $request->user()->cerrarSesionesDeLaApp();

        return redirect()->route('portal.perfil')->with('success', 'Su contraseña fue actualizada correctamente.');
    }

    public function prestamos(Request $request, SolicitudRenovacionService $solicitudes): View
    {
        $socio = $this->socio($request);
        $activos = $socio->prestamos()->activos()
            ->with(['ejemplar.libro', 'solicitudesRenovacion', 'socio'])
            ->orderBy('fecha_vencimiento')->get();

        return view('portal.prestamos', [
            'socio' => $socio,
            'estado' => EstadoCuentaSocio::de($socio),
            'activos' => $activos,
            // La misma regla que aplica el servidor al pedir: la del préstamo y la del
            // socio. Así no se ofrece un botón que termina en error.
            'motivosNoRenovable' => $activos->mapWithKeys(
                fn (Prestamo $prestamo) => [$prestamo->id_prestamo => $solicitudes->motivoNoRenovable($prestamo)]
            ),
            'historial' => $socio->prestamos()->where('estado', Prestamo::ESTADO_DEVUELTO)
                ->with('ejemplar.libro')->orderByDesc('fecha_devolucion')->limit(50)->get(),
            'solicitudes' => $socio->solicitudesRenovacion()
                ->with('prestamo.ejemplar.libro')
                ->latest('fecha_solicitud')->limit(20)->get(),
        ]);
    }

    /**
     * El socio pide la renovación de un préstamo propio.
     *
     * No renueva: dentro de la aplicación del socio la renovación dejó de ser
     * automática. La solicitud queda pendiente hasta que la resuelve el personal.
     */
    public function solicitarRenovacion(
        Request $request,
        Prestamo $prestamo,
        SolicitudRenovacionService $solicitudes,
    ): RedirectResponse {
        $socio = $this->socio($request);

        // Un socio sólo puede pedir la renovación de sus propios préstamos. Se
        // verifica en el servidor, no alcanza con no mostrar el botón.
        abort_unless($prestamo->id_socio === $socio->id_socio, 404);

        $solicitudes->solicitar($prestamo);

        return redirect()
            ->route('portal.prestamos')
            ->with('success', 'Solicitud enviada. La biblioteca va a revisarla y el resultado aparecerá en esta pantalla.');
    }

    public function reservas(Request $request): View
    {
        $socio = $this->socio($request);
        $base = fn (string $estado) => $socio->reservas()->where('estado', $estado)->with('ejemplar.libro');

        return view('portal.reservas', [
            'socio' => $socio,
            'estado' => EstadoCuentaSocio::de($socio),
            'pendientes' => $base(Reserva::ESTADO_PENDIENTE)->orderBy('fecha_inicio')->get(),
            'ejecutadas' => $base(Reserva::ESTADO_EJECUTADA)->orderByDesc('fecha_retiro')->limit(30)->get(),
            'canceladas' => $base(Reserva::ESTADO_CANCELADA)->orderByDesc('fecha_cancelacion')->limit(30)->get(),
        ]);
    }

    /**
     * El socio cancela su propia reserva pendiente (RF-09), igual que desde la aplicación.
     *
     * La reserva se busca entre las del socio autenticado: la de otro responde como
     * inexistente. La cancelación la hace el mismo servicio que usan el personal y la
     * API, que libera el ejemplar y rechaza una reserva que ya no está pendiente.
     */
    public function cancelarReserva(CancelarReservaSocioRequest $request, int $reserva): RedirectResponse
    {
        $propia = $this->socio($request)->reservas()->findOrFail($reserva);

        $this->reservas->cancelar($propia, $request->motivo());

        return redirect()->route('portal.reservas.index')
            ->with('success', 'Reserva cancelada. El ejemplar quedó disponible nuevamente.');
    }

    public function createReserva(Request $request): View
    {
        $socio = $this->socio($request);

        return view('portal.nueva-reserva', [
            'socio' => $socio,
            'estado' => EstadoCuentaSocio::de($socio),
            'libros' => Libro::activos()
                ->whereHas('ejemplares', fn ($q) => $q->disponibles())
                ->orderBy('titulo')
                ->get(['id_libro', 'titulo', 'autor', 'isbn']),
        ]);
    }

    public function storeReserva(StoreReservaSocioRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $inicio = Carbon::parse($datos['fecha_inicio']);

        // Igual que el legacy: la reserva dura 7 días hábiles desde la fecha de retiro.
        $this->reservas->crear(
            $this->socio($request)->id_socio,
            $datos['id_ejemplar'],
            $inicio,
            DiasHabiles::calcularFechaVencimiento($inicio)->startOfDay(),
        );

        return redirect()->route('portal.reservas.index')
            ->with('success', 'Reserva registrada. Recuerde retirar el libro en la fecha de inicio seleccionada.');
    }

    public function ejemplaresDisponibles(Libro $libro): JsonResponse
    {
        return response()->json(
            $libro->ejemplares()->disponibles()
                ->orderBy('codigo_ejemplar')
                ->get(['id_ejemplar', 'codigo_ejemplar', 'estado'])
        );
    }

    private function socio(Request $request): Socio
    {
        return $request->user()->socio()->firstOrFail();
    }
}
