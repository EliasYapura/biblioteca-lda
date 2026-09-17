<?php
error_log("=== INICIO buscar_ejemplares_disponibles.php ===");

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';

// Verificar sesión
verificarSesion();
verificarRol(['administrador', 'operador']);

// Configurar respuesta JSON
header('Content-Type: application/json');

error_log("Parámetros recibidos: " . print_r($_GET, true));

// Verificar que vengan todos los parámetros necesarios
if (!isset($_GET['id_libro']) || !isset($_GET['fecha_inicio']) || !isset($_GET['fecha_fin'])) {
    error_log("Faltan parámetros");
    echo json_encode([]);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();

    if (!$db) {
        error_log("Error: conexión a BD es null");
        echo json_encode(['error' => 'No se pudo conectar a la base de datos']);
        exit();
    }

    $id_libro = filter_var($_GET['id_libro'], FILTER_VALIDATE_INT);
    $fecha_inicio = $_GET['fecha_inicio'];
    $fecha_fin = $_GET['fecha_fin'];

    error_log("id_libro: $id_libro, fecha_inicio: $fecha_inicio, fecha_fin: $fecha_fin");

    if (!$id_libro) {
        error_log("id_libro inválido");
        echo json_encode([]);
        exit();
    }

    // Validar formato de fechas
    $fecha_inicio_dt = DateTime::createFromFormat('Y-m-d', $fecha_inicio);
    $fecha_fin_dt = DateTime::createFromFormat('Y-m-d', $fecha_fin);

    if (!$fecha_inicio_dt || !$fecha_fin_dt) {
        error_log("Fechas inválidas");
        echo json_encode([]);
        exit();
    }

    error_log("Buscando ejemplares del libro $id_libro");

    // Obtener todos los ejemplares activos del libro
    $query = "SELECT id_ejemplar, codigo_ejemplar, observacion 
              FROM ejemplares 
              WHERE id_libro = :id_libro 
              AND activo = 1
              ORDER BY codigo_ejemplar";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':id_libro', $id_libro);
    $stmt->execute();

    $ejemplares = [];
    $total_ejemplares = 0;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $total_ejemplares++;
        error_log("Verificando ejemplar: " . $row['id_ejemplar']);

        // Verificar disponibilidad DIRECTAMENTE (sin función externa)
        $disponible = true;

        // 1. Verificar préstamos activos en ese rango
        $query_prestamos = "SELECT COUNT(*) as total FROM prestamos 
                           WHERE id_ejemplar = :id 
                           AND estado = 'activo'
                           AND (
                               (fecha_retiro <= :fin AND fecha_vencimiento >= :inicio)
                           )";

        $stmt_p = $db->prepare($query_prestamos);
        $stmt_p->bindParam(':id', $row['id_ejemplar']);
        $stmt_p->bindValue(':inicio', $fecha_inicio . ' 00:00:00');
        $stmt_p->bindValue(':fin', $fecha_fin . ' 23:59:59');
        $stmt_p->execute();
        $result_p = $stmt_p->fetch(PDO::FETCH_ASSOC);

        if ($result_p['total'] > 0) {
            $disponible = false;
            error_log("  - NO disponible (tiene préstamos)");
        }

        // 2. Verificar reservas pendientes en ese rango
        if ($disponible) {
            $query_reservas = "SELECT COUNT(*) as total FROM reservas 
                              WHERE id_ejemplar = :id 
                              AND estado = 'pendiente'
                              AND (
                                  (fecha_inicio <= :fin AND fecha_fin >= :inicio)
                              )";

            $stmt_r = $db->prepare($query_reservas);
            $stmt_r->bindParam(':id', $row['id_ejemplar']);
            $stmt_r->bindValue(':inicio', $fecha_inicio . ' 00:00:00');
            $stmt_r->bindValue(':fin', $fecha_fin . ' 23:59:59');
            $stmt_r->execute();
            $result_r = $stmt_r->fetch(PDO::FETCH_ASSOC);

            if ($result_r['total'] > 0) {
                $disponible = false;
                error_log("  - NO disponible (tiene reservas)");
            }
        }

        if ($disponible) {
            error_log("  - SÍ disponible");
            $ejemplares[] = [
                'id_ejemplar' => $row['id_ejemplar'],
                'codigo_ejemplar' => $row['codigo_ejemplar'],
                'observacion' => $row['observacion']
            ];
        }
    }

    error_log("Total ejemplares encontrados: $total_ejemplares");
    error_log("Ejemplares disponibles: " . count($ejemplares));
    error_log("Respuesta JSON: " . json_encode($ejemplares));
    error_log("=== FIN buscar_ejemplares_disponibles.php ===");

    echo json_encode($ejemplares);
} catch (Exception $e) {
    error_log("EXCEPCIÓN en buscar_ejemplares_disponibles.php: " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode(['error' => $e->getMessage()]);
}
