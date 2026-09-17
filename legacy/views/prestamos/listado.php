<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Prestamo.php';

// Verificar sesión y permisos (solo admin y operador)
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$prestamo = new Prestamo($db);

// Determinar qué filtro aplicar
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'activos';

$filtros_disponibles = [
    'activos' => ['estado' => 'activo'],
    'devueltos' => ['estado' => 'devuelto'],
    'vencidos' => [], // Se manejará con una consulta especial
    'todos' => []
];

// Obtener préstamos según filtro
if ($filtro == 'vencidos') {
    $resultado = $prestamo->obtenerVencidos();
} else {
    $parametros = isset($filtros_disponibles[$filtro]) ? $filtros_disponibles[$filtro] : [];
    $resultado = $prestamo->listar($parametros);
}

// Mensajes de éxito o error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'creado':
            $mensaje = 'Préstamo registrado correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'devuelto':
            $mensaje = 'Préstamo devuelto correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'renovado':
            $mensaje = 'Préstamo renovado correctamente';
            $tipo_mensaje = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'no_puede_prestar':
            $mensaje = 'El socio no puede realizar préstamos en este momento';
            $tipo_mensaje = 'danger';
            break;
        case 'no_puede_renovar':
            $mensaje = 'Este préstamo no puede ser renovado';
            $tipo_mensaje = 'danger';
            break;
        case 'sistema':
            $mensaje = 'Error del sistema. Intente nuevamente';
            $tipo_mensaje = 'danger';
            break;
    }

    if (isset($_GET['success'])) {
        switch ($_GET['success']) {
            case 'creado':
                $mensaje = 'Préstamo registrado correctamente';
                $tipo_mensaje = 'success';
                break;
            case 'devuelto':
                if (isset($_GET['sancionado'])) {
                    $mensaje = 'Préstamo devuelto correctamente. <strong>ATENCIÓN:</strong> El socio fue sancionado por devolución fuera de término y no podrá realizar nuevos préstamos ni reservas.';
                    $tipo_mensaje = 'warning';
                } else {
                    $mensaje = 'Préstamo devuelto correctamente';
                    $tipo_mensaje = 'success';
                }
                break;
            case 'renovado':
                $mensaje = 'Préstamo renovado correctamente por 7 días hábiles adicionales';
                $tipo_mensaje = 'success';
                break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Préstamos - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #212529;
        }

        .sidebar .nav-link {
            color: #adb5bd;
            padding: 0.75rem 1rem;
            border-radius: 0.25rem;
            margin-bottom: 0.25rem;
        }

        .sidebar .nav-link:hover {
            background-color: #495057;
            color: #fff;
        }

        .sidebar .nav-link.active {
            background-color: #0d6efd;
            color: #fff;
        }

        .sidebar .nav-link i {
            margin-right: 0.5rem;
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
                    <h1 class="h2">Gestión de Préstamos</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="nuevo.php" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> Nuevo Préstamo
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
                            <a href="listado.php?filtro=activos"
                                class="btn btn-<?php echo $filtro == 'activos' ? 'primary' : 'outline-primary'; ?>">
                                <i class="bi bi-clock"></i> Activos
                            </a>
                            <a href="listado.php?filtro=vencidos"
                                class="btn btn-<?php echo $filtro == 'vencidos' ? 'danger' : 'outline-danger'; ?>">
                                <i class="bi bi-exclamation-triangle"></i> Vencidos
                            </a>
                            <a href="listado.php?filtro=devueltos"
                                class="btn btn-<?php echo $filtro == 'devueltos' ? 'success' : 'outline-success'; ?>">
                                <i class="bi bi-check-circle"></i> Devueltos
                            </a>
                            <a href="listado.php?filtro=todos"
                                class="btn btn-<?php echo $filtro == 'todos' ? 'secondary' : 'outline-secondary'; ?>">
                                <i class="bi bi-list"></i> Todos
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tabla de préstamos -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <?php
                            $titulos = [
                                'activos' => 'Préstamos Activos',
                                'vencidos' => 'Préstamos Vencidos',
                                'devueltos' => 'Préstamos Devueltos',
                                'todos' => 'Todos los Préstamos'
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
                                        <th>Tipo</th>
                                        <th>Fecha Retiro</th>
                                        <th>Vencimiento</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $contador = 0;
                                    while ($row = $resultado->fetch(PDO::FETCH_ASSOC)):
                                        $contador++;

                                        // Calcular si está vencido
                                        $fecha_vencimiento = new DateTime($row['fecha_vencimiento']);
                                        $vencido = ($row['estado'] == 'activo' && $fecha_vencimiento < new DateTime());

                                        // Calcular días para vencer o días de retraso
                                        if ($row['estado'] == 'activo') {
                                            $hoy = new DateTime();
                                            if ($vencido) {
                                                $dias = calcularDiasRetraso($fecha_vencimiento, $hoy);
                                                $info_dias = $dias . ' día(s) de retraso';
                                            } else {
                                                $diferencia = $hoy->diff($fecha_vencimiento);
                                                $info_dias = $diferencia->days . ' día(s) restantes';
                                            }
                                        }
                                    ?>
                                        <tr class="<?php echo $vencido ? 'table-danger' : ''; ?>">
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
                                                <span class="badge bg-<?php echo $row['tipo'] == 'sala' ? 'secondary' : 'primary'; ?>">
                                                    <?php echo $row['tipo'] == 'sala' ? 'Sala' : 'Normal'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $fecha_retiro = new DateTime($row['fecha_retiro']);
                                                echo $fecha_retiro->format('d/m/Y H:i');
                                                ?>
                                            </td>
                                            <td>
                                                <?php echo $fecha_vencimiento->format('d/m/Y H:i'); ?>
                                                <?php if ($row['estado'] == 'activo'): ?>
                                                    <br>
                                                    <small class="<?php echo $vencido ? 'text-danger fw-bold' : 'text-muted'; ?>">
                                                        <?php echo $info_dias; ?>
                                                    </small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($vencido): ?>
                                                    <span class="badge bg-danger badge-vencido">VENCIDO</span>
                                                <?php elseif ($row['estado'] == 'activo'): ?>
                                                    <span class="badge bg-warning text-dark">Activo</span>
                                                    <?php if ($row['renovado']): ?>
                                                        <br><small class="text-info">Renovado</small>
                                                    <?php endif; ?>
                                                <?php elseif ($row['estado'] == 'devuelto'): ?>
                                                    <span class="badge bg-success">Devuelto</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($row['estado'] == 'activo'): ?>
                                                    <div class="btn-group btn-group-sm" role="group">
                                                        <a href="devolver.php?id=<?php echo $row['id_prestamo']; ?>"
                                                            class="btn btn-success"
                                                            title="Devolver">
                                                            <i class="bi bi-box-arrow-in-down"></i>
                                                        </a>
                                                        <?php if (!$row['renovado'] && !$vencido): ?>
                                                            <button type="button"
                                                                class="btn btn-info"
                                                                onclick="confirmarRenovar(<?php echo $row['id_prestamo']; ?>)"
                                                                title="Renovar">
                                                                <i class="bi bi-arrow-repeat"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                        <a href="ver.php?id=<?php echo $row['id_prestamo']; ?>"
                                                            class="btn btn-secondary"
                                                            title="Ver detalles">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <a href="ver.php?id=<?php echo $row['id_prestamo']; ?>"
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
                                            <td colspan="9" class="text-center text-muted">
                                                No hay préstamos que mostrar para este filtro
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