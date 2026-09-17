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

// Obtener id_libro del GET
$id_libro = isset($_GET['id_libro']) ? intval($_GET['id_libro']) : 0;

if ($id_libro <= 0) {
    echo json_encode([]);
    exit;
}

// Obtener ejemplares disponibles del libro
$query = "SELECT id_ejemplar, codigo_ejemplar, estado
          FROM ejemplares
          WHERE id_libro = :id_libro
          AND activo = 1
          AND estado = 'disponible'
          ORDER BY codigo_ejemplar ASC";

$stmt = $db->prepare($query);
$stmt->bindParam(':id_libro', $id_libro);
$stmt->execute();

$ejemplares = $stmt->fetchAll(PDO::FETCH_ASSOC);

header('Content-Type: application/json');
echo json_encode($ejemplares);
