<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';

// Verificar sesión y que sea SOLO socio
verificarSesion();
verificarRol(['socio']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();

// Obtener el id_socio del usuario logueado
$id_socio = $_SESSION['id_socio'];

// Verificar si el socio está sancionado
$query_sancion = "SELECT sancionado FROM socios WHERE id_socio = :id_socio";
$stmt_sancion = $db->prepare($query_sancion);
$stmt_sancion->bindParam(':id_socio', $id_socio);
$stmt_sancion->execute();
$socio_data = $stmt_sancion->fetch(PDO::FETCH_ASSOC);

$esta_sancionado = $socio_data['sancionado'] == 1;

// Obtener libros disponibles para reservar
$query_libros = "SELECT DISTINCT l.id_libro, l.titulo, l.autor, l.isbn
                FROM libros l
                INNER JOIN ejemplares e ON l.id_libro = e.id_libro
                WHERE l.activo = 1 
                AND e.activo = 1
                ORDER BY l.titulo ASC";
$stmt_libros = $db->prepare($query_libros);
$stmt_libros->execute();

// Mensajes
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'sancionado':
            $mensaje = 'No puedes hacer reservas porque estás sancionado';
            $tipo_mensaje = 'danger';
            break;
        case 'limite':
            $mensaje = 'No puedes hacer esta reserva porque excederías el límite de 3 libros';
            $tipo_mensaje = 'danger';
            break;
        case 'no_disponible':
            $mensaje = 'No hay ejemplares disponibles para las fechas seleccionadas';
            $tipo_mensaje = 'danger';
            break;
        case 'prestamos_vencidos':
            $mensaje = 'No puedes hacer reservas mientras tengas préstamos vencidos';
            $tipo_mensaje = 'danger';
            break;
        case 'sistema':
            $mensaje = 'Error al procesar la reserva. Intente nuevamente';
            $tipo_mensaje = 'danger';
            break;
    }
}

