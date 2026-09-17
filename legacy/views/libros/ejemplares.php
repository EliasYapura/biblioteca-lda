<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Libro.php';
require_once '../../models/Ejemplar.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Verificar que se recibió el ID del libro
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
$datos_libro = $libro->obtenerPorId($id_libro);

// Verificar que el libro existe
if (!$datos_libro) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}

// Obtener ejemplares del libro
$resultado = $ejemplar->listarPorLibro($id_libro);

// Obtener estadísticas de ejemplares por estado
$estadisticas = $ejemplar->contarPorEstado($id_libro);
$stats = [];
foreach ($estadisticas as $stat) {
    $stats[$stat['estado']] = $stat['cantidad'];
}

// Mensajes de éxito o error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'creado':
            $mensaje = 'Ejemplar creado correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'actualizado':
            $mensaje = 'Ejemplar actualizado correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'eliminado':
            $mensaje = 'Ejemplar dado de baja correctamente';
            $tipo_mensaje = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'prestado':
            $mensaje = 'No se puede dar de baja: el ejemplar está prestado';
            $tipo_mensaje = 'danger';
            break;
        case 'codigo_duplicado':
            $mensaje = 'El código de ejemplar ya existe';
            $tipo_mensaje = 'danger';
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
    <title>Gestión de Ejemplares - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .estado-badge {
            font-size: 0.85rem;
        }

        .info-libro {
            background-color: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 15px;
            margin-bottom: 20px;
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
                    <h1 class="h2">Gestión de Ejemplares</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                            <i class="bi bi-plus-circle"></i> Nuevo Ejemplar
                        </button>
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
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

                <!-- Información del Libro -->
                <div class="info-libro">
                    <div class="row">
                        <div class="col-md-8">
                            <h5 class="mb-1"><i class="bi bi-book"></i> <?php echo htmlspecialchars($datos_libro['titulo']); ?></h5>
                            <p class="mb-0">
                                <strong>Autor:</strong> <?php echo htmlspecialchars($datos_libro['autor']); ?> |
                                <strong>ISBN:</strong> <?php echo htmlspecialchars($datos_libro['isbn']); ?> |
                                <strong>Editorial:</strong> <?php echo htmlspecialchars($datos_libro['editorial']); ?>
                            </p>
                        </div>
                        <div class="col-md-4 text-end">
                            <h3 class="mb-0"><?php echo $datos_libro['cantidad_ejemplares']; ?></h3>
                            <small class="text-muted">Ejemplares totales</small>
                        </div>
                    </div>
                </div>

                <!-- Estadísticas por estado -->
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <h6 class="card-title">Disponibles</h6>
                                <h2 class="mb-0"><?php echo isset($stats['disponible']) ? $stats['disponible'] : 0; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <h6 class="card-title">Prestados</h6>
                                <h2 class="mb-0"><?php echo isset($stats['prestado']) ? $stats['prestado'] : 0; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <h6 class="card-title">Reservados</h6>
                                <h2 class="mb-0"><?php echo isset($stats['reservado']) ? $stats['reservado'] : 0; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-secondary">
                            <div class="card-body">
                                <h6 class="card-title">En Sala</h6>
                                <h2 class="mb-0"><?php echo isset($stats['en_sala']) ? $stats['en_sala'] : 0; ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de ejemplares -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Listado de Ejemplares</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Estado</th>
                                        <th>Observación</th>
                                        <th>Fecha Alta</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $contador = 0;
                                    while ($row = $resultado->fetch(PDO::FETCH_ASSOC)):
                                        $contador++;

                                        // Definir color del badge según estado
                                        $badge_class = '';
                                        switch ($row['estado']) {
                                            case 'disponible':
                                                $badge_class = 'bg-success';
                                                break;
                                            case 'prestado':
                                                $badge_class = 'bg-warning text-dark';
                                                break;
                                            case 'reservado':
                                                $badge_class = 'bg-info';
                                                break;
                                            case 'en_sala':
                                                $badge_class = 'bg-secondary';
                                                break;
                                            case 'baja':
                                                $badge_class = 'bg-danger';
                                                break;
                                        }
                                    ?>
                                        <tr>
                                            <td><code><?php echo htmlspecialchars($row['codigo_ejemplar']); ?></code></td>
                                            <td>
                                                <span class="badge estado-badge <?php echo $badge_class; ?>">
                                                    <?php echo ucfirst($row['estado']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['observacion']); ?></td>
                                            <td>
                                                <?php
                                                $fecha = new DateTime($row['fecha_alta']);
                                                echo $fecha->format('d/m/Y');
                                                ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button"
                                                        class="btn btn-warning"
                                                        onclick="editarEjemplar(<?php echo $row['id_ejemplar']; ?>, '<?php echo htmlspecialchars($row['codigo_ejemplar']); ?>', '<?php echo htmlspecialchars($row['observacion']); ?>')"
                                                        title="Editar observación">
                                                        <i class="bi bi-pencil"></i>
                                                    </button>
                                                    <?php if ($row['estado'] == 'disponible'): ?>
                                                        <button type="button"
                                                            class="btn btn-danger"
                                                            onclick="confirmarBaja(<?php echo $row['id_ejemplar']; ?>, '<?php echo htmlspecialchars($row['codigo_ejemplar']); ?>')"
                                                            title="Dar de baja">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button"
                                                            class="btn btn-secondary"
                                                            disabled
                                                            title="No se puede dar de baja (no disponible)">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>

                                    <?php if ($contador == 0): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted">
                                                No hay ejemplares registrados para este libro.
                                                <br>
                                                <button type="button" class="btn btn-primary btn-sm mt-2" data-bs-toggle="modal" data-bs-target="#modalNuevo">
                                                    <i class="bi bi-plus-circle"></i> Crear primer ejemplar
                                                </button>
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

    <!-- Modal Nuevo Ejemplar -->
    <div class="modal fade" id="modalNuevo" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">Nuevo Ejemplar</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="procesar_ejemplar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="crear">
                        <input type="hidden" name="id_libro" value="<?php echo $id_libro; ?>">

                        <div class="mb-3">
                            <label for="codigo_ejemplar" class="form-label">Código del Ejemplar *</label>
                            <input type="text"
                                class="form-control"
                                id="codigo_ejemplar"
                                name="codigo_ejemplar"
                                required
                                maxlength="50"
                                placeholder="Ej: <?php echo $datos_libro['isbn']; ?>-001">
                            <small class="text-muted">Código único para identificar este ejemplar</small>
                        </div>

                        <div class="mb-3">
                            <label for="observacion" class="form-label">Observación *</label>
                            <textarea class="form-control"
                                id="observacion"
                                name="observacion"
                                rows="3"
                                required
                                placeholder="Ej: Buen estado, tapa dura, sin rayones..."></textarea>
                            <small class="text-muted">Describa el estado físico del ejemplar</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear Ejemplar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Editar Ejemplar -->
    <div class="modal fade" id="modalEditar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title">Editar Ejemplar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="procesar_ejemplar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="editar">
                        <input type="hidden" name="id_libro" value="<?php echo $id_libro; ?>">
                        <input type="hidden" name="id_ejemplar" id="id_ejemplar_editar">

                        <div class="mb-3">
                            <label class="form-label">Código del Ejemplar</label>
                            <input type="text"
                                class="form-control"
                                id="codigo_ejemplar_editar"
                                readonly
                                disabled>
                            <small class="text-muted">El código no se puede modificar</small>
                        </div>

                        <div class="mb-3">
                            <label for="observacion_editar" class="form-label">Observación *</label>
                            <textarea class="form-control"
                                id="observacion_editar"
                                name="observacion"
                                rows="3"
                                required></textarea>
                            <small class="text-muted">Actualice el estado físico del ejemplar</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Confirmar Baja -->
    <div class="modal fade" id="modalBaja" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirmar Baja de Ejemplar</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="procesar_ejemplar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="baja">
                        <input type="hidden" name="id_libro" value="<?php echo $id_libro; ?>">
                        <input type="hidden" name="id_ejemplar" id="id_ejemplar_baja">

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            ¿Está seguro que desea dar de baja el ejemplar <strong id="codigo_ejemplar_baja"></strong>?
                        </div>

                        <div class="mb-3">
                            <label for="motivo_baja" class="form-label">Motivo de la baja *</label>
                            <textarea class="form-control"
                                id="motivo_baja"
                                name="motivo"
                                rows="3"
                                required
                                placeholder="Indique el motivo de la baja..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Confirmar Baja</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editarEjemplar(id, codigo, observacion) {
            document.getElementById('id_ejemplar_editar').value = id;
            document.getElementById('codigo_ejemplar_editar').value = codigo;
            document.getElementById('observacion_editar').value = observacion;

            var modal = new bootstrap.Modal(document.getElementById('modalEditar'));
            modal.show();
        }

        function confirmarBaja(id, codigo) {
            document.getElementById('id_ejemplar_baja').value = id;
            document.getElementById('codigo_ejemplar_baja').textContent = codigo;
            document.getElementById('motivo_baja').value = '';

            var modal = new bootstrap.Modal(document.getElementById('modalBaja'));
            modal.show();
        }
    </script>
</body>

</html>