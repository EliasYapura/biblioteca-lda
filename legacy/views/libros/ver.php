<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Libro.php';
require_once '../../models/Ejemplar.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Verificar que se recibió el ID
if (!isset($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

// Validar que el ID sea un número entero
$id_libro = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$id_libro) {
    header("Location: listado.php?error=sistema");
    exit();
}

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$libro = new Libro($db);
$ejemplar = new Ejemplar($db);

// Obtener datos del libro
$datos = $libro->obtenerPorId($id_libro);

// Verificar que el libro existe
if (!$datos) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}

// Obtener estadísticas de ejemplares
$estadisticas = $ejemplar->contarPorEstado($id_libro);
$stats = [];
foreach ($estadisticas as $stat) {
    $stats[$stat['estado']] = $stat['cantidad'];
}

// Obtener ejemplares disponibles
$ejemplares_disponibles = $ejemplar->obtenerDisponibles($id_libro);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Libro - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .info-label {
            font-weight: 600;
            color: #6c757d;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1.1rem;
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }

        .stat-card {
            text-align: center;
            padding: 20px;
            border-radius: 8px;
            color: white;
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Detalles del Libro</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="editar.php?id=<?php echo $datos['id_libro']; ?>" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Editar
                            </a>
                            <a href="ejemplares.php?id=<?php echo $datos['id_libro']; ?>" class="btn btn-success">
                                <i class="bi bi-stack"></i> Gestionar Ejemplares
                            </a>
                        </div>
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <!-- Estado de disponibilidad -->
                <div class="alert <?php echo $libro->obtenerEjemplaresDisponibles($id_libro) > 0 ? 'alert-success' : 'alert-warning'; ?> d-flex align-items-center" role="alert">
                    <i class="bi bi-<?php echo $libro->obtenerEjemplaresDisponibles($id_libro) > 0 ? 'check-circle' : 'exclamation-triangle'; ?> me-2" style="font-size: 1.5rem;"></i>
                    <div>
                        <strong>Disponibilidad:</strong>
                        <?php if ($libro->obtenerEjemplaresDisponibles($id_libro) > 0): ?>
                            Hay <?php echo $libro->obtenerEjemplaresDisponibles($id_libro); ?> ejemplar(es) disponible(s) para préstamo
                        <?php else: ?>
                            No hay ejemplares disponibles en este momento
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Identificación del Libro -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-book me-2"></i>Identificación</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="info-label">Título</div>
                                <div class="info-value">
                                    <strong style="font-size: 1.3rem;"><?php echo htmlspecialchars($datos['titulo']); ?></strong>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">ISBN</div>
                                <div class="info-value">
                                    <code style="font-size: 1.1rem;"><?php echo htmlspecialchars($datos['isbn']); ?></code>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Autoría y Publicación -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-person me-2"></i>Autoría y Publicación</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">Autor</div>
                                <div class="info-value">
                                    <i class="bi bi-pencil-square me-2"></i>
                                    <?php echo htmlspecialchars($datos['autor']); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Editorial</div>
                                <div class="info-value">
                                    <i class="bi bi-building me-2"></i>
                                    <?php echo htmlspecialchars($datos['editorial']); ?>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">Edición</div>
                                <div class="info-value"><?php echo htmlspecialchars($datos['edicion']); ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Disciplina</div>
                                <div class="info-value">
                                    <span class="badge bg-info" style="font-size: 1rem;">
                                        <?php echo htmlspecialchars($datos['disciplina']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Estadísticas de Ejemplares -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>Estadísticas de Ejemplares</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="stat-card bg-primary">
                                    <h2 class="mb-0"><?php echo $datos['cantidad_ejemplares']; ?></h2>
                                    <small>Total</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card bg-success">
                                    <h2 class="mb-0"><?php echo isset($stats['disponible']) ? $stats['disponible'] : 0; ?></h2>
                                    <small>Disponibles</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card bg-warning text-dark">
                                    <h2 class="mb-0"><?php echo isset($stats['prestado']) ? $stats['prestado'] : 0; ?></h2>
                                    <small>Prestados</small>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stat-card bg-info">
                                    <h2 class="mb-0"><?php echo isset($stats['reservado']) ? $stats['reservado'] : 0; ?></h2>
                                    <small>Reservados</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ejemplares Disponibles -->
                <?php if ($libro->obtenerEjemplaresDisponibles($id_libro) > 0): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>Ejemplares Disponibles</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Código</th>
                                            <th>Observación</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($ej = $ejemplares_disponibles->fetch(PDO::FETCH_ASSOC)): ?>
                                            <tr>
                                                <td><code><?php echo htmlspecialchars($ej['codigo_ejemplar']); ?></code></td>
                                                <td><?php echo htmlspecialchars($ej['observacion']); ?></td>
                                                <td>
                                                    <span class="badge bg-success">Disponible</span>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Información del Sistema -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">ID de Libro</div>
                                <div class="info-value">
                                    <code>#<?php echo $datos['id_libro']; ?></code>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Alta</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar-check me-2"></i>
                                    <?php
                                    $fecha = new DateTime($datos['fecha_alta']);
                                    echo $fecha->format('d/m/Y H:i');
                                    ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Estado en Sistema</div>
                                <div class="info-value">
                                    <span class="badge bg-<?php echo $datos['activo'] ? 'success' : 'danger'; ?>" style="font-size: 0.9rem;">
                                        <?php echo $datos['activo'] ? 'ACTIVO' : 'INACTIVO'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="d-flex gap-2 mb-4">
                    <a href="editar.php?id=<?php echo $datos['id_libro']; ?>" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Editar Libro
                    </a>
                    <a href="ejemplares.php?id=<?php echo $datos['id_libro']; ?>" class="btn btn-success">
                        <i class="bi bi-stack"></i> Gestionar Ejemplares
                    </a>
                    <a href="listado.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Volver al Listado
                    </a>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>