<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();

// Consulta de préstamos vencidos
$query = "SELECT p.id_prestamo, p.fecha_retiro, p.fecha_vencimiento,
                 s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                 l.titulo, l.autor, l.isbn,
                 e.codigo_ejemplar,
                 DATEDIFF(NOW(), p.fecha_vencimiento) as dias_retraso
          FROM prestamos p
          INNER JOIN socios s ON p.id_socio = s.id_socio
          INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
          INNER JOIN libros l ON e.id_libro = l.id_libro
          WHERE p.estado = 'activo'
          AND p.fecha_vencimiento < NOW()
          ORDER BY p.fecha_vencimiento ASC, s.apellido ASC";

$stmt = $db->prepare($query);
$stmt->execute();
$prestamos_vencidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = count($prestamos_vencidos);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Libros No Devueltos - Biblioteca</title>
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

            /* Ocultar sidebar completa al imprimir */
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
                    <h1 class="h2"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Libros No Devueltos</h1>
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
                                    <i class="bi bi-file-earmark-text"></i> Informe de Libros No Devueltos
                                </h5>
                                <p class="mb-1"><strong>Descripción:</strong> Listado de socios con préstamos vencidos (libros no devueltos a la fecha)</p>
                                <p class="mb-0"><strong>Fecha de generación:</strong> <?php echo date('d/m/Y H:i'); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="alert alert-danger mb-0">
                                    <h2 class="mb-0"><?php echo $total; ?></h2>
                                    <small>Préstamos vencidos</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de préstamos vencidos -->
                <?php if ($total > 0): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Socio</th>
                                            <th>DNI</th>
                                            <th>Contacto</th>
                                            <th>Libro</th>
                                            <th>Ejemplar</th>
                                            <th>Fecha Retiro</th>
                                            <th>Vencimiento</th>
                                            <th>Días Retraso</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prestamos_vencidos as $prestamo): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($prestamo['apellido'] . ', ' . $prestamo['nombres']); ?></strong>
                                                </td>
                                                <td><?php echo htmlspecialchars($prestamo['dni']); ?></td>
                                                <td>
                                                    <small>
                                                        <i class="bi bi-telephone"></i> <?php echo htmlspecialchars($prestamo['telefono']); ?><br>
                                                        <i class="bi bi-envelope"></i> <?php echo htmlspecialchars($prestamo['correo']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($prestamo['titulo']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($prestamo['autor']); ?></small>
                                                </td>
                                                <td>
                                                    <code><?php echo htmlspecialchars($prestamo['codigo_ejemplar']); ?></code>
                                                </td>
                                                <td>
                                                    <?php
                                                    $fecha_retiro = new DateTime($prestamo['fecha_retiro']);
                                                    echo $fecha_retiro->format('d/m/Y');
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $fecha_venc = new DateTime($prestamo['fecha_vencimiento']);
                                                    echo $fecha_venc->format('d/m/Y H:i');
                                                    ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-danger badge-retraso">
                                                        <?php echo $prestamo['dias_retraso']; ?> día(s)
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
                        <div class="card-header bg-danger text-white">
                            <h6 class="mb-0"><i class="bi bi-person-x"></i> Resumen por Socio</h6>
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
                                            <th class="text-center">Libros Vencidos</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Agrupar por socio
                                        $socios_morosos = [];
                                        foreach ($prestamos_vencidos as $prestamo) {
                                            $dni = $prestamo['dni'];
                                            if (!isset($socios_morosos[$dni])) {
                                                $socios_morosos[$dni] = [
                                                    'apellido' => $prestamo['apellido'],
                                                    'nombres' => $prestamo['nombres'],
                                                    'dni' => $prestamo['dni'],
                                                    'telefono' => $prestamo['telefono'],
                                                    'correo' => $prestamo['correo'],
                                                    'total' => 0
                                                ];
                                            }
                                            $socios_morosos[$dni]['total']++;
                                        }

                                        foreach ($socios_morosos as $socio):
                                        ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($socio['apellido'] . ', ' . $socio['nombres']); ?></td>
                                                <td><?php echo htmlspecialchars($socio['dni']); ?></td>
                                                <td><?php echo htmlspecialchars($socio['telefono']); ?></td>
                                                <td><?php echo htmlspecialchars($socio['correo']); ?></td>
                                                <td class="text-center">
                                                    <span class="badge bg-danger"><?php echo $socio['total']; ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle"></i>
                        <strong>¡Excelente!</strong> No hay préstamos vencidos en este momento.
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>