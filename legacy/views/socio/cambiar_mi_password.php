<?php
session_start();
require_once '../../utils/auth.php';

// Verificar sesión y que sea SOLO socio
verificarSesion();
verificarRol(['socio']);

// Mensajes
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'password_actual':
            $mensaje = 'La contraseña actual es incorrecta';
            $tipo_mensaje = 'danger';
            break;
        case 'password_no_coincide':
            $mensaje = 'Las contraseñas nuevas no coinciden';
            $tipo_mensaje = 'danger';
            break;
        case 'password_corta':
            $mensaje = 'La contraseña debe tener al menos 6 caracteres';
            $tipo_mensaje = 'danger';
            break;
        case 'sistema':
            $mensaje = 'Error al cambiar la contraseña. Intente nuevamente';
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
    <title>Cambiar Contraseña - Biblioteca</title>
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
                    <h1 class="h2">Cambiar Contraseña</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="mi_perfil.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver al Perfil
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

                <div class="row justify-content-center">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-key"></i> Cambiar mi Contraseña</h5>
                            </div>
                            <div class="card-body">
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle"></i>
                                    <strong>Importante:</strong> La contraseña debe tener al menos 6 caracteres.
                                </div>

                                <form method="POST" action="procesar_socio.php" id="formCambiarPassword">
                                    <input type="hidden" name="accion" value="cambiar_password">

                                    <div class="mb-3">
                                        <label for="password_actual" class="form-label">
                                            Contraseña Actual *
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-lock"></i>
                                            </span>
                                            <input type="password"
                                                class="form-control"
                                                id="password_actual"
                                                name="password_actual"
                                                required
                                                minlength="6"
                                                placeholder="Ingrese su contraseña actual">
                                            <button class="btn btn-outline-secondary"
                                                type="button"
                                                onclick="togglePassword('password_actual')">
                                                <i class="bi bi-eye" id="icon_password_actual"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <hr>

                                    <div class="mb-3">
                                        <label for="password_nueva" class="form-label">
                                            Nueva Contraseña *
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-lock-fill"></i>
                                            </span>
                                            <input type="password"
                                                class="form-control"
                                                id="password_nueva"
                                                name="password_nueva"
                                                required
                                                minlength="6"
                                                placeholder="Ingrese nueva contraseña">
                                            <button class="btn btn-outline-secondary"
                                                type="button"
                                                onclick="togglePassword('password_nueva')">
                                                <i class="bi bi-eye" id="icon_password_nueva"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">Mínimo 6 caracteres</small>
                                    </div>

                                    <div class="mb-4">
                                        <label for="password_confirmar" class="form-label">
                                            Confirmar Nueva Contraseña *
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text">
                                                <i class="bi bi-lock-fill"></i>
                                            </span>
                                            <input type="password"
                                                class="form-control"
                                                id="password_confirmar"
                                                name="password_confirmar"
                                                required
                                                minlength="6"
                                                placeholder="Confirme la nueva contraseña">
                                            <button class="btn btn-outline-secondary"
                                                type="button"
                                                onclick="togglePassword('password_confirmar')">
                                                <i class="bi bi-eye" id="icon_password_confirmar"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="bi bi-check-circle"></i> Cambiar Contraseña
                                        </button>
                                        <a href="mi_perfil.php" class="btn btn-secondary">
                                            Cancelar
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validar que las contraseñas coincidan antes de enviar
        document.getElementById('formCambiarPassword').addEventListener('submit', function(e) {
            const nueva = document.getElementById('password_nueva').value;
            const confirmar = document.getElementById('password_confirmar').value;

            if (nueva !== confirmar) {
                e.preventDefault();
                alert('Las contraseñas nuevas no coinciden');
                return false;
            }

            if (nueva.length < 6) {
                e.preventDefault();
                alert('La contraseña debe tener al menos 6 caracteres');
                return false;
            }

            return true;
        });

        // Toggle mostrar/ocultar contraseña
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById('icon_' + fieldId);

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        }
    </script>
</body>

</html>