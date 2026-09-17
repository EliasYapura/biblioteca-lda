<?php
// dashboard/usuarios/cambiar_password.php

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
    <title>Cambiar Contraseña - Biblioteca</title>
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
                    <h1 class="h2">Cambiar Contraseña</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="ver.php?id=<?php echo $id_usuario; ?>" class="btn btn-info me-2">
                            <i class="bi bi-eye"></i> Ver Detalles
                        </a>
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Cambiar Contraseña del Usuario</h5>
                            </div>
                            <div class="card-body">
                                <!-- Información del usuario -->
                                <div class="alert alert-info">
                                    <i class="bi bi-person-badge"></i>
                                    <strong>Usuario:</strong> <?php echo htmlspecialchars($datos['nombre_usuario']); ?>
                                    <br>
                                    <strong>Rol:</strong>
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
                                </div>

                                <form method="POST" action="procesar.php" id="formPassword">
                                    <input type="hidden" name="accion" value="cambiar_password">
                                    <input type="hidden" name="id_usuario" value="<?php echo $id_usuario; ?>">

                                    <!-- Nueva contraseña -->
                                    <div class="mb-3">
                                        <label for="nueva_password" class="form-label">
                                            Nueva Contraseña <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password"
                                                class="form-control"
                                                id="nueva_password"
                                                name="nueva_password"
                                                required
                                                minlength="6"
                                                placeholder="Mínimo 6 caracteres">
                                            <button class="btn btn-outline-secondary"
                                                type="button"
                                                id="togglePassword1">
                                                <i class="bi bi-eye" id="eyeIcon1"></i>
                                            </button>
                                        </div>
                                        <div class="form-text">
                                            La contraseña debe tener al menos 6 caracteres.
                                        </div>
                                    </div>

                                    <!-- Confirmar nueva contraseña -->
                                    <div class="mb-3">
                                        <label for="confirmar_password" class="form-label">
                                            Confirmar Nueva Contraseña <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="password"
                                                class="form-control"
                                                id="confirmar_password"
                                                name="confirmar_password"
                                                required
                                                minlength="6"
                                                placeholder="Repita la contraseña">
                                            <button class="btn btn-outline-secondary"
                                                type="button"
                                                id="togglePassword2">
                                                <i class="bi bi-eye" id="eyeIcon2"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        <strong>Importante:</strong> El usuario deberá usar la nueva contraseña
                                        en su próximo inicio de sesión.
                                    </div>

                                    <hr>

                                    <!-- Botones -->
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="listado.php" class="btn btn-secondary">
                                            <i class="bi bi-x-circle"></i> Cancelar
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-key"></i> Cambiar Contraseña
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-shield-check"></i> Seguridad</h6>
                            </div>
                            <div class="card-body">
                                <h6>Recomendaciones</h6>
                                <ul class="small text-muted">
                                    <li>Use contraseñas de al menos 8 caracteres</li>
                                    <li>Combine letras mayúsculas y minúsculas</li>
                                    <li>Incluya números y caracteres especiales</li>
                                    <li>No use información personal obvia</li>
                                    <li>No reutilice contraseñas de otros sitios</li>
                                </ul>

                                <hr>

                                <h6>Información del Usuario</h6>
                                <p class="small text-muted mb-1">
                                    <strong>Creado:</strong><br>
                                    <?php
                                    $fecha = new DateTime($datos['fecha_creacion']);
                                    echo $fecha->format('d/m/Y H:i');
                                    ?>
                                </p>
                                <p class="small text-muted mb-0">
                                    <strong>Estado:</strong><br>
                                    <?php if ($datos['activo']): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validar que las contraseñas coincidan
        document.getElementById('formPassword').addEventListener('submit', function(e) {
            const password = document.getElementById('nueva_password').value;
            const confirm = document.getElementById('confirmar_password').value;

            if (password !== confirm) {
                e.preventDefault();
                alert('Las contraseñas no coinciden. Por favor, verifique.');
                document.getElementById('confirmar_password').focus();
                return false;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('La contraseña debe tener al menos 6 caracteres.');
                document.getElementById('nueva_password').focus();
                return false;
            }
        });

        // Toggle para mostrar/ocultar contraseña 1
        document.getElementById('togglePassword1').addEventListener('click', function() {
            const passwordInput = document.getElementById('nueva_password');
            const icon = document.getElementById('eyeIcon1');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });

        // Toggle para mostrar/ocultar contraseña 2
        document.getElementById('togglePassword2').addEventListener('click', function() {
            const passwordInput = document.getElementById('confirmar_password');
            const icon = document.getElementById('eyeIcon2');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    </script>
</body>

</html>