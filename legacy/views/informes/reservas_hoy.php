<?php

// reservas_hoy.php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();

// Consulta de reservas pendientes para hoy
$query = "SELECT r.id_reserva, r.fecha_inicio, r.fecha_fin,
                 s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                 l.titulo, l.autor, l.isbn,
                 e.codigo_ejemplar
          FROM reservas r
          INNER JOIN socios s ON r.id_socio = s.id_socio
          INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
          INNER JOIN libros l ON e.id_libro = l.id_libro
          WHERE r.estado = 'pendiente'
          AND DATE(r.fecha_inicio) = CURDATE()
          ORDER BY r.fecha_inicio ASC, s.apellido ASC";

$stmt = $db->prepare($query);
$stmt->execute();
$reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = count($reservas);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservas del Día - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            .no-print-container {
                margin-left: 0 !important;
                max-width: 100% !important;
            }

            .table {
                font-size: 0.85rem;
            }

            .col-md-3,
            .col-lg-2 {
                display: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 no-print-container">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom no-print">
                    <h1 class="h2"><i class="bi bi-calendar-check text-info me-2"></i>Reservas del Día</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button onclick="window.print()" class="btn btn-primary">
                                <i class="bi bi-printer"></i> Imprimir / PDF
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Volver
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Información del informe -->
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5 class="card-title mb-3">
                                    <i class="bi bi-file-earmark-text"></i> Informe de Reservas del Día
                                </h5>
                                <p class="mb-1"><strong>Descripción:</strong> Listado de reservas pendientes que deben retirarse hoy</p>
                                <p class="mb-0"><strong>Fecha de generación:</strong> <?php echo date('d/m/Y H:i'); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="alert alert-info mb-0">
                                    <h2 class="mb-0"><?php echo $total; ?></h2>
                                    <small>Reservas para hoy</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de reservas -->
                <?php if ($total > 0): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-info">
                                        <tr>
                                            <th>Socio</th>
                                            <th>DNI</th>
                                            <th>Contacto</th>
                                            <th>Libro</th>
                                            <th>Ejemplar</th>
                                            <th>Fecha Inicio</th>
                                            <th>Fecha Fin</th>
                                            <th>Duración</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservas as $reserva): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($reserva['apellido'] . ', ' . $reserva['nombres']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($reserva['dni']); ?></td>
                                                <td>
                                                    <small>
                                                        <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($reserva['telefono']); ?><br>
                                                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($reserva['correo']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($reserva['titulo']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($reserva['autor']); ?></small>
                                                </td>
                                                <td>
                                                    <code><?php echo htmlspecialchars($reserva['codigo_ejemplar']); ?></code>
                                                </td>
                                                <td>
                                                    <?php
                                                    $fecha_inicio = new DateTime($reserva['fecha_inicio']);
                                                    echo $fecha_inicio->format('d/m/Y H:i');
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $fecha_fin = new DateTime($reserva['fecha_fin']);
                                                    echo $fecha_fin->format('d/m/Y H:i');
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $fecha_inicio_dt = new DateTime($reserva['fecha_inicio']);
                                                    $fecha_fin_dt = new DateTime($reserva['fecha_fin']);
                                                    $diferencia = $fecha_inicio_dt->diff($fecha_fin_dt);
                                                    $dias = $diferencia->days;
                                                    ?>
                                                    <span class="badge bg-secondary">
                                                        <?php echo $dias; ?> día(s)
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Resumen por socio -->
                    <div class="card mt-3">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0"><i class="bi bi-person-lines-fill"></i> Resumen por Socio</h6>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Socio</th>
                                            <th>DNI</th>
                                            <th>Teléfono</th>
                                            <th>Email</th>
                                            <th class="text-center">Reservas Pendientes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Agrupar por socio
                                        $socios = [];
                                        foreach ($reservas as $reserva) {
                                            $dni = $reserva['dni'];
                                            if (!isset($socios[$dni])) {
                                                $socios[$dni] = [
                                                    'apellido' => $reserva['apellido'],
                                                    'nombres' => $reserva['nombres'],
                                                    'dni' => $reserva['dni'],
                                                    'telefono' => $reserva['telefono'],
                                                    'correo' => $reserva['correo'],
                                                    'total' => 0
                                                ];
                                            }
                                            $socios[$dni]['total']++;
                                        }

                                        foreach ($socios as $socio):
                                        ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($socio['apellido'] . ', ' . $socio['nombres']); ?></td>
                                                <td><?php echo htmlspecialchars($socio['dni']); ?></td>
                                                <td><?php echo htmlspecialchars($socio['telefono']); ?></td>
                                                <td><?php echo htmlspecialchars($socio['correo']); ?></td>
                                                <td class="text-center">
                                                    <span class="badge bg-info"><?php echo $socio['total']; ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Información adicional -->
                    <div class="alert alert-info mt-3">
                        <h6 class="alert-heading"><i class="bi bi-info-circle"></i> Información importante</h6>
                        <hr>
                        <ul class="mb-0">
                            <li>Las reservas listadas deben ser retiradas <strong>hoy</strong>.</li>
                            <li>Si el socio no retira los libros durante la fecha de inicio, la reserva debe ser <strong>cancelada</strong>.</li>
                            <li>Al momento del retiro, verificar que el socio no tenga préstamos vencidos.</li>
                            <li>Una vez retirados, las reservas se convierten automáticamente en <strong>préstamos</strong>.</li>
                        </ul>
                    </div>

                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i>
                        <strong>Sin reservas pendientes.</strong> No hay reservas programadas para el día de hoy.
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>