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

// Obtener fecha a consultar (por defecto hoy)
$fecha_consulta = isset($_GET['fecha']) ? $_GET['fecha'] : date('Y-m-d');

// Validar formato de fecha
$fecha_dt = DateTime::createFromFormat('Y-m-d', $fecha_consulta);
if (!$fecha_dt) {
    $fecha_consulta = date('Y-m-d');
    $fecha_dt = new DateTime();
}

// Consulta de préstamos que vencen en la fecha especificada
$query = "SELECT p.id_prestamo, p.fecha_retiro, p.fecha_vencimiento, p.renovado,
                 s.apellido, s.nombres, s.dni, s.telefono, s.correo,
                 l.titulo, l.autor, l.isbn,
                 e.codigo_ejemplar
          FROM prestamos p
          INNER JOIN socios s ON p.id_socio = s.id_socio
          INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
          INNER JOIN libros l ON e.id_libro = l.id_libro
          WHERE p.estado = 'activo'
          AND DATE(p.fecha_vencimiento) = :fecha
          ORDER BY p.fecha_vencimiento ASC, s.apellido ASC";

$stmt = $db->prepare($query);
$stmt->bindParam(':fecha', $fecha_consulta);
$stmt->execute();
$prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
$total = count($prestamos);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Préstamos por Vencer - Biblioteca</title>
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
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom no-print">
                    <h1 class="h2"><i class="bi bi-clock-history text-warning me-2"></i>Préstamos por Vencer</h1>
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

                <!-- Filtro de fecha -->
                <div class="card mb-3 no-print">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label for="fecha" class="form-label">
                                    <i class="bi bi-calendar"></i> Seleccionar Fecha
                                </label>
                                <input type="date"
                                    class="form-control"
                                    id="fecha"
                                    name="fecha"
                                    value="<?php echo $fecha_consulta; ?>"
                                    required>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Consultar
                                </button>
                            </div>
                            <div class="col-md-3">
                                <a href="?" class="btn btn-secondary w-100">
                                    <i class="bi bi-arrow-clockwise"></i> Hoy
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Información del informe -->
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5 class="card-title mb-3">
                                    <i class="bi bi-file-earmark-text"></i> Informe de Préstamos por Vencer
                                </h5>
                                <p class="mb-1"><strong>Descripción:</strong> Listado de préstamos que vencen en la fecha seleccionada</p>
                                <p class="mb-1"><strong>Fecha consultada:</strong> <?php echo $fecha_dt->format('d/m/Y'); ?></p>
                                <p class="mb-0"><strong>Fecha de generación:</strong> <?php echo date('d/m/Y H:i'); ?></p>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="alert alert-warning mb-0">
                                    <h2 class="mb-0"><?php echo $total; ?></h2>
                                    <small>Préstamos encontrados</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de préstamos -->
                <?php if ($total > 0): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover">
                                    <thead class="table-warning">
                                        <tr>
                                            <th>Socio</th>
                                            <th>DNI</th>
                                            <th>Contacto</th>
                                            <th>Libro</th>
                                            <th>Ejemplar</th>
                                            <th>Fecha Retiro</th>
                                            <th>Vencimiento</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prestamos as $prestamo): ?>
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
                                                    <?php if ($prestamo['renovado']): ?>
                                                        <span class="badge bg-info">Renovado</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Activo</span>
                                                    <?php endif; ?>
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
                        <div class="card-header bg-warning text-dark">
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
                                            <th class="text-center">Libros a Vencer</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        // Agrupar por socio
                                        $socios = [];
                                        foreach ($prestamos as $prestamo) {
                                            $dni = $prestamo['dni'];
                                            if (!isset($socios[$dni])) {
                                                $socios[$dni] = [
                                                    'apellido' => $prestamo['apellido'],
                                                    'nombres' => $prestamo['nombres'],
                                                    'dni' => $prestamo['dni'],
                                                    'telefono' => $prestamo['telefono'],
                                                    'correo' => $prestamo['correo'],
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
                                                    <span class="badge bg-warning text-dark"><?php echo $socio['total']; ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        No hay préstamos que venzan el día <strong><?php echo $fecha_dt->format('d/m/Y'); ?></strong>.
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>