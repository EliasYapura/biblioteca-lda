<?php
// dashboard/usuarios/listado.php

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Usuario.php';

// Verificar sesión y permisos (solo administrador)
verificarSesion();
verificarRol(['administrador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);

// Obtener filtro de búsqueda si existe
$filtro = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Obtener listado de usuarios
$resultado = $usuario->listar($filtro);

// Mensajes de éxito o error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'creado':
            $mensaje = 'Usuario creado correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'actualizado':
            $mensaje = 'Usuario actualizado correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'password':
            $mensaje = 'Contraseña actualizada correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'baja':
            $mensaje = 'Usuario dado de baja correctamente';
            $tipo_mensaje = 'success';
            break;
        case 'reactivado':
            $mensaje = 'Usuario reactivado correctamente';
            $tipo_mensaje = 'success';
            break;
    }
}

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'usuario_existe':
            $mensaje = 'El nombre de usuario ya existe';
            $tipo_mensaje = 'danger';
            break;
        case 'socio_tiene_usuario':
            $mensaje = 'El socio seleccionado ya tiene un usuario asignado';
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
    <title>Gestión de Usuarios - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Incluir sidebar -->
            <?php include '../includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Gestión de Usuarios</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="nuevo.php" class="btn btn-primary">
                            <i class="bi bi-person-plus"></i> Nuevo Usuario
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
                                    placeholder="Buscar por nombre de usuario, DNI, apellido o nombres..."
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

                <!-- Tabla de usuarios -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Listado de Usuarios</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Usuario</th>
                                        <th>Rol</th>
                                        <th>Socio Vinculado</th>
                                        <th>Estado</th>
                                        <th>Fecha Creación</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $contador = 0;
                                    while ($row = $resultado->fetch(PDO::FETCH_ASSOC)):
                                        $contador++;
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($row['nombre_usuario']); ?></strong>
                                            </td>
                                            <td>
                                                <?php
                                                $badge_class = 'secondary';
                                                switch ($row['rol']) {
                                                    case 'administrador':
                                                        $badge_class = 'danger';
                                                        break;
                                                    case 'operador':
                                                        $badge_class = 'warning';
                                                        break;
                                                    case 'socio':
                                                        $badge_class = 'info';
                                                        break;
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $badge_class; ?>">
                                                    <?php echo ucfirst($row['rol']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                if ($row['rol'] == 'socio' && $row['id_socio']) {
                                                    echo htmlspecialchars($row['nombre_completo_socio']);
                                                    echo '<br><small class="text-muted">DNI: ' . htmlspecialchars($row['dni']) . '</small>';
                                                } else {
                                                    echo '<span class="text-muted">-</span>';
                                                }
                                                ?>
                                            </td>
                                            <td>
                                                <?php if ($row['activo']): ?>
                                                    <span class="badge bg-success">Activo</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Inactivo</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $fecha = new DateTime($row['fecha_creacion']);
                                                echo $fecha->format('d/m/Y H:i');
                                                ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="ver.php?id=<?php echo $row['id_usuario']; ?>"
                                                        class="btn btn-info"
                                                        title="Ver detalles">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="editar.php?id=<?php echo $row['id_usuario']; ?>"
                                                        class="btn btn-warning"
                                                        title="Editar">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="cambiar_password.php?id=<?php echo $row['id_usuario']; ?>"
                                                        class="btn btn-primary"
                                                        title="Cambiar contraseña">
                                                        <i class="bi bi-key"></i>
                                                    </a>
                                                    <?php if ($row['activo']): ?>
                                                        <button type="button"
                                                            class="btn btn-danger"
                                                            onclick="confirmarBaja(<?php echo $row['id_usuario']; ?>, '<?php echo htmlspecialchars($row['nombre_usuario']); ?>')"
                                                            title="Dar de baja">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button"
                                                            class="btn btn-success"
                                                            onclick="confirmarReactivacion(<?php echo $row['id_usuario']; ?>, '<?php echo htmlspecialchars($row['nombre_usuario']); ?>')"
                                                            title="Reactivar">
                                                            <i class="bi bi-arrow-counterclockwise"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>

                                    <?php if ($contador == 0): ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">
                                                <?php if ($filtro): ?>
                                                    No se encontraron usuarios con el criterio de búsqueda "<?php echo htmlspecialchars($filtro); ?>"
                                                <?php else: ?>
                                                    No hay usuarios registrados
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
                    <h5 class="modal-title">Confirmar Baja de Usuario</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formBaja" method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="baja">
                        <input type="hidden" name="id_usuario" id="id_usuario_baja">

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            ¿Está seguro que desea dar de baja al usuario <strong id="nombre_usuario_baja"></strong>?
                        </div>

                        <p class="text-muted">
                            El usuario no podrá iniciar sesión pero sus datos se mantendrán en el sistema.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Confirmar Baja</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal para confirmar reactivación -->
    <div class="modal fade" id="modalReactivar" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Confirmar Reactivación de Usuario</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formReactivar" method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="reactivar">
                        <input type="hidden" name="id_usuario" id="id_usuario_reactivar">

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            ¿Está seguro que desea reactivar al usuario <strong id="nombre_usuario_reactivar"></strong>?
                        </div>

                        <p class="text-muted">
                            El usuario podrá volver a iniciar sesión en el sistema.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-success">Confirmar Reactivación</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarBaja(id, nombre) {
            document.getElementById('id_usuario_baja').value = id;
            document.getElementById('nombre_usuario_baja').textContent = nombre;

            var modal = new bootstrap.Modal(document.getElementById('modalBaja'));
            modal.show();
        }

        function confirmarReactivacion(id, nombre) {
            document.getElementById('id_usuario_reactivar').value = id;
            document.getElementById('nombre_usuario_reactivar').textContent = nombre;

            var modal = new bootstrap.Modal(document.getElementById('modalReactivar'));
            modal.show();
        }
    </script>
</body>

</html>