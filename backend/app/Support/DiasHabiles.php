<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Cálculo de fechas de préstamo. Migración de legacy/utils/fecha_helper.php.
 * Los días hábiles son de lunes a viernes (no se contemplan feriados, igual que el original).
 */
class DiasHabiles
{
    public const DIAS_PRESTAMO = 7;

    public const HORA_CIERRE = 18;

    /**
     * Suma 7 días hábiles a partir de la fecha de retiro; vence a las 18:00.
     * El día del retiro no se cuenta (se avanza día por día desde el siguiente).
     */
    public static function calcularFechaVencimiento(CarbonInterface $fechaRetiro): Carbon
    {
        $fecha = Carbon::instance($fechaRetiro)->copy();
        $diasHabiles = 0;

        while ($diasHabiles < self::DIAS_PRESTAMO) {
            $fecha->addDay();

            if (self::esDiaHabil($fecha)) {
                $diasHabiles++;
            }
        }

        return $fecha->setTime(self::HORA_CIERRE, 0, 0);
    }

    public static function esDiaHabil(CarbonInterface $fecha): bool
    {
        return $fecha->isWeekday();
    }

    /**
     * True si la fecha de comparación (por defecto, ahora) es posterior al vencimiento.
     */
    public static function estaVencido(CarbonInterface $fechaVencimiento, ?CarbonInterface $fechaComparar = null): bool
    {
        return ($fechaComparar ?? now())->greaterThan($fechaVencimiento);
    }

    /**
     * Días naturales de retraso (fechas normalizadas a medianoche). 0 si no hay retraso.
     */
    public static function diasRetraso(CarbonInterface $fechaVencimiento, ?CarbonInterface $fechaComparar = null): int
    {
        $fechaComparar ??= now();

        if (! self::estaVencido($fechaVencimiento, $fechaComparar)) {
            return 0;
        }

        return (int) $fechaVencimiento->copy()->startOfDay()->diffInDays($fechaComparar->copy()->startOfDay());
    }

    /**
     * Ej.: "Lunes 15/01/2026 18:00".
     */
    public static function formatear(CarbonInterface $fecha): string
    {
        $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

        return $dias[$fecha->dayOfWeek].' '.$fecha->format('d/m/Y H:i');
    }
}
