<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Libro.php';
require_once '../../models/Ejemplar.php';

// Verificar sesión y permisos (solo admin y operador)
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$libro = new Libro($db);
$ejemplar = new Ejemplar($db);

// Obtener filtro de búsqueda si existe
$filtro = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Obtener listado de libros
$resultado = $libro->listar($filtro);

// Mensajes de éxito o error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'creado':
            $mensaje = 'Libro registrado correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'actualizado':
            $mensaje = 'Libro actualizado correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'cantidad_actualizada':
            $mensaje = 'Cantidad de ejemplares actualizada correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'eliminado':
            $mensaje = 'Libro dado de baja correctamente';
            $tipo_mensaje = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'ejemplares_prestados':
            $mensaje = 'No se puede dar de baja: el libro tiene ejemplares prestados o reservados';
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
    <title>Listado de Libros - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Gestión de Libros</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="nuevo.php" class="btn btn-primary">
                            <i class="bi bi-book"></i> Nuevo Libro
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

                <!-- Formulario de búsqueda -->
                <div class="card mb-3">
                    <div class="card-body">
                        <form method="GET" action="" class="row g-3">
                            <div class="col-md-10">
                                <input type="text"
                                    name="buscar"
                                    class="form-control"
                                    placeholder="Buscar por ISBN, título o autor..."
                                    value="<?php echo htmlspecialchars($filtro); ?>">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="bi bi-search"></i> Buscar
                                </button>
                            </div>
                        </form>
                        <?php if ($filtro): ?>
                            <div class="mt-2">
                                <a href="listado.php" class="btn btn-sm btn-secondary">
                                    <i class="bi bi-x-circle"></i> Limpiar búsqueda
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Tabla de libros -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Listado de Libros</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>ISBN</th>
                                        <th>Título</th>
                                        <th>Autor</th>
                                        <th>Editorial</th>
                                        <th>Disciplina</th>
                                        <th>Ejemplares</th>
                                        <th>Disponibles</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $contador = 0;
                                    while ($row = $resultado->fetch(PDO::FETCH_ASSOC)):
                                        $contador++;
                                        // Obtener cantidad de ejemplares disponibles
                                        $disponibles = $libro->obtenerEjemplaresDisponibles($row['id_libro']);
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['isbn']); ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['titulo']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($row['edicion']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['autor']); ?></td>
                                            <td><?php echo htmlspecialchars($row['editorial']); ?></td>
                                            <td>
                                                <span class="badge bg-info">
                                                    <?php echo htmlspecialchars($row['disciplina']); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary">
                                                    <?php echo $row['cantidad_ejemplares']; ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-<?php echo $disponibles > 0 ? 'success' : 'danger'; ?>">
                                                    <?php echo $disponibles; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="ver.php?id=<?php echo $row['id_libro']; ?>"
                                                        class="btn btn-info"
                                                        title="Ver detalles">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="ejemplares.php?id=<?php echo $row['id_libro']; ?>"
                                                        class="btn btn-secondary"
                                                        title="Gestionar ejemplares">
                                                        <i class="bi bi-stack"></i>
                                                    </a>
                                                    <a href="editar.php?id=<?php echo $row['id_libro']; ?>"
                                                        class="btn btn-warning"
                                                        title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <button type="button"
                                                        class="btn btn-danger"
                                                        onclick="confirmarBaja(<?php echo $row['id_libro']; ?>, '<?php echo htmlspecialchars($row['titulo']); ?>')"
                                                        title="Dar de baja">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>

                                    <?php if ($contador == 0): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted">
                                                <?php if ($filtro): ?>
                                                    No se encontraron libros con el criterio de búsqueda "<?php echo htmlspecialchars($filtro); ?>"
                                                <?php else: ?>
                                                    No hay libros registrados
                                                <?php endif; ?>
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

    <!-- Modal para confirmar baja -->
    <div class="modal fade" id="modalBaja" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Confirmar Baja de Libro</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formBaja" method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="baja">
                        <input type="hidden" name="id_libro" id="id_libro_baja">

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            ¿Está seguro que desea dar de baja el libro <strong id="titulo_libro_baja"></strong>?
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
        function confirmarBaja(id, titulo) {
            // Establecer valores en el modal
            document.getElementById('id_libro_baja').value = id;
            document.getElementById('titulo_libro_baja').textContent = titulo;
            document.getElementById('motivo_baja').value = '';

            // Mostrar modal
            var modal = new bootstrap.Modal(document.getElementById('modalBaja'));
            modal.show();
        }
    </script>
</body>

</html>