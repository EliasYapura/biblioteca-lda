<?php
// views/reservas/ver.php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Reserva.php';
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
$id_reserva = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$id_reserva) {
    header("Location: listado.php?error=sistema");
    exit();
}

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$reserva = new Reserva($db);

// Obtener datos de la reserva
$datos = $reserva->obtenerPorId($id_reserva);

// Verificar que la reserva existe
if (!$datos) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}

// Calcular información adicional
$fecha_inicio = new DateTime($datos['fecha_inicio']);
$fecha_fin = new DateTime($datos['fecha_fin']);
$hoy = new DateTime();
$hoy->setTime(0, 0, 0);

$dias_reserva = $fecha_inicio->diff($fecha_fin)->days;
$vencida = ($datos['estado'] == 'pendiente' && $fecha_inicio < $hoy);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Reserva - Biblioteca</title>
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
                    <h1 class="h2">Detalles de la Reserva #<?php echo $datos['id_reserva']; ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <!-- Estado de la reserva -->
                <div class="alert alert-<?php
                                        echo $vencida ? 'danger' : ($datos['estado'] == 'pendiente' ? 'warning' : ($datos['estado'] == 'ejecutada' ? 'success' : 'secondary'));
                                        ?> d-flex align-items-center" role="alert">
                    <i class="bi bi-<?php
                                    echo $vencida ? 'exclamation-triangle' : ($datos['estado'] == 'pendiente' ? 'clock-history' : ($datos['estado'] == 'ejecutada' ? 'check-circle' : 'x-circle'));
                                    ?> me-2" style="font-size: 1.5rem;"></i>
                    <div>
                        <strong>Estado:</strong>
                        <?php if ($vencida): ?>
                            <span class="badge bg-danger badge-vencido ms-2">RESERVA VENCIDA</span>
                            - No fue retirada en la fecha de inicio
                        <?php elseif ($datos['estado'] == 'pendiente'): ?>
                            <span class="badge bg-warning text-dark ms-2">PENDIENTE</span>
                            - Esperando retiro del socio
                        <?php elseif ($datos['estado'] == 'ejecutada'): ?>
                            <span class="badge bg-success ms-2">EJECUTADA</span>
                            - Convertida a préstamo exitosamente
                        <?php else: ?>
                            <span class="badge bg-secondary ms-2">CANCELADA</span>
                            - La reserva fue cancelada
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
                        <h5 class="mb-0"><i class="bi bi-book me-2"></i>Libro y Ejemplar Reservado</h5>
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

                <!-- Fechas de la Reserva -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-calendar-range me-2"></i>Fechas de la Reserva</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Inicio (Retiro)</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar-check me-2"></i>
                                    <?php echo $fecha_inicio->format('d/m/Y'); ?>
                                    <?php if ($datos['estado'] == 'pendiente'): ?>
                                        <br>
                                        <small class="<?php echo $vencida ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                            <?php
                                            $diff = $hoy->diff($fecha_inicio);
                                            if ($vencida) {
                                                echo 'Venció hace ' . $diff->days . ' día(s)';
                                            } else {
                                                echo 'En ' . $diff->days . ' día(s)';
                                            }
                                            ?>
                                        </small>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Fin (Devolución)</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar-x me-2"></i>
                                    <?php echo $fecha_fin->format('d/m/Y'); ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Duración de la Reserva</div>
                                <div class="info-value">
                                    <i class="bi bi-hourglass-split me-2"></i>
                                    <strong><?php echo $dias_reserva; ?> día(s)</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información de Ejecución o Cancelación -->
                <?php if ($datos['estado'] == 'ejecutada' && $datos['fecha_retiro']): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>Información de Ejecución</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="info-label">Fecha de Retiro Real</div>
                                    <div class="info-value">
                                        <i class="bi bi-calendar-check-fill me-2"></i>
                                        <?php
                                        $fecha_retiro = new DateTime($datos['fecha_retiro']);
                                        echo $fecha_retiro->format('d/m/Y H:i');
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-info mb-0">
                                <i class="bi bi-info-circle me-2"></i>
                                Esta reserva fue convertida a préstamo. El ejemplar fue entregado al socio.
                            </div>
                        </div>
                    </div>
                <?php elseif ($datos['estado'] == 'cancelada'): ?>
                    <div class="card mb-4">
                        <div class="card-header bg-secondary text-white">
                            <h5 class="mb-0"><i class="bi bi-x-circle me-2"></i>Información de Cancelación</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="info-label">Fecha de Cancelación</div>
                                    <div class="info-value">
                                        <i class="bi bi-calendar-x me-2"></i>
                                        <?php
                                        if ($datos['fecha_cancelacion']) {
                                            $fecha_cancel = new DateTime($datos['fecha_cancelacion']);
                                            echo $fecha_cancel->format('d/m/Y H:i');
                                        } else {
                                            echo 'No registrada';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-label">Motivo de Cancelación</div>
                                    <div class="info-value bg-light border">
                                        <i class="bi bi-chat-left-text me-2"></i>
                                        <?php echo nl2br(htmlspecialchars($datos['motivo_cancelacion'] ?: 'Sin motivo especificado')); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Información del Sistema -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">ID de Reserva</div>
                                <div class="info-value">
                                    <code>#<?php echo $datos['id_reserva']; ?></code>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Creación</div>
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
                                                            echo $vencida ? 'danger' : ($datos['estado'] == 'pendiente' ? 'warning text-dark' : ($datos['estado'] == 'ejecutada' ? 'success' : 'secondary'));
                                                            ?>" style="font-size: 0.9rem;">
                                        <?php echo strtoupper($datos['estado']); ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="d-flex gap-2 mb-4">
                    <?php if ($datos['estado'] == 'pendiente'): ?>
                        <button type="button"
                            class="btn btn-success"
                            onclick="confirmarEjecutar(<?php echo $datos['id_reserva']; ?>)">
                            <i class="bi bi-check-circle"></i> Ejecutar Reserva
                        </button>
                        <button type="button"
                            class="btn btn-danger"
                            onclick="mostrarCancelar(<?php echo $datos['id_reserva']; ?>)">
                            <i class="bi bi-x-circle"></i> Cancelar Reserva
                        </button>
                    <?php endif; ?>
                    <a href="listado.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Volver al Listado
                    </a>
                </div>

            </main>
        </div>
    </div>

    <!-- Modal para confirmar ejecución -->
    <div class="modal fade" id="modalEjecutar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Confirmar Ejecución de Reserva</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="ejecutar">
                        <input type="hidden" name="id_reserva" id="id_reserva_ejecutar">

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            ¿Está seguro que desea ejecutar esta reserva?
                            <br><br>
                            <strong>Esto significa:</strong>
                            <ul class="mb-0">
                                <li>El socio está retirando el libro reservado</li>
                                <li>Se creará un préstamo automáticamente</li>
                                <li>La fecha de vencimiento será la fecha fin de la reserva</li>
                                <li>La reserva quedará marcada como "Ejecutada"</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">Confirmar Ejecución</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para cancelar reserva -->
    <div class="modal fade" id="modalCancelar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Cancelar Reserva</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="cancelar">
                        <input type="hidden" name="id_reserva" id="id_reserva_cancelar">

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            ¿Está seguro que desea cancelar esta reserva?
                        </div>

                        <div class="mb-3">
                            <label for="motivo" class="form-label">Motivo de cancelación *</label>
                            <textarea class="form-control"
                                id="motivo"
                                name="motivo"
                                rows="3"
                                required
                                placeholder="Ingrese el motivo de la cancelación..."></textarea>
                            <small class="text-muted">Este campo es obligatorio</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Volver</button>
                        <button type="submit" class="btn btn-danger">Cancelar Reserva</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarEjecutar(id) {
            document.getElementById('id_reserva_ejecutar').value = id;
            var modal = new bootstrap.Modal(document.getElementById('modalEjecutar'));
            modal.show();
        }

        function mostrarCancelar(id) {
            document.getElementById('id_reserva_cancelar').value = id;
            document.getElementById('motivo').value = '';
            var modal = new bootstrap.Modal(document.getElementById('modalCancelar'));
            modal.show();
        }
    </script>
</body>

</html>