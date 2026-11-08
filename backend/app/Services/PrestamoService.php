<?php

namespace App\Services;

use App\Exceptions\ReglaNegocioException;
use App\Models\Ejemplar;
use App\Models\Prestamo;
use App\Models\Socio;
use App\Support\DiasHabiles;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de préstamo (legacy: models/Prestamo.php + prestamos/procesar.php).
 *
 * Cada operación corre dentro de DB::transaction() y bloquea con lockForUpdate()
 * las filas que verifica antes de modificarlas. El legacy usaba transacciones pero
 * sin bloqueo de fila: dos préstamos simultáneos del mismo ejemplar (o un 4.º
 * préstamo del mismo socio) podían pasar las validaciones a la vez.
 */
class PrestamoService
{
    public const MAXIMO_PRESTAMOS_ACTIVOS = 3;

    public function registrar(int $idSocio, int $idEjemplar, string $tipo = Prestamo::TIPO_NORMAL): Prestamo
    {
        return DB::transaction(function () use ($idSocio, $idEjemplar, $tipo) {
            $socio = Socio::lockForUpdate()->findOrFail($idSocio);
            $ejemplar = Ejemplar::lockForUpdate()->findOrFail($idEjemplar);

            // Una suspensión ya cumplida no debe impedir el préstamo: se salda acá,
            // con la fila bloqueada, antes de evaluar los impedimentos.
            $socio->regularizarSuspension();

            $errores = $this->motivosImpedimento($socio, $ejemplar);
            if ($errores !== []) {
                throw new ReglaNegocioException($errores);
            }

            $fechaRetiro = now();

            $prestamo = Prestamo::create([
                'id_socio' => $socio->id_socio,
                'id_ejemplar' => $ejemplar->id_ejemplar,
                'tipo' => $tipo,
                'fecha_retiro' => $fechaRetiro,
                'fecha_vencimiento' => DiasHabiles::calcularFechaVencimiento($fechaRetiro),
            ]);

            $ejemplar->forceFill([
                'estado' => $tipo === Prestamo::TIPO_SALA ? Ejemplar::ESTADO_EN_SALA : Ejemplar::ESTADO_PRESTADO,
            ])->save();

            return $prestamo;
        });
    }

    /**
     * Validaciones previas al préstamo (legacy: Prestamo::puedeRealizarPrestamo).
     *
     * @return array<int, string> Lista vacía si el préstamo es posible.
     */
    public function motivosImpedimento(Socio $socio, Ejemplar $ejemplar): array
    {
        $errores = [];

        if (! $socio->activo) {
            $errores[] = 'El socio está dado de baja.';
        }
        if ($socio->suspensionVigente()) {
            $errores[] = 'La cuenta del socio está suspendida hasta el '
                .$socio->suspendido_hasta->format('d/m/Y').'.';
        } elseif ($socio->sancionado) {
            $errores[] = 'El socio está sancionado y no puede realizar préstamos.';
        }
        if ($socio->cantidadPrestamosActivos() >= self::MAXIMO_PRESTAMOS_ACTIVOS) {
            $errores[] = 'El socio ya tiene '.self::MAXIMO_PRESTAMOS_ACTIVOS.' libros prestados (límite máximo).';
        }
        if ($socio->tienePrestamosVencidos()) {
            $errores[] = 'El socio tiene préstamos vencidos sin devolver.';
        }
        if (! $ejemplar->activo || $ejemplar->estado !== Ejemplar::ESTADO_DISPONIBLE) {
            $errores[] = 'El ejemplar no está disponible (prestado o reservado).';
        }
        if ($socio->prestamos()->activos()->where('id_ejemplar', $ejemplar->id_ejemplar)->exists()) {
            $errores[] = 'El socio ya tiene este ejemplar prestado.';
        }

        return $errores;
    }

    /**
     * Registra la devolución. Si es fuera de término, sanciona al socio (sanción indefinida).
     *
     * @return bool true si el socio fue sancionado.
     */
    public function devolver(Prestamo $prestamo, ?string $observacion, int $idUsuario): bool
    {
        return DB::transaction(function () use ($prestamo, $observacion, $idUsuario) {
            $prestamo = Prestamo::lockForUpdate()->findOrFail($prestamo->id_prestamo);

            if (! $prestamo->estaActivo()) {
                throw ReglaNegocioException::con('El préstamo ya fue devuelto.');
            }

            $fechaDevolucion = now();
            $fueraDeTermino = DiasHabiles::estaVencido($prestamo->fecha_vencimiento, $fechaDevolucion);

            if ($fueraDeTermino) {
                $dias = DiasHabiles::diasRetraso($prestamo->fecha_vencimiento, $fechaDevolucion);
                $prestamo->socio->sancionar(
                    $idUsuario,
                    "Devolución fuera de término del préstamo #{$prestamo->id_prestamo} ({$dias} día(s) de retraso)."
                );
            }

            $prestamo->forceFill([
                'fecha_devolucion' => $fechaDevolucion,
                'observacion_devolucion' => $observacion,
                'estado' => Prestamo::ESTADO_DEVUELTO,
            ])->save();

            $prestamo->ejemplar->forceFill(['estado' => Ejemplar::ESTADO_DISPONIBLE])->save();

            return $fueraDeTermino;
        });
    }

    /**
     * Renovación única: nuevo vencimiento a 7 días hábiles desde hoy (igual que el legacy).
     */
    public function renovar(Prestamo $prestamo): Prestamo
    {
        return DB::transaction(function () use ($prestamo) {
            $prestamo = Prestamo::lockForUpdate()->findOrFail($prestamo->id_prestamo);

            if ($motivo = $prestamo->motivoNoRenovable()) {
                throw ReglaNegocioException::con($motivo);
            }

            $prestamo->forceFill([
                'fecha_vencimiento' => DiasHabiles::calcularFechaVencimiento(now()),
                'renovado' => true,
            ])->save();

            return $prestamo;
        });
    }
}
