<?php
// dashboard/usuarios/ver.php

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Usuario.php';

// Verificar sesión y permisos (solo administrador)
verificarSesion();
verificarRol(['administrador']);

// Verificar que se recibió el ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

$id_usuario = $_GET['id'];

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);

// Obtener datos del usuario
$datos = $usuario->obtenerPorId($id_usuario);

if (!$datos) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ver Usuario - Biblioteca</title>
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
                    <h1 class="h2">Detalles del Usuario</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="editar.php?id=<?php echo $id_usuario; ?>" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Editar
                            </a>
                            <a href="cambiar_password.php?id=<?php echo $id_usuario; ?>" class="btn btn-primary">
                                <i class="bi bi-key"></i> Cambiar Contraseña
                            </a>
                        </div>
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <!-- Información del Usuario -->
                        <div class="card mb-3">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-person-badge"></i> Información del Usuario</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="fw-bold">Nombre de Usuario:</label>
                                        <p><?php echo htmlspecialchars($datos['nombre_usuario']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="fw-bold">Rol:</label>
                                        <p>
                                            <?php
                                            $badge_class = 'secondary';
                                            switch ($datos['rol']) {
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
                                                <?php echo ucfirst($datos['rol']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="fw-bold">Estado:</label>
                                        <p>
                                            <?php if ($datos['activo']): ?>
                                                <span class="badge bg-success">Activo</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Inactivo</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="fw-bold">Fecha de Creación:</label>
                                        <p>
                                            <?php
                                            $fecha = new DateTime($datos['fecha_creacion']);
                                            echo $fecha->format('d/m/Y H:i');
                                            ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Información del Socio Vinculado (si aplica) -->
                        <?php if ($datos['rol'] == 'socio' && $datos['id_socio']): ?>
                            <div class="card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="mb-0"><i class="bi bi-person"></i> Socio Vinculado</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="fw-bold">DNI:</label>
                                            <p><?php echo htmlspecialchars($datos['dni']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="fw-bold">Apellido y Nombres:</label>
                                            <p><?php echo htmlspecialchars($datos['apellido'] . ', ' . $datos['nombres']); ?></p>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-md-6">
                                            <label class="fw-bold">Correo:</label>
                                            <p><?php echo htmlspecialchars($datos['correo']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="fw-bold">Teléfono:</label>
                                            <p><?php echo htmlspecialchars($datos['telefono']); ?></p>
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <a href="../socios/ver.php?id=<?php echo $datos['id_socio']; ?>"
                                            class="btn btn-sm btn-outline-info">
                                            <i class="bi bi-eye"></i> Ver ficha completa del socio
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>

                    <div class="col-md-4">
                        <!-- Acciones -->
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-gear"></i> Acciones</h6>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <a href="editar.php?id=<?php echo $id_usuario; ?>"
                                        class="btn btn-warning">
                                        <i class="bi bi-pencil"></i> Editar Usuario
                                    </a>

                                    <a href="cambiar_password.php?id=<?php echo $id_usuario; ?>"
                                        class="btn btn-primary">
                                        <i class="bi bi-key"></i> Cambiar Contraseña
                                    </a>

                                    <?php if ($datos['activo']): ?>
                                        <button type="button"
                                            class="btn btn-danger"
                                            onclick="confirmarBaja()">
                                            <i class="bi bi-trash"></i> Dar de Baja
                                        </button>
                                    <?php else: ?>
                                        <button type="button"
                                            class="btn btn-success"
                                            onclick="confirmarReactivacion()">
                                            <i class="bi bi-arrow-counterclockwise"></i> Reactivar Usuario
                                        </button>
                                    <?php endif; ?>

                                    <a href="listado.php" class="btn btn-secondary">
                                        <i class="bi bi-arrow-left"></i> Volver al Listado
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Información adicional -->
                        <div class="card mt-3 bg-light">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Información</h6>
                            </div>
                            <div class="card-body">
                                <p class="small text-muted mb-2">
                                    <strong>Permisos del rol "<?php echo ucfirst($datos['rol']); ?>":</strong>
                                </p>
                                <ul class="small text-muted mb-0">
                                    <?php if ($datos['rol'] == 'administrador'): ?>
                                        <li>Acceso total al sistema</li>
                                        <li>Gestión de usuarios</li>
                                        <li>Gestión de socios, libros, préstamos y reservas</li>
                                        <li>Generación de informes</li>
                                    <?php elseif ($datos['rol'] == 'operador'): ?>
                                        <li>Gestión de socios, libros, préstamos y reservas</li>
                                        <li>Generación de informes</li>
                                        <li>Sin acceso a gestión de usuarios</li>
                                    <?php else: ?>
                                        <li>Ver su perfil personal</li>
                                        <li>Consultar sus préstamos</li>
                                        <li>Consultar sus reservas</li>
                                    <?php endif; ?>
                                </ul>
                            </div>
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
                <form method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="baja">
                        <input type="hidden" name="id_usuario" value="<?php echo $id_usuario; ?>">

                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i>
                            ¿Está seguro que desea dar de baja al usuario <strong><?php echo htmlspecialchars($datos['nombre_usuario']); ?></strong>?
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
                <form method="POST" action="procesar.php">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="reactivar">
                        <input type="hidden" name="id_usuario" value="<?php echo $id_usuario; ?>">

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            ¿Está seguro que desea reactivar al usuario <strong><?php echo htmlspecialchars($datos['nombre_usuario']); ?></strong>?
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
        function confirmarBaja() {
            var modal = new bootstrap.Modal(document.getElementById('modalBaja'));
            modal.show();
        }

        function confirmarReactivacion() {
            var modal = new bootstrap.Modal(document.getElementById('modalReactivar'));
            modal.show();
        }
    </script>
</body>

</html>