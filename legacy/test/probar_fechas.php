<?php
require_once '../utils/fecha_helper.php';

echo "<h2>Prueba de Cálculo de Días Hábiles</h2>";

// Caso 1: Retiro Lunes
$fecha = new DateTime('2026-01-12 10:00:00'); // Lunes
echo "<h3>Retiro: " . formatearFechaEspanol($fecha) . "</h3>";
$vencimiento = calcularFechaVencimiento($fecha);
echo "<strong>Vencimiento: " . formatearFechaEspanol($vencimiento) . "</strong><br><br>";

// Caso 2: Retiro Viernes
$fecha = new DateTime('2026-01-16 10:00:00'); // Viernes
echo "<h3>Retiro: " . formatearFechaEspanol($fecha) . "</h3>";
$vencimiento = calcularFechaVencimiento($fecha);
echo "<strong>Vencimiento: " . formatearFechaEspanol($vencimiento) . "</strong><br><br>";

// Caso 3: Verificar si está vencido
$vencimiento = new DateTime('2026-01-15 18:00:00');
$devolucion = new DateTime('2026-01-16 10:00:00');
echo "<h3>Préstamo vencido el: " . $vencimiento->format('d/m/Y H:i') . "</h3>";
echo "Devuelto el: " . $devolucion->format('d/m/Y H:i') . "<br>";
echo "<strong>¿Está vencido? " . (estaVencido($vencimiento, $devolucion) ? "SÍ" : "NO") . "</strong><br>";
echo "<strong>Días de retraso: " . calcularDiasRetraso($vencimiento, $devolucion) . "</strong><br>";
