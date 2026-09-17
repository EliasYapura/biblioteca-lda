<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Socio.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Verificar que se recibió el ID
if (!isset($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

// Validar que el ID sea un número entero
$id_socio = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$id_socio) {
    header("Location: listado.php?error=sistema");
    exit();
}

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$socio = new Socio($db);

// Obtener datos del socio
$datos = $socio->obtenerPorId($id_socio);

// Verificar que el socio existe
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
    <title>Ver Socio - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .info-label {
            font-weight: 600;
            color: #6c757d;
            margin-bottom: 5px;
        }

        .info-value {
            font-size: 1.1rem;
            margin-bottom: 20px;
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }

        .imagen-dni {
            max-width: 100%;
            height: auto;
            border: 2px solid #dee2e6;
            border-radius: 8px;
            padding: 10px;
            background-color: #fff;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .seccion-titulo {
            border-left: 4px solid #0d6efd;
            padding-left: 15px;
            margin-top: 30px;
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
                    <h1 class="h2">Detalles del Socio</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="editar.php?id=<?php echo $datos['id_socio']; ?>" class="btn btn-warning">
                                <i class="bi bi-pencil"></i> Editar
                            </a>
                        </div>
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <!-- Estado del socio -->
                <div class="alert <?php echo $datos['sancionado'] ? 'alert-danger' : 'alert-success'; ?> d-flex align-items-center" role="alert">
                    <i class="bi bi-<?php echo $datos['sancionado'] ? 'exclamation-triangle' : 'check-circle'; ?> me-2" style="font-size: 1.5rem;"></i>
                    <div>
                        <strong>Estado:</strong>
                        <?php if ($datos['sancionado']): ?>
                            Socio SANCIONADO - No puede realizar préstamos ni reservas
                        <?php else: ?>
                            Socio activo y habilitado para realizar operaciones
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Datos Personales -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-person-circle me-2"></i>Datos Personales</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">Apellido</div>
                                <div class="info-value"><?php echo htmlspecialchars($datos['apellido']); ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Nombres</div>
                                <div class="info-value"><?php echo htmlspecialchars($datos['nombres']); ?></div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">DNI</div>
                                <div class="info-value">
                                    <i class="bi bi-credit-card me-2"></i>
                                    <?php echo htmlspecialchars($datos['dni']); ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Teléfono</div>
                                <div class="info-value">
                                    <i class="bi bi-telephone me-2"></i>
                                    <?php echo htmlspecialchars($datos['telefono']); ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Correo Electrónico</div>
                                <div class="info-value">
                                    <i class="bi bi-envelope me-2"></i>
                                    <?php echo htmlspecialchars($datos['correo']); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Domicilio -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-house me-2"></i>Domicilio</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="info-label">Dirección</div>
                                <div class="info-value">
                                    <i class="bi bi-geo-alt me-2"></i>
                                    <?php echo htmlspecialchars($datos['domicilio']); ?>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-label">Localidad</div>
                                <div class="info-value"><?php echo htmlspecialchars($datos['localidad']); ?></div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-label">Provincia</div>
                                <div class="info-value"><?php echo htmlspecialchars($datos['provincia']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tipo de Socio -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-person-badge me-2"></i>Información Académica</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">Tipo de Socio</div>
                                <div class="info-value">
                                    <span class="badge bg-<?php echo $datos['tipo'] == 'alumno' ? 'primary' : 'success'; ?>" style="font-size: 1rem;">
                                        <i class="bi bi-<?php echo $datos['tipo'] == 'alumno' ? 'book' : 'mortarboard'; ?> me-1"></i>
                                        <?php echo ucfirst($datos['tipo']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="info-label">
                                    <?php echo $datos['tipo'] == 'alumno' ? 'Carreras' : 'Materias a cargo'; ?>
                                </div>
                                <div class="info-value">
                                    <?php echo nl2br(htmlspecialchars($datos['carreras_o_materias'])); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Imágenes del DNI -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-card-image me-2"></i>Imágenes del DNI</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 text-center">
                                <div class="info-label">DNI Frente</div>
                                <?php if (!empty($datos['dni_frente_imagen'])): ?>
                                    <a href="../../uploads/dni/<?php echo htmlspecialchars($datos['dni_frente_imagen']); ?>" target="_blank">
                                        <img src="../../uploads/dni/<?php echo htmlspecialchars($datos['dni_frente_imagen']); ?>"
                                            alt="DNI Frente"
                                            class="imagen-dni">
                                    </a>
                                    <p class="text-muted small mt-2">
                                        <i class="bi bi-zoom-in"></i> Haga clic para ver en tamaño completo
                                    </p>
                                <?php else: ?>
                                    <div class="alert alert-secondary">
                                        <i class="bi bi-image"></i> Sin imagen
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 text-center">
                                <div class="info-label">DNI Dorso</div>
                                <?php if (!empty($datos['dni_dorso_imagen'])): ?>
                                    <a href="../../uploads/dni/<?php echo htmlspecialchars($datos['dni_dorso_imagen']); ?>" target="_blank">
                                        <img src="../../uploads/dni/<?php echo htmlspecialchars($datos['dni_dorso_imagen']); ?>"
                                            alt="DNI Dorso"
                                            class="imagen-dni">
                                    </a>
                                    <p class="text-muted small mt-2">
                                        <i class="bi bi-zoom-in"></i> Haga clic para ver en tamaño completo
                                    </p>
                                <?php else: ?>
                                    <div class="alert alert-secondary">
                                        <i class="bi bi-image"></i> Sin imagen
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Información del Sistema -->
                <div class="card mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="info-label">ID de Socio</div>
                                <div class="info-value">
                                    <code>#<?php echo $datos['id_socio']; ?></code>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Fecha de Alta</div>
                                <div class="info-value">
                                    <i class="bi bi-calendar-check me-2"></i>
                                    <?php
                                    $fecha = new DateTime($datos['fecha_alta']);
                                    echo $fecha->format('d/m/Y H:i');
                                    ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="info-label">Estado en Sistema</div>
                                <div class="info-value">
                                    <span class="badge bg-<?php echo $datos['activo'] ? 'success' : 'danger'; ?>" style="font-size: 0.9rem;">
                                        <?php echo $datos['activo'] ? 'ACTIVO' : 'INACTIVO'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de acción -->
                <div class="d-flex gap-2 mb-4">
                    <a href="editar.php?id=<?php echo $datos['id_socio']; ?>" class="btn btn-warning">
                        <i class="bi bi-pencil"></i> Editar Socio
                    </a>
                    <a href="listado.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Volver al Listado
                    </a>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>