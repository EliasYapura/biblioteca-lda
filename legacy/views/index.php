<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white text-center">
                        <h4>Sistema de Biblioteca</h4>
                        <p class="mb-0 small">Acceso al Sistema</p>
                    </div>
                    <div class="card-body">
                        <?php
                        // Mostrar mensajes de error si existen
                        if (isset($_GET['error'])) {
                            $mensaje = '';
                            switch ($_GET['error']) {
                                case 'password':
                                    $mensaje = 'Contraseña incorrecta';
                                    break;
                                case 'usuario':
                                    $mensaje = 'Usuario no encontrado o inactivo';
                                    break;
                                case 'sistema':
                                    $mensaje = 'Error del sistema. Intente nuevamente';
                                    break;
                                case 'sesion':
                                    $mensaje = 'Debe iniciar sesión para acceder';
                                    break;
                            }
                            if ($mensaje) {
                                echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
                                echo $mensaje;
                                echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                                echo '</div>';
                            }
                        }

                        // Mensaje de logout
                        if (isset($_GET['logout'])) {
                            echo '<div class="alert alert-success alert-dismissible fade show" role="alert">';
                            echo 'Sesión cerrada correctamente';
                            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                            echo '</div>';
                        }
                        ?>

                        <form action="../utils/auth.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">Usuario</label>
                                <input type="text" name="usuario" class="form-control" required autofocus>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Contraseña</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Ingresar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>