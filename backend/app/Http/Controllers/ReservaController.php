<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancelarReservaRequest;
use App\Http\Requests\StoreReservaRequest;
use App\Models\Reserva;
use App\Services\ReservaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReservaController extends Controller
{
    public const FILTROS = [
        'pendientes' => 'Pendientes', 'vencidas' => 'Vencidas', 'ejecutadas' => 'Ejecutadas',
        'canceladas' => 'Canceladas', 'todos' => 'Todas',
    ];

    public function __construct(private ReservaService $reservas) {}

    public function index(Request $request): View
    {
        $filtro = array_key_exists((string) $request->query('filtro'), self::FILTROS) ? (string) $request->query('filtro') : 'pendientes';

        $reservas = Reserva::with(['socio', 'ejemplar.libro'])
            ->filtro($filtro)
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('fecha_creacion')
            ->paginate(20)
            ->withQueryString();

        return view('reservas.index', ['reservas' => $reservas, 'filtro' => $filtro, 'filtros' => self::FILTROS]);
    }

    public function create(): View
    {
        return view('reservas.create');
    }

    public function store(StoreReservaRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $this->reservas->crear(
            $datos['id_socio'],
            $datos['id_ejemplar'],
            Carbon::parse($datos['fecha_inicio']),
            Carbon::parse($datos['fecha_fin']),
        );

        return redirect()->route('reservas.index')->with('success', 'Reserva registrada correctamente.');
    }

    public function show(Reserva $reserva): View
    {
        $reserva->load(['socio', 'ejemplar.libro', 'prestamo']);

        return view('reservas.show', compact('reserva'));
    }

    /**
     * El socio retira el libro: la reserva se convierte en préstamo.
     */
    public function ejecutar(Reserva $reserva): RedirectResponse
    {
        $prestamo = $this->reservas->ejecutar($reserva);

        return redirect()->route('prestamos.show', $prestamo)
            ->with('success', 'Reserva ejecutada: se registró el préstamo correspondiente.');
    }

    public function cancelar(CancelarReservaRequest $request, Reserva $reserva): RedirectResponse
    {
        $this->reservas->cancelar($reserva, $request->validated('motivo'));

        return redirect()->route('reservas.index')->with('success', 'Reserva cancelada correctamente.');
    }
}
