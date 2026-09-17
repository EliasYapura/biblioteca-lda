<?php
// Este archivo es SOLO para generar hashes

$passwords = [
    'admin123',
    'operador123',
    'socio123'
];

echo "<h3>Hashes generados:</h3>";
echo "<pre>";

foreach ($passwords as $pass) {
    $hash = password_hash($pass, PASSWORD_DEFAULT);
    echo "Contraseña: $pass\n";
    echo "Hash: $hash\n";
    echo "SQL: UPDATE usuarios SET password_hash = '$hash' WHERE nombre_usuario = 'XXX';\n";
    echo str_repeat("-", 80) . "\n";
}

echo "</pre>";

// Verificación
echo "<h3>Verificación:</h3>";
$test_hash = password_hash('admin123', PASSWORD_DEFAULT);
echo "Hash generado: $test_hash<br>";
echo "¿Funciona password_verify? " . (password_verify('admin123', $test_hash) ? "SÍ ✓" : "NO ✗");
