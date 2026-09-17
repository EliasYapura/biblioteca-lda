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

// Obtener reservas pendientes
$query_pendientes = "SELECT 
                        r.*,
                        l.titulo,
                        l.autor,
                        l.isbn,
                        e.codigo_ejemplar
                    FROM reservas r
                    INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                    INNER JOIN libros l ON e.id_libro = l.id_libro
                    WHERE r.id_socio = :id_socio
                    AND r.estado = 'pendiente'
                    ORDER BY r.fecha_inicio ASC";

$stmt_pendientes = $db->prepare($query_pendientes);
$stmt_pendientes->bindParam(':id_socio', $id_socio);
$stmt_pendientes->execute();

// Obtener reservas ejecutadas (convertidas en préstamos)
$query_ejecutadas = "SELECT 
                        r.*,
                        l.titulo,
                        l.autor,
                        l.isbn,
                        e.codigo_ejemplar
                    FROM reservas r
                    INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                    INNER JOIN libros l ON e.id_libro = l.id_libro
                    WHERE r.id_socio = :id_socio
                    AND r.estado = 'ejecutada'
                    ORDER BY r.fecha_retiro DESC
                    LIMIT 30";

$stmt_ejecutadas = $db->prepare($query_ejecutadas);
$stmt_ejecutadas->bindParam(':id_socio', $id_socio);
$stmt_ejecutadas->execute();

// Obtener reservas canceladas
$query_canceladas = "SELECT 
                        r.*,
                        l.titulo,
                        l.autor,
                        l.isbn,
                        e.codigo_ejemplar
                    FROM reservas r
                    INNER JOIN ejemplares e ON r.id_ejemplar = e.id_ejemplar
                    INNER JOIN libros l ON e.id_libro = l.id_libro
                    WHERE r.id_socio = :id_socio
                    AND r.estado = 'cancelada'
                    ORDER BY r.fecha_cancelacion DESC
                    LIMIT 30";

