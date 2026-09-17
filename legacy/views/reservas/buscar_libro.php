<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Libro.php';

// buscar_libro.php en reserva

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
    $libro = new Libro($db);

    $termino = trim($_GET['q']);

    // Buscar libros activos con ejemplares disponibles
    $query = "SELECT l.id_libro, l.titulo, l.autor, l.isbn, l.editorial,
                     (SELECT COUNT(*) 
                      FROM ejemplares e 
                      WHERE e.id_libro = l.id_libro 
                      AND e.estado = 'disponible' 
                      AND e.activo = 1) as ejemplares_disponibles
              FROM libros l
              WHERE l.activo = 1 
              AND (l.titulo LIKE :termino 
                   OR l.autor LIKE :termino 
                   OR l.isbn LIKE :termino)
              HAVING ejemplares_disponibles > 0
              ORDER BY l.titulo
              LIMIT 10";

    $stmt = $db->prepare($query);
    $termino_param = "%{$termino}%";
    $stmt->bindParam(':termino', $termino_param);
    $stmt->execute();

    $resultados = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $resultados[] = [
            'id_libro' => $row['id_libro'],
            'titulo' => $row['titulo'],
            'autor' => $row['autor'],
            'isbn' => $row['isbn'],
            'editorial' => $row['editorial'],
            'ejemplares_disponibles' => (int)$row['ejemplares_disponibles']
        ];
    }

    echo json_encode($resultados);
} catch (Exception $e) {
    echo json_encode([]);
}
