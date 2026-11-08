<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Reserva;
use App\Models\Socio;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de reserva (legacy: models/Reserva.php, reservas/procesar.php y socio/procesar_reserva.php).
 *
 * El legacy tenía dos validaciones distintas según quién reservaba (personal o socio).
 * Aquí se unifican en una sola, tomando la variante más estricta de cada regla
 * (ver docs/decisiones.md).
 */
class ReservaService
{
    public function crear(int $idSocio, int $idEjemplar, CarbonInterface $inicio, CarbonInterface $fin): Reserva
    {
        return DB::transaction(function () use ($idSocio, $idEjemplar, $inicio, $fin) {
            $socio = Socio::lockForUpdate()->findOrFail($idSocio);
            $ejemplar = Ejemplar::lockForUpdate()->findOrFail($idEjemplar);

            // Una suspensión ya cumplida no debe impedir la reserva: se salda acá,
            // con la fila bloqueada, antes de evaluar los impedimentos.
            $socio->regularizarSuspension();

            $errores = $this->motivosImpedimento($socio, $ejemplar, $inicio, $fin);
            if ($errores !== []) {
                throw new ReglaNegocioException($errores);
            }

            $reserva = Reserva::create([
                'id_socio' => $socio->id_socio,
                'id_ejemplar' => $ejemplar->id_ejemplar,
                'fecha_inicio' => $inicio->toDateString(),
                'fecha_fin' => $fin->toDateString(),
            ]);

            $ejemplar->forceFill(['estado' => Ejemplar::ESTADO_RESERVADO])->save();

            return $reserva;
        });
    }

    /**
     * @return array<int, string> Lista vacía si la reserva es posible.
     */
    public function motivosImpedimento(Socio $socio, Ejemplar $ejemplar, CarbonInterface $inicio, CarbonInterface $fin): array
    {
        $errores = [];

        if (! $socio->activo) {
            $errores[] = 'El socio está dado de baja.';
        }
        if ($socio->suspensionVigente()) {
            $errores[] = 'La cuenta del socio está suspendida hasta el '
                .$socio->suspendido_hasta->format('d/m/Y').'.';
        } elseif ($socio->sancionado) {
            $errores[] = 'El socio está sancionado y no puede realizar reservas.';
        }
        if ($socio->tienePrestamosVencidos()) {
            $errores[] = 'El socio tiene préstamos vencidos sin devolver.';
        }

        $ocupadoEnRango = $ejemplar->reservas()->solapadas($inicio, $fin)->exists()
            || $ejemplar->prestamos()->activos()->where('fecha_vencimiento', '>=', $inicio->copy()->startOfDay())->exists();

        if (! $ejemplar->activo || $ejemplar->estado !== Ejemplar::ESTADO_DISPONIBLE || $ocupadoEnRango) {
            $errores[] = 'El ejemplar no está disponible en el rango de fechas seleccionado.';
        }

        // Préstamos activos + reservas pendientes vigentes al momento del retiro + esta reserva.
        $librosAlRetirar = $socio->cantidadPrestamosActivos()
            + $socio->reservas()->pendientes()
                ->whereDate('fecha_inicio', '<=', $inicio)
                ->whereDate('fecha_fin', '>=', $inicio)
                ->count()
            + 1;

        if ($librosAlRetirar > PrestamoService::MAXIMO_PRESTAMOS_ACTIVOS) {
            $errores[] = 'Al momento de retirar la reserva, el socio superaría el límite de '
                .PrestamoService::MAXIMO_PRESTAMOS_ACTIVOS.' libros.';
        }

        // Solo se puede reservar un ejemplar por libro.
        $mismoLibro = $socio->reservas()->pendientes()
            ->whereHas('ejemplar', fn ($q) => $q->where('id_libro', $ejemplar->id_libro))
            ->exists();

        if ($mismoLibro) {
            $errores[] = 'El socio ya tiene una reserva pendiente de este libro.';
        }

        return $errores;
    }

    /**
     * Retiro de la reserva: se convierte automáticamente en préstamo que vence
     * el día de fin de la reserva a las 18:00. Si el socio tiene préstamos vencidos
     * la reserva se cancela automáticamente (igual que el legacy).
     */
    public function ejecutar(Reserva $reserva): Prestamo
    {
        if ($reserva->estaPendiente() && $reserva->socio->tienePrestamosVencidos()) {
            $this->cancelar($reserva, 'El socio tiene préstamos vencidos al momento de retirar los libros');

            throw ReglaNegocioException::con('El socio tiene préstamos vencidos. La reserva ha sido cancelada automáticamente.');
        }

        return DB::transaction(function () use ($reserva) {
            $reserva = Reserva::lockForUpdate()->findOrFail($reserva->id_reserva);

            if (! $reserva->estaPendiente()) {
                throw ReglaNegocioException::con('La reserva no está en estado pendiente.');
            }

            $fechaRetiro = now();

            $prestamo = Prestamo::create([
                'id_socio' => $reserva->id_socio,
                'id_ejemplar' => $reserva->id_ejemplar,
                'tipo' => Prestamo::TIPO_NORMAL,
                'fecha_retiro' => $fechaRetiro,
                'fecha_vencimiento' => $reserva->fecha_fin->copy()->setTime(18, 0),
                'id_reserva' => $reserva->id_reserva,
            ]);

            $reserva->forceFill([
                'estado' => Reserva::ESTADO_EJECUTADA,
                'fecha_retiro' => $fechaRetiro,
            ])->save();

            $reserva->ejemplar->forceFill(['estado' => Ejemplar::ESTADO_PRESTADO])->save();

            return $prestamo;
        });
    }

    public function cancelar(Reserva $reserva, string $motivo): void
    {
        DB::transaction(function () use ($reserva, $motivo) {
            $reserva = Reserva::lockForUpdate()->findOrFail($reserva->id_reserva);

            if (! $reserva->estaPendiente()) {
                throw ReglaNegocioException::con('Solo se pueden cancelar reservas pendientes.');
            }

            $reserva->forceFill([
                'estado' => Reserva::ESTADO_CANCELADA,
                'fecha_cancelacion' => now(),
                'motivo_cancelacion' => $motivo,
            ])->save();

            $reserva->ejemplar->forceFill(['estado' => Ejemplar::ESTADO_DISPONIBLE])->save();
        });
    }
}
