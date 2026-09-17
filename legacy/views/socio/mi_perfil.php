<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Socio.php';

// Verificar sesión y que sea SOLO socio
verificarSesion();
verificarRol(['socio']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$socio_model = new Socio($db);

// Obtener el id_socio del usuario logueado
$id_socio = $_SESSION['id_socio'];

// Obtener datos del socio
$socio = $socio_model->obtenerPorId($id_socio);

if (!$socio) {
    header("Location: ../dashboard.php?error=socio_no_encontrado");
    exit();
}

// Mensajes
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['success'])) {
    if ($_GET['success'] == 'password') {
        $mensaje = 'Contraseña cambiada correctamente';
        $tipo_mensaje = 'success';
    }
}

if (isset($_GET['error'])) {
    if ($_GET['error'] == 'password') {
        $mensaje = 'Error al cambiar la contraseña';
        $tipo_mensaje = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil - Biblioteca</title>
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
                    <h1 class="h2">Mi Perfil</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="cambiar_mi_password.php" class="btn btn-primary">
                            <i class="bi bi-key"></i> Cambiar Contraseña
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

                <!-- Información del Socio -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card mb-4">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-person-circle"></i> Datos Personales</h5>
                            </div>
                            <div class="card-body">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="text-muted small">DNI</label>
                                        <p class="fw-bold"><?php echo htmlspecialchars($socio['dni']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-muted small">Tipo</label>
                                        <p>
                                            <span class="badge bg-<?php echo $socio['tipo'] == 'alumno' ? 'primary' : 'success'; ?>">
                                                <?php echo ucfirst($socio['tipo']); ?>
                                            </span>
                                        </p>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="text-muted small">Apellido</label>
                                        <p class="fw-bold"><?php echo htmlspecialchars($socio['apellido']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-muted small">Nombres</label>
                                        <p class="fw-bold"><?php echo htmlspecialchars($socio['nombres']); ?></p>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="text-muted small">
                                            <?php echo $socio['tipo'] == 'alumno' ? 'Carreras' : 'Materias'; ?>
                                        </label>
                                        <p><?php echo htmlspecialchars($socio['carreras_o_materias']); ?></p>
                                    </div>
                                </div>

                                <hr>

                                <div class="row mb-3">
                                    <div class="col-md-12">
                                        <label class="text-muted small">Domicilio</label>
                                        <p><?php echo htmlspecialchars($socio['domicilio']); ?></p>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="text-muted small">Localidad</label>
                                        <p><?php echo htmlspecialchars($socio['localidad']); ?></p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-muted small">Provincia</label>
                                        <p><?php echo htmlspecialchars($socio['provincia']); ?></p>
                                    </div>
                                </div>

                                <hr>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="text-muted small">Teléfono</label>
                                        <p>
                                            <i class="bi bi-telephone"></i>
                                            <?php echo htmlspecialchars($socio['telefono']); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-muted small">Correo Electrónico</label>
                                        <p>
                                            <i class="bi bi-envelope"></i>
                                            <?php echo htmlspecialchars($socio['correo']); ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="text-muted small">Estado</label>
                                        <p>
                                            <?php if ($socio['sancionado']): ?>
                                                <span class="badge bg-danger">
                                                    <i class="bi bi-exclamation-triangle"></i> Sancionado
                                                </span>
                                                <br>
                                                <small class="text-danger">No puede solicitar préstamos ni reservas</small>
                                            <?php else: ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle"></i> Activo
                                                </span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="text-muted small">Socio desde</label>
                                        <p><?php echo date('d/m/Y', strtotime($socio['fecha_alta'])); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Documentación DNI -->
                    <div class="col-md-4">
                        <div class="card mb-4">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="bi bi-card-image"></i> Documentación</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($socio['dni_frente_imagen']): ?>
                                    <div class="mb-3">
                                        <label class="text-muted small d-block mb-2">DNI - Frente</label>
                                        <img src="../../uploads/dni/<?php echo htmlspecialchars($socio['dni_frente_imagen']); ?>"
                                            class="img-fluid rounded border"
                                            alt="DNI Frente"
                                            style="cursor: pointer;"
                                            onclick="verImagen('../../uploads/dni/<?php echo htmlspecialchars($socio['dni_frente_imagen']); ?>', 'DNI - Frente')">
                                    </div>
                                <?php endif; ?>

                                <?php if ($socio['dni_dorso_imagen']): ?>
                                    <div class="mb-3">
                                        <label class="text-muted small d-block mb-2">DNI - Dorso</label>
                                        <img src="../../uploads/dni/<?php echo htmlspecialchars($socio['dni_dorso_imagen']); ?>"
                                            class="img-fluid rounded border"
                                            alt="DNI Dorso"
                                            style="cursor: pointer;"
                                            onclick="verImagen('../../uploads/dni/<?php echo htmlspecialchars($socio['dni_dorso_imagen']); ?>', 'DNI - Dorso')">
                                    </div>
                                <?php endif; ?>

                                <small class="text-muted">
                                    <i class="bi bi-info-circle"></i> Haz clic en las imágenes para ampliar
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <!-- Modal para ver imagen ampliada -->
    <div class="modal fade" id="modalImagen" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalImagenTitulo"></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img id="modalImagenSrc" src="" class="img-fluid" alt="">
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function verImagen(src, titulo) {
            document.getElementById('modalImagenSrc').src = src;
            document.getElementById('modalImagenTitulo').textContent = titulo;
            var modal = new bootstrap.Modal(document.getElementById('modalImagen'));
            modal.show();
        }
    </script>
</body>

</html>