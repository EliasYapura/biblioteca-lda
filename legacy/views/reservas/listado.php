<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Reserva.php';

// Verificar sesión y permisos (solo admin y operador)
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$reserva = new Reserva($db);

// Determinar qué filtro aplicar
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'pendientes';

$filtros_disponibles = [
    'pendientes' => ['estado' => 'pendiente'],
    'ejecutadas' => ['estado' => 'ejecutada'],
    'canceladas' => ['estado' => 'cancelada'],
    'vencidas' => [], // Se manejará con una consulta especial
    'todos' => []
];

// Obtener reservas según filtro
if ($filtro == 'vencidas') {
    $resultado = $reserva->obtenerReservasVencidas();
} else {
    $parametros = isset($filtros_disponibles[$filtro]) ? $filtros_disponibles[$filtro] : [];
    $resultado = $reserva->listar($parametros);
}

// Mensajes de éxito o error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'creado':
            $mensaje = 'Reserva registrada correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'ejecutado':
            $mensaje = 'Reserva ejecutada correctamente. El préstamo ha sido registrado.';
            $tipo_mensaje = 'success';
            break;
        case 'cancelado':
            $mensaje = 'Reserva cancelada correctamente';
            $tipo_mensaje = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'no_puede_reservar':
            $mensaje = 'El socio no puede realizar reservas en este momento';
            $tipo_mensaje = 'danger';
            break;
        case 'no_puede_ejecutar':
            $mensaje = isset($_SESSION['error_ejecutar']) ? $_SESSION['error_ejecutar'] : 'No se puede ejecutar la reserva';
            $tipo_mensaje = 'danger';
            unset($_SESSION['error_ejecutar']);
            break;
        case 'socio_vencidos':
            $mensaje = isset($_SESSION['error_ejecutar']) ? $_SESSION['error_ejecutar'] : 'El socio tiene préstamos vencidos';
            $tipo_mensaje = 'warning';
            unset($_SESSION['error_ejecutar']);
            break;
        case 'motivo_requerido':
            $mensaje = isset($_SESSION['error_cancelar']) ? $_SESSION['error_cancelar'] : 'Debe especificar un motivo';
            $tipo_mensaje = 'danger';
            unset($_SESSION['error_cancelar']);
            break;
        case 'sistema':
            $mensaje = 'Error del sistema. Intente nuevamente';
            $tipo_mensaje = 'danger';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Reservas - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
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
                    <h1 class="h2">Gestión de Reservas</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="nuevo.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Nueva Reserva
                        </a>
                    </div>
                </div>

                <!-- Mensajes -->
                <?php if ($mensaje): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                        <?php echo $mensaje; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Filtros -->
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="btn-group" role="group">
                            <a href="listado.php?filtro=pendientes"
                                class="btn btn-<?php echo $filtro == 'pendientes' ? 'warning' : 'outline-warning'; ?>">
                                <i class="bi bi-clock-history"></i> Pendientes
                            </a>
                            <a href="listado.php?filtro=vencidas"
                                class="btn btn-<?php echo $filtro == 'vencidas' ? 'danger' : 'outline-danger'; ?>">
                                <i class="bi bi-exclamation-triangle"></i> Vencidas
                            </a>
                            <a href="listado.php?filtro=ejecutadas"
                                class="btn btn-<?php echo $filtro == 'ejecutadas' ? 'success' : 'outline-success'; ?>">
                                <i class="bi bi-check-circle"></i> Ejecutadas
                            </a>
                            <a href="listado.php?filtro=canceladas"
                                class="btn btn-<?php echo $filtro == 'canceladas' ? 'secondary' : 'outline-secondary'; ?>">
                                <i class="bi bi-x-circle"></i> Canceladas
                            </a>
                            <a href="listado.php?filtro=todos"
                                class="btn btn-<?php echo $filtro == 'todos' ? 'info' : 'outline-info'; ?>">
                                <i class="bi bi-list"></i> Todas
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tabla de reservas -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <?php
                            $titulos = [
                                'pendientes' => 'Reservas Pendientes',
                                'vencidas' => 'Reservas Vencidas (No Retiradas)',
                                'ejecutadas' => 'Reservas Ejecutadas',
                                'canceladas' => 'Reservas Canceladas',
                                'todos' => 'Todas las Reservas'
                            ];
                            echo $titulos[$filtro];
                            ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Socio</th>
                                        <th>DNI</th>
                                        <th>Libro</th>
                                        <th>Ejemplar</th>
                                        <th>Fecha Inicio</th>
                                        <th>Fecha Fin</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $contador = 0;
                                    while ($row = $resultado->fetch(PDO::FETCH_ASSOC)):
                                        $contador++;

                                        // Calcular si está vencida (fecha inicio ya pasó y sigue pendiente)
                                        $fecha_inicio = new DateTime($row['fecha_inicio']);
                                        $hoy = new DateTime();
                                        $hoy->setTime(0, 0, 0);
                                        $vencida = ($row['estado'] == 'pendiente' && $fecha_inicio < $hoy);
                                    ?>
                                        <tr class="<?php echo $vencida ? 'table-danger' : ''; ?>">
                                            <td>
                                                <?php echo htmlspecialchars($row['apellido'] . ', ' . $row['nombres']); ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['dni']); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['titulo']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['autor']); ?></small>
                                            </td>
                                            <td>
                                                <code><?php echo htmlspecialchars($row['codigo_ejemplar']); ?></code>
                                            </td>
                                            <td>
                                                <?php
                                                $fecha_inicio_fmt = new DateTime($row['fecha_inicio']);
                                                echo $fecha_inicio_fmt->format('d/m/Y');
                                                ?>
                                                <?php if ($row['estado'] == 'pendiente'): ?>
                                                    <br>
                                                    <?php
                                                    $diferencia = $hoy->diff($fecha_inicio_fmt);
                                                    if ($vencida) {
                                                        echo '<small class="text-danger fw-bold">Vencida hace ' . $diferencia->days . ' día(s)</small>';
                                                    } else {
                                                        echo '<small class="text-muted">En ' . $diferencia->days . ' día(s)</small>';
                                                    }
                                                    ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $fecha_fin_fmt = new DateTime($row['fecha_fin']);
                                                echo $fecha_fin_fmt->format('d/m/Y');
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($vencida): ?>
                                                    <span class="badge bg-danger badge-vencido">VENCIDA</span>
                                                <?php elseif ($row['estado'] == 'pendiente'): ?>
                                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                                <?php elseif ($row['estado'] == 'ejecutada'): ?>
                                                    <span class="badge bg-success">Ejecutada</span>
                                                    <?php if ($row['fecha_retiro']): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php
                                                            $fecha_retiro = new DateTime($row['fecha_retiro']);
                                                            echo 'Retirado: ' . $fecha_retiro->format('d/m/Y H:i');
                                                            ?>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php elseif ($row['estado'] == 'cancelada'): ?>
                                                    <span class="badge bg-secondary">Cancelada</span>
                                                    <?php if ($row['fecha_cancelacion']): ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php
                                                            $fecha_cancel = new DateTime($row['fecha_cancelacion']);
                                                            echo $fecha_cancel->format('d/m/Y H:i');
                                                            ?>
                                                        </small>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($row['estado'] == 'pendiente'): ?>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <button type="button"
                                                            class="btn btn-success"
                                                            onclick="confirmarEjecutar(<?php echo $row['id_reserva']; ?>)"
                                                            title="Ejecutar (Convertir a préstamo)">
                                                            <i class="bi bi-check-circle"></i>
                                                        </button>
                                                        <button type="button"
                                                            class="btn btn-danger"
                                                            onclick="mostrarCancelar(<?php echo $row['id_reserva']; ?>)"
                                                            title="Cancelar reserva">
                                                            <i class="bi bi-x-circle"></i>
                                                        </button>
                                                        <a href="ver.php?id=<?php echo $row['id_reserva']; ?>"
                                                            class="btn btn-secondary"
                                                            title="Ver detalles">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <a href="ver.php?id=<?php echo $row['id_reserva']; ?>"
                                                        class="btn btn-sm btn-secondary"
                                                        title="Ver detalles">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>

                                    <?php if ($contador == 0): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">
                                                No hay reservas que mostrar para este filtro
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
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