<?php
// views/prestamos/ver.php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Prestamo.php';
require_once '../../utils/fecha_helper.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Verificar que se recibió el ID
if (!isset($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

// Validar que el ID sea un número entero
$id_prestamo = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$id_prestamo) {
    header("Location: listado.php?error=sistema");
    exit();
}

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$prestamo = new Prestamo($db);

// Obtener datos del préstamo
$datos = $prestamo->obtenerPorId($id_prestamo);

// Verificar que el préstamo existe
if (!$datos) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}

// Calcular información adicional
$fecha_retiro = new DateTime($datos['fecha_retiro']);
$fecha_vencimiento = new DateTime($datos['fecha_vencimiento']);
$hoy = new DateTime();

$vencido = ($datos['estado'] == 'activo' && estaVencido($fecha_vencimiento, $hoy));

// Calcular días de préstamo o días de retraso
if ($datos['estado'] == 'activo') {
    if ($vencido) {
        $dias_retraso = calcularDiasRetraso($fecha_vencimiento, $hoy);
    } else {
        $diferencia = $hoy->diff($fecha_vencimiento);
        $dias_restantes = $diferencia->days;
    }
} elseif ($datos['estado'] == 'devuelto' && $datos['fecha_devolucion']) {
    $fecha_devolucion = new DateTime($datos['fecha_devolucion']);
    $devuelto_tarde = estaVencido($fecha_vencimiento, $fecha_devolucion);
    if ($devuelto_tarde) {
        $dias_retraso_dev = calcularDiasRetraso($fecha_vencimiento, $fecha_devolucion);
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Préstamo - Biblioteca</title>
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

        .badge-vencido {
            animation: parpadeo 1.5s infinite;
        }

        @keyframes parpadeo {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.5;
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
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Detalles del Préstamo #<?php echo $datos['id_prestamo']; ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <!-- Estado del préstamo -->
                <div class="alert alert-<?php
                                        echo $vencido ? 'danger' : ($datos['estado'] == 'activo' ? 'warning text-dark' : 'success');
                                        ?> d-flex align-items-center" role="alert">
                    <i class="bi bi-<?php
                                    echo $vencido ? 'exclamation-triangle' : ($datos['estado'] == 'activo' ? 'clock' : 'check-circle');
                                    ?> me-2" style="font-size: 1.5rem;"></i>
                    <div>
                        <strong>Estado:</strong>
                        <?php if ($vencido): ?>
                            <span class="badge bg-danger badge-vencido ms-2">VENCIDO</span>
                            - Retraso de <?php echo $dias_retraso; ?> día(s)
                        <?php elseif ($datos['estado'] == 'activo'): ?>
                            <span class="badge bg-warning text-dark ms-2">ACTIVO</span>
                            - Vence en <?php echo $dias_restantes; ?> día(s)
                            <?php if ($datos['renovado']): ?>
                                <span class="badge bg-info ms-2">RENOVADO</span>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="badge bg-success ms-2">DEVUELTO</span>
                            <?php if (isset($devuelto_tarde) && $devuelto_tarde): ?>
                                <span class="badge bg-danger ms-2">CON RETRASO DE <?php echo $dias_retraso_dev; ?> DÍA(S)</span>
                            <?php else: ?>
                                - Devuelto a tiempo
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Información del Socio -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-person-circle me-2"></i>Información del Socio</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">Socio</div>
                                <div class="info-value">
                                    <i class="bi bi-person-fill me-2"></i>
                                    <strong><?php echo htmlspecialchars($datos['apellido'] . ', ' . $datos['nombres']); ?></strong>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-label">DNI</div>
                                <div class="info-value">
                                    <i class="bi bi-credit-card me-2"></i>
                                    <?php echo htmlspecialchars($datos['dni']); ?>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="info-label">Teléfono</div>
                                <div class="info-value">
                                    <i class="bi bi-telephone me-2"></i>
                                    <?php echo htmlspecialchars($datos['telefono']); ?>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="info-label">Correo Electrónico</div>
                                <div class="info-value">
                                    <i class="bi bi-envelope me-2"></i>
                                    <a href="mailto:<?php echo htmlspecialchars($datos['correo']); ?>">
                                        <?php echo htmlspecialchars($datos['correo']); ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información del Libro y Ejemplar -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-book me-2"></i>Libro y Ejemplar Prestado</h5>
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
                                <div class="info-label">Código del Ejemplar</div>
                                <div class="info-value">
                                    <code style="font-size: 1.2rem;"><?php echo htmlspecialchars($datos['codigo_ejemplar']); ?></code>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Observación del Ejemplar</div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($datos['obs_ejemplar'] ?: 'Sin observaciones'); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Fechas del Préstamo -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-calendar-range me-2"></i>Fechas del Préstamo</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">Tipo de Préstamo</div>
                                <div class="info-value">
                                    <span class="badge bg-<?php echo $datos['tipo'] == 'sala' ? 'secondary' : 'primary'; ?>" style="font-size: 1rem;">
                                        <i class="bi bi-<?php echo $datos['tipo'] == 'sala' ? 'building' : 'house'; ?> me-1"></i>
                                        <?php echo $datos['tipo'] == 'sala' ? 'Consulta en Sala' : 'Préstamo Normal'; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Retiro</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar-check me-2"></i>
                                    <?php echo $fecha_retiro->format('d/m/Y H:i'); ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Vencimiento</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar-x me-2"></i>
                                    <?php echo $fecha_vencimiento->format('d/m/Y H:i'); ?>
                                    <?php if ($datos['estado'] == 'activo'): ?>
                                        <br>
                                        <small class="<?php echo $vencido ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                            <?php
                                            if ($vencido) {
                                                echo 'Venció hace ' . $dias_retraso . ' día(s)';
                                            } else {
                                                echo 'Vence en ' . $dias_restantes . ' día(s)';
                                            }
                                            ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php if ($datos['renovado']): ?>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle me-2"></i>
                                <strong>Préstamo Renovado:</strong> Este préstamo fue renovado una vez. No puede volver a renovarse.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Información de Devolución -->
                <?php if ($datos['estado'] == 'devuelto' && $datos['fecha_devolucion']): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-<?php echo (isset($devuelto_tarde) && $devuelto_tarde) ? 'danger text-white' : 'success text-white'; ?>">
                            <h5 class="mb-0">
                                <i class="bi bi-box-arrow-in-down me-2"></i>
                                Información de Devolución
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-label">Fecha de Devolución</div>
                                    <div class="info-value">
                                        <i class="bi bi-calendar-check-fill me-2"></i>
                                        <?php echo $fecha_devolucion->format('d/m/Y H:i'); ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-label">Observaciones de Devolución</div>
                                    <div class="info-value bg-light border">
                                        <i class="bi bi-chat-left-text me-2"></i>
                                        <?php echo nl2br(htmlspecialchars($datos['observacion_devolucion'] ?: 'Sin observaciones')); ?>
                                    </div>
                                </div>
                            </div>
                            <?php if (isset($devuelto_tarde) && $devuelto_tarde): ?>
                                <div class="alert alert-danger mb-0">
                                    <i class="bi bi-exclamation-triangle me-2"></i>
                                    <strong>DEVOLUCIÓN FUERA DE TÉRMINO:</strong> El libro fue devuelto con un retraso de <?php echo $dias_retraso_dev; ?> día(s).
                                    El socio ha sido sancionado automáticamente.
                                </div>
                            <?php else: ?>
                                <div class="alert alert-success mb-0">
                                    <i class="bi bi-check-circle me-2"></i>
                                    <strong>Devolución a tiempo:</strong> El libro fue devuelto dentro del plazo estipulado.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Vinculación con Reserva -->
                <?php if ($datos['id_reserva']): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-link-45deg me-2"></i>Vinculación con Reserva</h5>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle me-2"></i>
                                Este préstamo se originó a partir de una reserva.
                                <a href="../reservas/ver.php?id=<?php echo $datos['id_reserva']; ?>" class="alert-link">
                                    Ver detalles de la reserva #<?php echo $datos['id_reserva']; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Información del Sistema -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-gear me-2"></i>Información del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">ID de Préstamo</div>
                                <div class="info-value">
                                    <code>#<?php echo $datos['id_prestamo']; ?></code>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Registro</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar-plus me-2"></i>
                                    <?php
                                    $fecha_creacion = new DateTime($datos['fecha_creacion']);
                                    echo $fecha_creacion->format('d/m/Y H:i');
                                    ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Estado Actual</div>
                                <div class="info-value">
                                    <span class="badge bg-<?php
                                                            echo $vencido ? 'danger' : ($datos['estado'] == 'activo' ? 'warning text-dark' : 'success');
                                                            ?>" style="font-size: 0.9rem;">
                                        <?php echo $vencido ? 'VENCIDO' : strtoupper($datos['estado']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="d-flex gap-2 mb-4">
                    <?php if ($datos['estado'] == 'activo'): ?>
                        <a href="devolver.php?id=<?php echo $datos['id_prestamo']; ?>" class="btn btn-success">
                            <i class="bi bi-box-arrow-in-down"></i> Devolver Préstamo
                        </a>
                        <?php if (!$datos['renovado'] && !$vencido): ?>
                            <button type="button"
                                class="btn btn-info"
                                onclick="confirmarRenovar(<?php echo $datos['id_prestamo']; ?>)">
                                <i class="bi bi-arrow-repeat"></i> Renovar Préstamo
                            </button>
                        <?php endif; ?>
                    <?php endif; ?>
                    <a href="listado.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Volver al Listado
                    </a>
                </div>

            </main>
        </div>
    </div>

    <!-- Modal para confirmar renovación -->
    <div class="modal fade" id="modalRenovar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title">Confirmar Renovación</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="renovar">
                        <input type="hidden" name="id_prestamo" id="id_prestamo_renovar">

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            ¿Está seguro que desea renovar este préstamo?
                            <br><br>
                            Se extenderá por 7 días hábiles adicionales desde hoy.
                            <br>
                            <strong>Nota:</strong> Un préstamo solo puede renovarse una vez.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-info">Confirmar Renovación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarRenovar(id) {
            document.getElementById('id_prestamo_renovar').value = id;
            var modal = new bootstrap.Modal(document.getElementById('modalRenovar'));
            modal.show();
        }
    </script>
</body>

</html>