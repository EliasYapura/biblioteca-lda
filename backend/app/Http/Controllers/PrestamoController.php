<?php

namespace App\Http\Controllers;

use App\Http\Requests\DevolverPrestamoRequest;
use App\Http\Requests\StorePrestamoRequest;
use App\Models\Prestamo;
use App\Services\PrestamoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PrestamoController extends Controller
{
    public const FILTROS = ['activos' => 'Activos', 'vencidos' => 'Vencidos', 'devueltos' => 'Devueltos', 'todos' => 'Todos'];

    public function __construct(private PrestamoService $prestamos) {}

    public function index(Request $request): View
    {
        $filtro = array_key_exists((string) $request->query('filtro'), self::FILTROS) ? (string) $request->query('filtro') : 'activos';

        $prestamos = Prestamo::with(['socio', 'ejemplar.libro'])
            ->filtro($filtro)
            ->orderByDesc('fecha_retiro')
            ->paginate(20)
            ->withQueryString();

        return view('prestamos.index', ['prestamos' => $prestamos, 'filtro' => $filtro, 'filtros' => self::FILTROS]);
    }

    public function create(): View
    {
        return view('prestamos.create');
    }

    public function store(StorePrestamoRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        $prestamo = $this->prestamos->registrar($datos['id_socio'], $datos['id_ejemplar'], $datos['tipo']);

        return redirect()->route('prestamos.show', $prestamo)->with(
            'success',
            'Préstamo registrado correctamente. Vence el '.$prestamo->fecha_vencimiento->format('d/m/Y H:i').'.'
        );
    }

    public function show(Prestamo $prestamo): View
    {
        $prestamo->load(['socio', 'ejemplar.libro', 'reserva']);

        return view('prestamos.show', compact('prestamo'));
    }

    /**
     * Pantalla de confirmación de devolución (legacy: prestamos/devolver.php).
     */
    public function devolucion(Prestamo $prestamo): View|RedirectResponse
    {
        if (! $prestamo->estaActivo()) {
            return redirect()->route('prestamos.show', $prestamo)->with('error', 'El préstamo no está activo.');
        }

        $prestamo->load(['socio', 'ejemplar.libro']);

        return view('prestamos.devolucion', compact('prestamo'));
    }

    public function devolver(DevolverPrestamoRequest $request, Prestamo $prestamo): RedirectResponse
    {
        $sancionado = $this->prestamos->devolver($prestamo, $request->validated('observacion'), $request->user()->id_usuario);

        if ($sancionado) {
            return redirect()->route('prestamos.index')->with(
                'warning',
                'Préstamo devuelto correctamente. ATENCIÓN: el socio fue sancionado por devolución fuera de término '
                .'y no podrá realizar nuevos préstamos ni reservas.'
            );
        }

        return redirect()->route('prestamos.index')->with('success', 'Préstamo devuelto correctamente.');
    }

    public function renovar(Prestamo $prestamo): RedirectResponse
    {
        $prestamo = $this->prestamos->renovar($prestamo);

        return redirect()->route('prestamos.show', $prestamo)->with(
            'success',
            'Préstamo renovado correctamente. Nuevo vencimiento: '.$prestamo->fecha_vencimiento->format('d/m/Y H:i').'.'
        );
    }
}
