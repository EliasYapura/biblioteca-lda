<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';

// Verificar sesión y que sea socio
verificarSesion();
verificarRol(['socio']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();

// Obtener el id_socio del usuario logueado
$id_socio = $_SESSION['id_socio'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['accion'] === 'crear') {

    try {
        $db->beginTransaction();

        // Obtener datos del formulario
        $id_libro = intval($_POST['id_libro']);
        $id_ejemplar = intval($_POST['id_ejemplar']);
        $fecha_inicio = $_POST['fecha_inicio'];
        $fecha_fin = $_POST['fecha_fin'];

        // VALIDACIÓN 1: Verificar que el socio no esté sancionado
        $query_sancion = "SELECT sancionado FROM socios WHERE id_socio = :id_socio";
        $stmt = $db->prepare($query_sancion);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->execute();
        $socio = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($socio['sancionado'] == 1) {
            $db->rollBack();
            header("Location: nueva_reserva.php?error=sancionado");
            exit();
        }

        // VALIDACIÓN 2: Verificar que no tenga préstamos vencidos
        $query_vencidos = "SELECT COUNT(*) as total FROM prestamos 
                          WHERE id_socio = :id_socio 
                          AND estado = 'activo' 
                          AND fecha_vencimiento < NOW()";
        $stmt = $db->prepare($query_vencidos);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->execute();
        $vencidos = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($vencidos['total'] > 0) {
            $db->rollBack();
            header("Location: nueva_reserva.php?error=prestamos_vencidos");
            exit();
        }

        // VALIDACIÓN 3: Verificar límite de 3 libros (préstamos activos + reservas a retirar)
        // Contar préstamos activos
        $query_prestamos = "SELECT COUNT(*) as total FROM prestamos 
                           WHERE id_socio = :id_socio AND estado = 'activo'";
        $stmt = $db->prepare($query_prestamos);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->execute();
        $prestamos = $stmt->fetch(PDO::FETCH_ASSOC);
        $total_prestamos = $prestamos['total'];

        // Contar reservas que se convertirán en préstamo durante la fecha de inicio
        $query_reservas = "SELECT COUNT(*) as total FROM reservas 
                          WHERE id_socio = :id_socio 
                          AND estado = 'pendiente'
                          AND :fecha_inicio BETWEEN fecha_inicio AND fecha_fin";
        $stmt = $db->prepare($query_reservas);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->bindParam(':fecha_inicio', $fecha_inicio);
        $stmt->execute();
        $reservas = $stmt->fetch(PDO::FETCH_ASSOC);
        $total_reservas = $reservas['total'];

        // Si préstamos + reservas + 1 (esta nueva reserva) > 3, no permitir
        if (($total_prestamos + $total_reservas + 1) > 3) {
            $db->rollBack();
            header("Location: nueva_reserva.php?error=limite");
            exit();
        }

        // VALIDACIÓN 4: Verificar que el ejemplar esté disponible para esas fechas
        // Bloqueo pesimista para evitar condición de carrera
        $query_disponibilidad = "SELECT e.id_ejemplar, e.estado,
                                 (SELECT COUNT(*) FROM reservas r 
                                  WHERE r.id_ejemplar = :id_ejemplar 
                                  AND r.estado = 'pendiente'
                                  AND (
                                      (:fecha_inicio BETWEEN r.fecha_inicio AND r.fecha_fin)
                                      OR (:fecha_fin BETWEEN r.fecha_inicio AND r.fecha_fin)
                                      OR (r.fecha_inicio BETWEEN :fecha_inicio2 AND :fecha_fin2)
                                  )
                                 ) as reservas_conflicto,
                                 (SELECT COUNT(*) FROM prestamos p 
                                  WHERE p.id_ejemplar = :id_ejemplar2
                                  AND p.estado = 'activo'
                                  AND p.fecha_vencimiento >= :fecha_inicio3
                                 ) as prestamos_conflicto
                                FROM ejemplares e
                                WHERE e.id_ejemplar = :id_ejemplar3
                                FOR UPDATE";  // Bloqueo pesimista

        $stmt = $db->prepare($query_disponibilidad);
        $stmt->bindParam(':id_ejemplar', $id_ejemplar);
        $stmt->bindParam(':id_ejemplar2', $id_ejemplar);
        $stmt->bindParam(':id_ejemplar3', $id_ejemplar);
        $stmt->bindParam(':fecha_inicio', $fecha_inicio);
        $stmt->bindParam(':fecha_inicio2', $fecha_inicio);
        $stmt->bindParam(':fecha_inicio3', $fecha_inicio);
        $stmt->bindParam(':fecha_fin', $fecha_fin);
        $stmt->bindParam(':fecha_fin2', $fecha_fin);
        $stmt->execute();

        $disponibilidad = $stmt->fetch(PDO::FETCH_ASSOC);

        // Si el ejemplar no está disponible o hay conflictos
        if (
            !$disponibilidad
            || $disponibilidad['estado'] != 'disponible'
            || $disponibilidad['reservas_conflicto'] > 0
            || $disponibilidad['prestamos_conflicto'] > 0
        ) {
            $db->rollBack();
            header("Location: nueva_reserva.php?error=no_disponible");
            exit();
        }

        // VALIDACIÓN 5: Verificar que el socio no tenga ya una reserva del mismo libro
        $query_mismo_libro = "SELECT COUNT(*) as total FROM reservas r
                             INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                             WHERE r.id_socio = :id_socio
                             AND e.id_libro = :id_libro
                             AND r.estado = 'pendiente'";
        $stmt = $db->prepare($query_mismo_libro);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->bindParam(':id_libro', $id_libro);
        $stmt->execute();
        $mismo_libro = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($mismo_libro['total'] > 0) {
            $db->rollBack();
            header("Location: nueva_reserva.php?error=ya_reservado");
            exit();
        }

        // TODO VALIDADO - Crear la reserva
        $query_insertar = "INSERT INTO reservas 
                          (id_socio, id_ejemplar, fecha_inicio, fecha_fin, estado, fecha_creacion)
                          VALUES 
                          (:id_socio, :id_ejemplar, :fecha_inicio, :fecha_fin, 'pendiente', NOW())";

        $stmt = $db->prepare($query_insertar);
        $stmt->bindParam(':id_socio', $id_socio);
        $stmt->bindParam(':id_ejemplar', $id_ejemplar);
        $stmt->bindParam(':fecha_inicio', $fecha_inicio);
        $stmt->bindParam(':fecha_fin', $fecha_fin);

        if ($stmt->execute()) {
            // Actualizar estado del ejemplar a 'reservado'
            $query_update = "UPDATE ejemplares SET estado = 'reservado' WHERE id_ejemplar = :id_ejemplar";
            $stmt = $db->prepare($query_update);
            $stmt->bindParam(':id_ejemplar', $id_ejemplar);
            $stmt->execute();

            $db->commit();
            header("Location: mis_reservas.php?success=reserva");
            exit();
        } else {
            $db->rollBack();
            header("Location: nueva_reserva.php?error=sistema");
            exit();
        }
    } catch (Exception $e) {
        $db->rollBack();
        error_log("Error al crear reserva: " . $e->getMessage());
        header("Location: nueva_reserva.php?error=sistema");
        exit();
    }
} else {
    header("Location: mis_reservas.php");
    exit();
}
