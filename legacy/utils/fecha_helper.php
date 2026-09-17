<?php

/**
 * Funciones auxiliares para cálculo de fechas de préstamos
 * Los días hábiles son de Lunes (1) a Viernes (5)
 */

/**
 * Calcula la fecha de vencimiento del préstamo
 * Suma 7 días hábiles a partir de la fecha de retiro
 * Hora de vencimiento: 18:00
 * 
 * @param DateTime $fecha_retiro Fecha de retiro del libro
 * @return DateTime Fecha de vencimiento
 */
function calcularFechaVencimiento($fecha_retiro)
{
    $fecha = clone $fecha_retiro;
    $dias_habiles = 0;

    while ($dias_habiles < 7) {
        $fecha->modify('+1 day');
        $dia_semana = (int)$fecha->format('N'); // 1=Lunes, 7=Domingo

        // Solo contar si es día hábil (Lunes a Viernes)
        if ($dia_semana >= 1 && $dia_semana <= 5) {
            $dias_habiles++;
        }
    }

    // Establecer hora de cierre de biblioteca
    $fecha->setTime(18, 0, 0);

    return $fecha;
}

/**
 * Verifica si una fecha de devolución está fuera de término
 * 
 * @param DateTime $fecha_vencimiento Fecha límite del préstamo
 * @param DateTime $fecha_devolucion Fecha real de devolución
 * @return bool True si está vencido
 */
function estaVencido($fecha_vencimiento, $fecha_devolucion = null)
{
    $fecha_comparar = $fecha_devolucion ? $fecha_devolucion : new DateTime();
    return $fecha_comparar > $fecha_vencimiento;
}

/**
 * Calcula los días de retraso
 * CORREGIDO: Normaliza fechas a medianoche para contar días naturales
 * 
 * @param DateTime $fecha_vencimiento Fecha límite del préstamo
 * @param DateTime $fecha_devolucion Fecha real de devolución
 * @return int Días de retraso (0 si no hay retraso)
 */
function calcularDiasRetraso($fecha_vencimiento, $fecha_devolucion = null)
{
    $fecha_comparar = $fecha_devolucion ? clone $fecha_devolucion : new DateTime();

    if ($fecha_comparar <= $fecha_vencimiento) {
        return 0;
    }

    // Normalizamos ambas fechas a medianoche para contar días naturales
    $inicio = (clone $fecha_vencimiento)->setTime(0, 0, 0);
    $fin = (clone $fecha_comparar)->setTime(0, 0, 0);

    $diferencia = $inicio->diff($fin);
    return (int)$diferencia->days;
}

/**
 * Verifica si una fecha es día hábil (Lunes a Viernes)
 * 
 * @param DateTime $fecha Fecha a verificar
 * @return bool True si es día hábil
 */
function esDiaHabil($fecha)
{
    $dia_semana = (int)$fecha->format('N');
    return ($dia_semana >= 1 && $dia_semana <= 5);
}

/**
 * Formatea una fecha para mostrar en español
 * 
 * @param DateTime $fecha Fecha a formatear
 * @return string Fecha formateada (Ej: "Lunes 15/01/2026 18:00")
 */
function formatearFechaEspanol($fecha)
{
    $dias = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
    $dia_semana = $dias[(int)$fecha->format('w')];

    return $dia_semana . ' ' . $fecha->format('d/m/Y H:i');
}

/**
 * Verifica disponibilidad de un ejemplar en un rango de fechas
 * Útil para reservas
 * 
 * @param PDO $db Conexión a base de datos
 * @param int $id_ejemplar ID del ejemplar
 * @param DateTime $fecha_inicio Fecha inicio de reserva
 * @param DateTime $fecha_fin Fecha fin de reserva
 * @return bool True si está disponible
 */
function ejemplarDisponibleEnRango($db, $id_ejemplar, $fecha_inicio, $fecha_fin)
{
    // Verificar préstamos activos en ese rango
    $query = "SELECT COUNT(*) as total FROM prestamos 
              WHERE id_ejemplar = :id 
              AND estado = 'activo'
              AND (
                  (fecha_retiro <= :fin AND fecha_vencimiento >= :inicio)
              )";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id_ejemplar);
    $stmt->bindValue(':inicio', $fecha_inicio->format('Y-m-d H:i:s'));
    $stmt->bindValue(':fin', $fecha_fin->format('Y-m-d H:i:s'));
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($result['total'] > 0) {
        return false;
    }

    // Verificar reservas pendientes en ese rango
    $query = "SELECT COUNT(*) as total FROM reservas 
              WHERE id_ejemplar = :id 
              AND estado = 'pendiente'
              AND (
                  (fecha_inicio <= :fin AND fecha_fin >= :inicio)
              )";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $id_ejemplar);
    $stmt->bindValue(':inicio', $fecha_inicio->format('Y-m-d H:i:s'));
    $stmt->bindValue(':fin', $fecha_fin->format('Y-m-d H:i:s'));
    $stmt->execute();

    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'] == 0;
}
