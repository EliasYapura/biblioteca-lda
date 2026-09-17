<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Prestamo.php';
require_once '../../utils/fecha_helper.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Verificar que se recibió el ID
if (!isset($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

// Validar que el ID sea un número entero
$id_prestamo = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$id_prestamo) {
    header("Location: listado.php?error=sistema");
    exit();
}

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$prestamo = new Prestamo($db);

// Obtener datos del préstamo
$datos = $prestamo->obtenerPorId($id_prestamo);

// Verificar que el préstamo existe y está activo
if (!$datos || $datos['estado'] != 'activo') {
    header("Location: listado.php?error=no_activo");
    exit();
}

// Calcular información de vencimiento
$fecha_vencimiento = new DateTime($datos['fecha_vencimiento']);
$fecha_actual = new DateTime();
$vencido = estaVencido($fecha_vencimiento, $fecha_actual);
$dias_retraso = 0;

if ($vencido) {
    $dias_retraso = calcularDiasRetraso($fecha_vencimiento, $fecha_actual);
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devolver Préstamo - Biblioteca</title>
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
                    <h1 class="h2">Devolver Préstamo</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver al listado
                        </a>
                    </div>
                </div>

                <!-- Alerta de vencimiento -->
                <?php if ($vencido): ?>
                    <div class="alert alert-danger" role="alert">
                        <h5 class="alert-heading">
                            <i class="bi bi-exclamation-triangle-fill"></i> ¡PRÉSTAMO VENCIDO!
                        </h5>
                        <p class="mb-0">
                            Este préstamo tiene <strong><?php echo $dias_retraso; ?> día(s) de retraso</strong>.
                            El socio será <strong>sancionado automáticamente</strong> al registrar la devolución y no podrá realizar nuevos préstamos ni reservas.
                        </p>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle"></i> La devolución está dentro del plazo establecido.
                    </div>
                <?php endif; ?>

                <!-- Información del Préstamo -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Información del Préstamo</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-muted">Socio</h6>
                                <p class="mb-3">
                                    <strong><?php echo htmlspecialchars($datos['apellido'] . ', ' . $datos['nombres']); ?></strong><br>
                                    DNI: <?php echo htmlspecialchars($datos['dni']); ?><br>
                                    Tel: <?php echo htmlspecialchars($datos['telefono']); ?><br>
                                    Email: <?php echo htmlspecialchars($datos['correo']); ?>
                                </p>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-muted">Libro</h6>
                                <p class="mb-3">
                                    <strong><?php echo htmlspecialchars($datos['titulo']); ?></strong><br>
                                    Autor: <?php echo htmlspecialchars($datos['autor']); ?><br>
                                    ISBN: <?php echo htmlspecialchars($datos['isbn']); ?><br>
                                    Ejemplar: <code><?php echo htmlspecialchars($datos['codigo_ejemplar']); ?></code>
                                </p>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <h6 class="text-muted">Fecha de Retiro</h6>
                                <p>
                                    <?php
                                    $fecha_retiro = new DateTime($datos['fecha_retiro']);
                                    echo formatearFechaEspanol($fecha_retiro);
                                    ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <h6 class="text-muted">Fecha de Vencimiento</h6>
                                <p class="<?php echo $vencido ? 'text-danger fw-bold' : ''; ?>">
                                    <?php echo formatearFechaEspanol($fecha_vencimiento); ?>
                                </p>
                            </div>
                            <div class="col-md-4">
                                <h6 class="text-muted">Tipo de Préstamo</h6>
                                <p>
                                    <span class="badge bg-<?php echo $datos['tipo'] == 'sala' ? 'secondary' : 'primary'; ?>">
                                        <?php echo $datos['tipo'] == 'sala' ? 'Consulta en Sala' : 'Préstamo Normal'; ?>
                                    </span>
                                    <?php if ($datos['renovado']): ?>
                                        <br><small class="text-info"><i class="bi bi-arrow-repeat"></i> Renovado</small>
                                    <?php endif; ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Formulario de Devolución -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-box-arrow-in-down me-2"></i>Registrar Devolución</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="procesar.php" onsubmit="return confirmarDevolucion()">
                            <input type="hidden" name="accion" value="devolver">
                            <input type="hidden" name="id_prestamo" value="<?php echo $id_prestamo; ?>">

                            <div class="mb-3">
                                <label for="observacion" class="form-label">
                                    Observación sobre el estado del ejemplar
                                </label>
                                <textarea class="form-control"
                                    id="observacion"
                                    name="observacion"
                                    rows="4"
                                    placeholder="Ej: Ejemplar devuelto en buen estado, sin daños visibles..."><?php echo htmlspecialchars($datos['obs_ejemplar']); ?></textarea>
                                <small class="text-muted">
                                    <i class="bi bi-info-circle"></i>
                                    Describa el estado físico del ejemplar al momento de la devolución.
                                    <?php if ($vencido): ?>
                                        <strong class="text-danger">Esta información es importante ya que el préstamo está vencido.</strong>
                                    <?php endif; ?>
                                </small>
                            </div>

                            <?php if ($vencido): ?>
                                <div class="alert alert-warning">
                                    <div class="form-check">
                                        <input class="form-check-input"
                                            type="checkbox"
                                            id="confirmar_sancion"
                                            required>
                                        <label class="form-check-label" for="confirmar_sancion">
                                            <strong>Confirmo que entiendo que el socio será sancionado</strong> y no podrá realizar préstamos ni reservas hasta nueva indicación.
                                        </label>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="bi bi-check-circle"></i> Registrar Devolución
                                </button>
                                <a href="listado.php" class="btn btn-secondary btn-lg">
                                    <i class="bi bi-x-circle"></i> Cancelar
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function confirmarDevolucion() {
            <?php if ($vencido): ?>
                // Si está vencido, mostrar confirmación adicional
                const confirmar = confirm(
                    '⚠️ ATENCIÓN: Este préstamo está vencido.\n\n' +
                    'El socio será SANCIONADO automáticamente y no podrá:\n' +
                    '- Realizar nuevos préstamos\n' +
                    '- Realizar reservas\n\n' +
                    '¿Está seguro de registrar la devolución?'
                );
                return confirmar;
            <?php else: ?>
                // Si no está vencido, confirmación simple
                return confirm('¿Confirma que desea registrar la devolución de este préstamo?');
            <?php endif; ?>
        }
    </script>
</body>

</html>