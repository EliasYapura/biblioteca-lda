<?php
// 1. Incluimos el archivo que acabas de crear
require_once 'config/database.php';

echo "<h2>Diagnóstico de Conexión</h2>";

try {
    // 2. Instanciamos la clase
    $database = new Database();
    
    // 3. Intentamos obtener la conexión
    $db = $database->getConnection();

    if($db) {
        echo "<p style='color: green;'>✅ ¡ÉXITO! PHP logró conectarse a MySQL.</p>";
        
        // 4. Prueba de fuego: Intentar leer al usuario 'admin' que insertamos
        $query = "SELECT nombre_usuario, rol FROM usuarios WHERE nombre_usuario = 'admin'";
        $stmt = $db->prepare($query);
        $stmt->execute();
        
        if($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo "<p>✅ Datos recuperados correctamente:</p>";
            echo "<ul>
                    <li>Usuario encontrado: <b>" . $row['nombre_usuario'] . "</b></li>
                    <li>Rol: <b>" . $row['rol'] . "</b></li>
                  </ul>";
        } else {
            echo "<p style='color: orange;'>⚠️ Conexión establecida, pero no se encontró el usuario 'admin' en la tabla. ¿Ejecutaste el INSERT en phpMyAdmin?</p>";
        }
        
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERROR CRÍTICO: " . $e->getMessage() . "</p>";
}
?>