if (isset($_GET['success'])) {
    if ($_GET['success'] == 'reserva') {
        $mensaje = 'Reserva creada exitosamente';
        $tipo_mensaje = 'success';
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
                        <a href="mis_reservas.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver a Mis Reservas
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

                <?php if ($esta_sancionado): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        <strong>No puedes hacer reservas</strong> porque estás sancionado por devolución tardía.
                        Contacta con la biblioteca para más información.
                    </div>
                <?php else: ?>

                    <div class="row justify-content-center">
                        <div class="col-md-8">
                            <div class="card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="bi bi-calendar-plus"></i> Solicitar Reserva</h5>
                                </div>
                                <div class="card-body">
                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle"></i>
                                        <strong>Información importante:</strong>
                                        <ul class="mb-0 mt-2">
                                            <li>Solo puedes reservar un ejemplar por libro</li>
                                            <li>Debes retirar el libro en la fecha de inicio seleccionada</li>
                                            <li>Si no retiras el libro, la reserva será cancelada</li>
                                            <li>No puedes tener más de 3 libros entre préstamos y reservas</li>
                                        </ul>
                                    </div>

                                    <form method="POST" action="procesar_reserva.php" id="formReserva">
                                        <input type="hidden" name="accion" value="crear">

                                        <!-- Seleccionar Libro -->
                                        <div class="mb-3">
                                            <label for="id_libro" class="form-label">
                                                Libro *
                                            </label>
                                            <select class="form-select"
                                                id="id_libro"
                                                name="id_libro"
                                                required
                                                onchange="cargarEjemplares()">
                                                <option value="">Seleccione un libro</option>
                                                <?php while ($libro = $stmt_libros->fetch(PDO::FETCH_ASSOC)): ?>
                                                    <option value="<?php echo $libro['id_libro']; ?>">
                                                        <?php echo htmlspecialchars($libro['titulo'] . ' - ' . $libro['autor']); ?>
                                                    </option>
                                                <?php endwhile; ?>
                                            </select>
                                        </div>

                                        <!-- Ejemplares disponibles -->
                                        <div class="mb-3" id="ejemplares-container" style="display: none;">
                                            <label for="id_ejemplar" class="form-label">
                                                Ejemplar *
                                            </label>
                                            <select class="form-select" id="id_ejemplar" name="id_ejemplar" required disabled>
                                                <option value="">Primero seleccione un libro</option>
                                            </select>
                                            <small class="text-muted">Se muestran solo ejemplares disponibles</small>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="fecha_inicio" class="form-label">
                                                        Fecha de Inicio (Retiro) *
                                                    </label>
                                                    <input type="date"
                                                        class="form-control"
                                                        id="fecha_inicio"
                                                        name="fecha_inicio"
                                                        required
                                                        min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                                        onchange="calcularFechaFin()">
                                                    <small class="text-muted">Mínimo: mañana</small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="fecha_fin" class="form-label">
                                                        Fecha de Fin *
                                                    </label>
                                                    <input type="date"
                                                        class="form-control"
                                                        id="fecha_fin"
                                                        name="fecha_fin"
                                                        required
                                                        disabled>
                                                    <small class="text-muted">Se calcula automáticamente (7 días hábiles)</small>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="alert alert-warning">
                                            <i class="bi bi-exclamation-triangle"></i>
                                            <strong>Recuerda:</strong> Debes retirar el libro en la biblioteca en la fecha de inicio seleccionada.
                                        </div>

                                        <div class="d-grid gap-2">
                                            <button type="submit" class="btn btn-primary btn-lg">
                                                <i class="bi bi-check-circle"></i> Solicitar Reserva
                                            </button>
                                            <a href="mis_reservas.php" class="btn btn-secondary">
                                                Cancelar
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Cargar ejemplares disponibles según el libro seleccionado
        function cargarEjemplares() {
            const libroId = document.getElementById('id_libro').value;
            const ejemplarSelect = document.getElementById('id_ejemplar');
            const ejemplaresContainer = document.getElementById('ejemplares-container');

            if (!libroId) {
                ejemplaresContainer.style.display = 'none';
                ejemplarSelect.disabled = true;
                ejemplarSelect.innerHTML = '<option value="">Primero seleccione un libro</option>';
                return;
            }

            // Hacer petición AJAX para obtener ejemplares disponibles
            fetch(`get_ejemplares_disponibles.php?id_libro=${libroId}`)
                .then(response => response.json())
                .then(data => {
                    ejemplarSelect.innerHTML = '';

                    if (data.length === 0) {
                        ejemplarSelect.innerHTML = '<option value="">No hay ejemplares disponibles</option>';
                        ejemplarSelect.disabled = true;
                    } else {
                        ejemplarSelect.innerHTML = '<option value="">Seleccione un ejemplar</option>';
                        data.forEach(ejemplar => {
                            const option = document.createElement('option');
                            option.value = ejemplar.id_ejemplar;
                            option.textContent = `${ejemplar.codigo_ejemplar} - ${ejemplar.estado}`;
                            ejemplarSelect.appendChild(option);
                        });
                        ejemplarSelect.disabled = false;
                    }

                    ejemplaresContainer.style.display = 'block';
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error al cargar ejemplares');
                });
        }

        // Calcular fecha fin (7 días hábiles después de fecha inicio)
        function calcularFechaFin() {
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFinInput = document.getElementById('fecha_fin');

            if (!fechaInicio) {
                fechaFinInput.disabled = true;
                return;
            }

            // Calcular 7 días hábiles (lunes a viernes)
            let fecha = new Date(fechaInicio + 'T00:00:00');
            let diasHabiles = 0;

            while (diasHabiles < 7) {
                fecha.setDate(fecha.getDate() + 1);
                const diaSemana = fecha.getDay();

                // Si no es sábado (6) ni domingo (0), contar como día hábil
                if (diaSemana !== 0 && diaSemana !== 6) {
                    diasHabiles++;
                }
            }

            // Formatear fecha para el input
            const year = fecha.getFullYear();
            const month = String(fecha.getMonth() + 1).padStart(2, '0');
            const day = String(fecha.getDate()).padStart(2, '0');

            fechaFinInput.value = `${year}-${month}-${day}`;
            fechaFinInput.disabled = false;
        }

        // Validar formulario antes de enviar
        document.getElementById('formReserva').addEventListener('submit', function(e) {
            const libro = document.getElementById('id_libro').value;
            const ejemplar = document.getElementById('id_ejemplar').value;
            const fechaInicio = document.getElementById('fecha_inicio').value;
            const fechaFin = document.getElementById('fecha_fin').value;

            if (!libro || !ejemplar || !fechaInicio || !fechaFin) {
                e.preventDefault();
                alert('Por favor complete todos los campos');
                return false;
            }

            return true;
        });
    </script>
</body>

</html>