$stmt_canceladas = $db->prepare($query_canceladas);
$stmt_canceladas->bindParam(':id_socio', $id_socio);
$stmt_canceladas->execute();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Reservas - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .reserva-proxima {
            background-color: #fffef5;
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
                    <h1 class="h2">Mis Reservas</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="nueva_reserva.php" class="btn btn-primary">
                            <i class="bi bi-calendar-plus"></i> Nueva Reserva
                        </a>
                    </div>
                </div>

                <!-- Mensajes de éxito -->
                <?php if (isset($_GET['success']) && $_GET['success'] == 'reserva'): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i>
                        <strong>¡Reserva creada exitosamente!</strong> Recuerda retirar el libro en la fecha indicada.
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Reservas Pendientes -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="bi bi-calendar-check"></i> Reservas Pendientes
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $reservas_pendientes = $stmt_pendientes->fetchAll(PDO::FETCH_ASSOC);

                        if (count($reservas_pendientes) > 0):
                        ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                Tienes <strong><?php echo count($reservas_pendientes); ?></strong> reserva(s) pendiente(s).
                                Recuerda retirar los libros en la fecha indicada.
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Libro</th>
                                            <th>Código Ejemplar</th>
                                            <th>Fecha Inicio</th>
                                            <th>Fecha Fin</th>
                                            <th>Estado</th>
                                            <th>Días Restantes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservas_pendientes as $reserva):
                                            // Calcular días restantes hasta la fecha de inicio
                                            $hoy = new DateTime();
                                            $fecha_inicio = new DateTime($reserva['fecha_inicio']);
                                            $diferencia = $hoy->diff($fecha_inicio);
                                            $dias_restantes = $diferencia->days;

                                            if ($hoy > $fecha_inicio) {
                                                $dias_restantes = -$dias_restantes; // Negativo si ya pasó
                                                $clase_fila = '';
                                            } elseif ($dias_restantes <= 2) {
                                                $clase_fila = 'reserva-proxima';
                                            } else {
                                                $clase_fila = '';
                                            }
                                        ?>
                                            <tr class="<?php echo $clase_fila; ?>">
                                                <td>
                                                    <strong><?php echo htmlspecialchars($reserva['titulo']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($reserva['autor']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <code><?php echo htmlspecialchars($reserva['codigo_ejemplar']); ?></code>
                                                </td>
                                                <td>
                                                    <strong><?php echo date('d/m/Y', strtotime($reserva['fecha_inicio'])); ?></strong>
                                                </td>
                                                <td>
                                                    <?php echo date('d/m/Y', strtotime($reserva['fecha_fin'])); ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-warning text-dark">Pendiente</span>
                                                </td>
                                                <td>
                                                    <?php if ($dias_restantes < 0): ?>
                                                        <span class="text-danger">
                                                            <i class="bi bi-exclamation-triangle"></i>
                                                            Fecha pasada
                                                        </span>
                                                    <?php elseif ($dias_restantes == 0): ?>
                                                        <span class="text-success fw-bold">
                                                            <i class="bi bi-calendar-event"></i> ¡Hoy!
                                                        </span>
                                                    <?php elseif ($dias_restantes == 1): ?>
                                                        <span class="text-warning">
                                                            <i class="bi bi-clock"></i> Mañana
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">
                                                            En <?php echo $dias_restantes; ?> día(s)
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="alert alert-warning">
                                <i class="bi bi-info-circle"></i>
                                <strong>Importante:</strong> Las reservas deben ser retiradas en la biblioteca durante la fecha de inicio indicada.
                                Si no retiras los libros en esa fecha, la reserva puede ser cancelada.
                            </div>

                        <?php else: ?>
                            <div class="alert alert-secondary text-center">
                                <i class="bi bi-inbox"></i>
                                No tienes reservas pendientes.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Reservas Ejecutadas -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-check-circle"></i> Reservas Ejecutadas
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $reservas_ejecutadas = $stmt_ejecutadas->fetchAll(PDO::FETCH_ASSOC);

                        if (count($reservas_ejecutadas) > 0):
                        ?>
                            <p class="text-muted">
                                Mostrando las últimas 30 reservas que fueron convertidas en préstamos.
                            </p>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Libro</th>
                                            <th>Código Ejemplar</th>
                                            <th>Fecha Reserva (Inicio - Fin)</th>
                                            <th>Fecha Retiro</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservas_ejecutadas as $reserva): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($reserva['titulo']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($reserva['autor']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small><code><?php echo htmlspecialchars($reserva['codigo_ejemplar']); ?></code></small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php
                                                        echo date('d/m/Y', strtotime($reserva['fecha_inicio']));
                                                        echo ' - ';
                                                        echo date('d/m/Y', strtotime($reserva['fecha_fin']));
                                                        ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <i class="bi bi-calendar-check text-success"></i>
                                                        <?php echo date('d/m/Y H:i', strtotime($reserva['fecha_retiro'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <span class="badge bg-success">Ejecutada</span>
                                                    </small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        <?php else: ?>
                            <div class="alert alert-secondary text-center">
                                <i class="bi bi-inbox"></i>
                                No tienes reservas ejecutadas.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Reservas Canceladas -->
                <div class="card">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-x-circle"></i> Reservas Canceladas
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $reservas_canceladas = $stmt_canceladas->fetchAll(PDO::FETCH_ASSOC);

                        if (count($reservas_canceladas) > 0):
                        ?>
                            <p class="text-muted">
                                Mostrando las últimas 30 reservas canceladas.
                            </p>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Libro</th>
                                            <th>Código Ejemplar</th>
                                            <th>Fecha Reserva (Inicio - Fin)</th>
                                            <th>Fecha Cancelación</th>
                                            <th>Motivo</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reservas_canceladas as $reserva): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($reserva['titulo']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($reserva['autor']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small><code><?php echo htmlspecialchars($reserva['codigo_ejemplar']); ?></code></small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php
                                                        echo date('d/m/Y', strtotime($reserva['fecha_inicio']));
                                                        echo ' - ';
                                                        echo date('d/m/Y', strtotime($reserva['fecha_fin']));
                                                        ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <i class="bi bi-x-circle text-danger"></i>
                                                        <?php echo date('d/m/Y H:i', strtotime($reserva['fecha_cancelacion'])); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($reserva['motivo_cancelacion']); ?>
                                                    </small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                        <?php else: ?>
                            <div class="alert alert-secondary text-center">
                                <i class="bi bi-inbox"></i>
                                No tienes reservas canceladas.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>