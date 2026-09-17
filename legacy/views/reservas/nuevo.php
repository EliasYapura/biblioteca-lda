<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Reserva.php';
require_once '../../models/Socio.php';
require_once '../../models/Ejemplar.php';
require_once '../../models/Libro.php';

// Nuevo de reserva

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();

// Mensajes de error
$mensaje = '';
$tipo_mensaje = '';
$errores_validacion = [];

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'no_puede_reservar':
            $mensaje = 'El socio no puede realizar la reserva por los siguientes motivos:';
            $tipo_mensaje = 'danger';
            // Recuperar errores de sesión
            if (isset($_SESSION['errores_reserva'])) {
                $errores_validacion = $_SESSION['errores_reserva'];
                unset($_SESSION['errores_reserva']);
            }
            break;
        case 'validacion':
            $mensaje = 'Por favor complete todos los campos correctamente';
            $tipo_mensaje = 'danger';
            break;
        case 'fechas_invalidas':
            $mensaje = 'Las fechas seleccionadas no son válidas';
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
    <title>Nueva Reserva - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .required-field::after {
            content: " *";
            color: red;
        }

        .search-result {
            cursor: pointer;
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }

        .search-result:hover {
            background-color: #f8f9fa;
        }

        .selected-item {
            background-color: #e7f3ff;
            border: 2px solid #0d6efd;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 15px;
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
                    <h1 class="h2">Nueva Reserva</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver al listado
                        </a>
                    </div>
                </div>

                <!-- Mensajes -->
                <?php if ($mensaje): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                        <strong><?php echo $mensaje; ?></strong>
                        <?php if (!empty($errores_validacion)): ?>
                            <ul class="mt-2 mb-0">
                                <?php foreach ($errores_validacion as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Formulario -->
                <form id="formReserva" method="POST" action="procesar.php" onsubmit="return validarFormulario()">
                    <input type="hidden" name="accion" value="crear">
                    <input type="hidden" name="id_socio" id="id_socio">
                    <input type="hidden" name="id_ejemplar" id="id_ejemplar">

                    <!-- Paso 1: Seleccionar Socio -->
                    <div class="card mb-3">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-person me-2"></i>Paso 1: Seleccionar Socio</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="buscar_socio" class="form-label required-field">Buscar Socio</label>
                                <input type="text"
                                    class="form-control"
                                    id="buscar_socio"
                                    placeholder="Buscar por DNI, apellido o nombres..."
                                    autocomplete="off">
                                <small class="text-muted">Escriba al menos 3 caracteres para buscar</small>
                            </div>

                            <!-- Resultados de búsqueda -->
                            <div id="resultados_socio" class="border rounded" style="max-height: 300px; overflow-y: auto; display: none;"></div>

                            <!-- Socio seleccionado -->
                            <div id="socio_seleccionado" style="display: none;">
                                <div class="selected-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="bi bi-person-check-fill text-success"></i>
                                                <strong id="socio_nombre"></strong>
                                            </h6>
                                            <p class="mb-0">
                                                <strong>DNI:</strong> <span id="socio_dni"></span><br>
                                                <strong>Préstamos activos:</strong> <span id="socio_prestamos" class="badge bg-info"></span>
                                            </p>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="limpiarSocio()">
                                            <i class="bi bi-x"></i> Cambiar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 2: Seleccionar Ejemplar -->
                    <div class="card mb-3" id="paso_ejemplar" style="display: none;">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-book me-2"></i>Paso 2: Seleccionar Libro</h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="buscar_libro" class="form-label required-field">Buscar Libro</label>
                                <input type="text"
                                    class="form-control"
                                    id="buscar_libro"
                                    placeholder="Buscar por título, autor o ISBN..."
                                    autocomplete="off">
                                <small class="text-muted">Escriba al menos 3 caracteres para buscar</small>
                            </div>

                            <!-- Resultados de búsqueda de libros -->
                            <div id="resultados_libro" class="border rounded" style="max-height: 300px; overflow-y: auto; display: none;"></div>

                            <!-- Libro seleccionado -->
                            <div id="libro_seleccionado" style="display: none;">
                                <div class="selected-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1">
                                                <i class="bi bi-book-fill text-success"></i>
                                                <strong id="libro_titulo"></strong>
                                            </h6>
                                            <p class="mb-0">
                                                <strong>Autor:</strong> <span id="libro_autor"></span><br>
                                                <strong>ISBN:</strong> <span id="libro_isbn"></span>
                                            </p>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="limpiarLibro()">
                                            <i class="bi bi-x"></i> Cambiar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Paso 3: Fechas de Reserva -->
                    <div class="card mb-3" id="paso_fechas" style="display: none;">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="mb-0"><i class="bi bi-calendar me-2"></i>Paso 3: Fechas de Reserva</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="fecha_inicio" class="form-label required-field">Fecha de Inicio (Retiro)</label>
                                    <input type="date"
                                        class="form-control"
                                        id="fecha_inicio"
                                        name="fecha_inicio"
                                        required
                                        min="<?php echo date('Y-m-d'); ?>"
                                        onchange="validarFechas()">
                                    <small class="text-muted">Fecha en que el socio retirará el libro</small>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="fecha_fin" class="form-label required-field">Fecha de Fin (Devolución)</label>
                                    <input type="date"
                                        class="form-control"
                                        id="fecha_fin"
                                        name="fecha_fin"
                                        required
                                        min="<?php echo date('Y-m-d'); ?>"
                                        onchange="validarFechas()">
                                    <small class="text-muted">Fecha límite para devolver el libro</small>
                                </div>
                            </div>

                            <div id="alerta_fechas" class="alert alert-danger" style="display: none;">
                                <i class="bi bi-exclamation-triangle"></i>
                                <span id="mensaje_fechas"></span>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                <strong>Importante:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Solo se puede reservar <strong>un ejemplar por libro</strong></li>
                                    <li>La fecha de inicio debe ser igual o posterior a hoy</li>
                                    <li>La fecha de fin debe ser posterior a la fecha de inicio</li>
                                    <li>El sistema verificará la disponibilidad del ejemplar en el rango de fechas</li>
                                    <li>Al retirar el libro, la reserva se convertirá en préstamo</li>
                                </ul>
                            </div>

                            <!-- Paso 4: Selección de Ejemplar Disponible -->
                            <div id="paso_seleccion_ejemplar" style="display: none;">
                                <hr>
                                <h6 class="mb-3">
                                    <i class="bi bi-check-circle text-success"></i>
                                    Ejemplares disponibles en el rango seleccionado
                                </h6>
                                <div id="lista_ejemplares_disponibles"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Botón de envío -->
                    <div class="d-flex gap-2 mb-4" id="botones_accion" style="display: none;">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-calendar-check"></i> Registrar Reserva
                        </button>
                        <a href="listado.php" class="btn btn-secondary btn-lg">
                            <i class="bi bi-x-circle"></i> Cancelar
                        </a>
                    </div>
                </form>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../../assets/js/reserva_nuevo.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const formulario = document.getElementById('formReserva');

            if (!formulario) {
                console.error("ERROR: No se encontró el formulario con id 'formReserva'");
                return;
            }

            formulario.addEventListener('submit', function(e) {
                e.preventDefault(); // Evitar envío temporal

                console.log("=== FORMULARIO ENVIADO ===");
                console.log("id_socio:", document.getElementById('id_socio').value);
                console.log("id_ejemplar:", document.getElementById('id_ejemplar').value);
                console.log("fecha_inicio:", document.getElementById('fecha_inicio').value);
                console.log("fecha_fin:", document.getElementById('fecha_fin').value);

                // Ahora validar
                if (typeof validarFormulario === 'function') {
                    const resultado = validarFormulario();
                    console.log("Resultado validación:", resultado);

                    if (resultado) {
                        console.log("Validación OK - Enviando formulario");
                        this.submit(); // Enviar manualmente
                    }
                } else {
                    console.error("ERROR: validarFormulario no está definido");
                }
            });

            console.log("Script de validación cargado correctamente");
        });
    </script>
</body>

</html>