<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Ejemplar.php';

// Verificar sesión
verificarSesion();
verificarRol(['administrador', 'operador']);

// Configurar respuesta JSON
header('Content-Type: application/json');

// Verificar que venga el ID del libro
if (!isset($_GET['id_libro'])) {
    echo json_encode(null);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    $ejemplar = new Ejemplar($db);

    $id_libro = filter_var($_GET['id_libro'], FILTER_VALIDATE_INT);

    if (!$id_libro) {
        echo json_encode(null);
        exit();
    }

    // Obtener el primer ejemplar disponible del libro
    $query = "SELECT id_ejemplar, codigo_ejemplar, observacion 
              FROM ejemplares 
              WHERE id_libro = :id_libro 
              AND estado = 'disponible' 
              AND activo = 1
              ORDER BY codigo_ejemplar
              LIMIT 1";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':id_libro', $id_libro);
    $stmt->execute();

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        echo json_encode([
            'id_ejemplar' => $row['id_ejemplar'],
            'codigo_ejemplar' => $row['codigo_ejemplar'],
            'observacion' => $row['observacion']
        ]);
    } else {
        echo json_encode(null);
    }
} catch (Exception $e) {
    echo json_encode(null);
}
