<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Socio.php';
require_once '../../models/Prestamo.php';

// Verificar sesión
verificarSesion();
verificarRol(['administrador', 'operador']);

// Configurar respuesta JSON
header('Content-Type: application/json');

// Verificar que venga el parámetro de búsqueda
if (!isset($_GET['q']) || strlen(trim($_GET['q'])) < 3) {
    echo json_encode([]);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $socio = new Socio($db);
    $prestamo = new Prestamo($db);

    $termino = trim($_GET['q']);

    // Buscar socios activos
    $query = "SELECT id_socio, apellido, nombres, dni, sancionado 
              FROM socios 
              WHERE activo = 1 
              AND (dni LIKE :termino 
                   OR apellido LIKE :termino 
                   OR nombres LIKE :termino)
              ORDER BY apellido, nombres
              LIMIT 10";

    $stmt = $db->prepare($query);
    $termino_param = "%{$termino}%";
    $stmt->bindParam(':termino', $termino_param);
    $stmt->execute();

    $resultados = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Contar préstamos activos del socio
        $prestamos_activos = $prestamo->contarActivosPorSocio($row['id_socio']);

        $resultados[] = [
            'id_socio' => $row['id_socio'],
            'apellido' => $row['apellido'],
            'nombres' => $row['nombres'],
            'dni' => $row['dni'],
            'sancionado' => (bool)$row['sancionado'],
            'prestamos_activos' => $prestamos_activos
        ];
    }

    echo json_encode($resultados);
} catch (Exception $e) {
    echo json_encode([]);
}
