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

// Obtener préstamos activos
$query_activos = "SELECT 
                    p.*,
                    l.titulo,
                    l.autor,
                    l.isbn,
                    e.codigo_ejemplar,
                    CASE 
                        WHEN p.fecha_vencimiento < NOW() AND p.estado = 'activo' THEN 'vencido'
                        ELSE p.estado
                    END as estado_real
                FROM prestamos p
                INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                INNER JOIN libros l ON e.id_libro = l.id_libro
                WHERE p.id_socio = :id_socio
                AND p.estado = 'activo'
                ORDER BY p.fecha_vencimiento ASC";

$stmt_activos = $db->prepare($query_activos);
$stmt_activos->bindParam(':id_socio', $id_socio);
$stmt_activos->execute();

// Obtener préstamos históricos (devueltos)
$query_historico = "SELECT 
                    p.*,
                    l.titulo,
                    l.autor,
                    l.isbn,
                    e.codigo_ejemplar
                FROM prestamos p
                INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                INNER JOIN libros l ON e.id_libro = l.id_libro
                WHERE p.id_socio = :id_socio
                AND p.estado = 'devuelto'
                ORDER BY p.fecha_devolucion DESC
                LIMIT 50";

$stmt_historico = $db->prepare($query_historico);
$stmt_historico->bindParam(':id_socio', $id_socio);
$stmt_historico->execute();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Préstamos - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .prestamo-vencido {
            background-color: #fff5f5;
        }

        .prestamo-por-vencer {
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
                    <h1 class="h2">Mis Préstamos</h1>
                </div>

                <!-- Préstamos Activos -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-book-half"></i> Préstamos Activos
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $count_activos = 0;
                        $prestamos_activos = $stmt_activos->fetchAll(PDO::FETCH_ASSOC);

                        if (count($prestamos_activos) > 0):
                        ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i>
                                Tienes <strong><?php echo count($prestamos_activos); ?></strong> préstamo(s) activo(s).
                                Recuerda devolver los libros antes de la fecha de vencimiento.
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Libro</th>
                                            <th>Código Ejemplar</th>
                                            <th>Tipo</th>
                                            <th>Fecha Retiro</th>
                                            <th>Vence</th>
                                            <th>Estado</th>
                                            <th>Renovado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prestamos_activos as $prestamo):
                                            $count_activos++;

                                            // Calcular días restantes
                                            $hoy = new DateTime();
                                            $vencimiento = new DateTime($prestamo['fecha_vencimiento']);
                                            $diferencia = $hoy->diff($vencimiento);
                                            $dias_restantes = $diferencia->days;

                                            if ($hoy > $vencimiento) {
                                                $dias_restantes = -$dias_restantes; // Negativo si está vencido
                                                $clase_fila = 'prestamo-vencido';
                                            } elseif ($dias_restantes <= 2) {
                                                $clase_fila = 'prestamo-por-vencer';
                                            } else {
                                                $clase_fila = '';
                                            }
                                        ?>
                                            <tr class="<?php echo $clase_fila; ?>">
                                                <td>
                                                    <strong><?php echo htmlspecialchars($prestamo['titulo']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($prestamo['autor']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <code><?php echo htmlspecialchars($prestamo['codigo_ejemplar']); ?></code>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php echo $prestamo['tipo'] == 'normal' ? 'primary' : 'secondary'; ?>">
                                                        <?php echo ucfirst($prestamo['tipo']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <small><?php echo date('d/m/Y H:i', strtotime($prestamo['fecha_retiro'])); ?></small>
                                                </td>
                                                <td>
                                                    <strong><?php echo date('d/m/Y H:i', strtotime($prestamo['fecha_vencimiento'])); ?></strong>
                                                    <br>
                                                    <?php if ($dias_restantes < 0): ?>
                                                        <small class="text-danger">
                                                            <i class="bi bi-exclamation-triangle"></i>
                                                            Vencido hace <?php echo abs($dias_restantes); ?> día(s)
                                                        </small>
                                                    <?php elseif ($dias_restantes == 0): ?>
                                                        <small class="text-warning">
                                                            <i class="bi bi-clock"></i> Vence hoy
                                                        </small>
                                                    <?php elseif ($dias_restantes <= 2): ?>
                                                        <small class="text-warning">
                                                            <i class="bi bi-clock"></i>
                                                            Vence en <?php echo $dias_restantes; ?> día(s)
                                                        </small>
                                                    <?php else: ?>
                                                        <small class="text-muted">
                                                            En <?php echo $dias_restantes; ?> día(s)
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($dias_restantes < 0): ?>
                                                        <span class="badge bg-danger">Vencido</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-success">Activo</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($prestamo['renovado']): ?>
                                                        <span class="badge bg-info">
                                                            <i class="bi bi-arrow-repeat"></i> Sí
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">No</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php
                            // Contar préstamos vencidos
                            $vencidos = 0;
                            foreach ($prestamos_activos as $p) {
                                $hoy = new DateTime();
                                $venc = new DateTime($p['fecha_vencimiento']);
                                if ($hoy > $venc) $vencidos++;
                            }

                            if ($vencidos > 0):
                            ?>
                                <div class="alert alert-danger mt-3">
                                    <i class="bi bi-exclamation-triangle"></i>
                                    <strong>¡Atención!</strong> Tienes <?php echo $vencidos; ?> préstamo(s) vencido(s).
                                    Por favor, devuelve los libros a la brevedad en la biblioteca.
                                </div>
                            <?php endif; ?>

                        <?php else: ?>
                            <div class="alert alert-secondary text-center">
                                <i class="bi bi-inbox"></i>
                                No tienes préstamos activos en este momento.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Historial de Préstamos -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-clock-history"></i> Historial de Préstamos
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $prestamos_historico = $stmt_historico->fetchAll(PDO::FETCH_ASSOC);

                        if (count($prestamos_historico) > 0):
                        ?>
                            <p class="text-muted">
                                Mostrando los últimos 50 préstamos devueltos.
                            </p>

                            <div class="table-responsive">
                                <table class="table table-sm table-hover">
                                    <thead>
                                        <tr>
                                            <th>Libro</th>
                                            <th>Código Ejemplar</th>
                                            <th>Tipo</th>
                                            <th>Retiro</th>
                                            <th>Vencimiento</th>
                                            <th>Devolución</th>
                                            <th>Renovado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prestamos_historico as $prestamo): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($prestamo['titulo']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <?php echo htmlspecialchars($prestamo['autor']); ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small><code><?php echo htmlspecialchars($prestamo['codigo_ejemplar']); ?></code></small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <span class="badge bg-<?php echo $prestamo['tipo'] == 'normal' ? 'primary' : 'secondary'; ?>">
                                                            <?php echo ucfirst($prestamo['tipo']); ?>
                                                        </span>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small><?php echo date('d/m/Y', strtotime($prestamo['fecha_retiro'])); ?></small>
                                                </td>
                                                <td>
                                                    <small><?php echo date('d/m/Y', strtotime($prestamo['fecha_vencimiento'])); ?></small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php
                                                        echo date('d/m/Y', strtotime($prestamo['fecha_devolucion']));

                                                        // Verificar si se devolvió fuera de término
                                                        $devolucion = new DateTime($prestamo['fecha_devolucion']);
                                                        $vencimiento = new DateTime($prestamo['fecha_vencimiento']);

                                                        if ($devolucion > $vencimiento):
                                                        ?>
                                                            <br>
                                                            <span class="badge bg-danger">Fuera de término</span>
                                                        <?php else: ?>
                                                            <br>
                                                            <span class="badge bg-success">A tiempo</span>
                                                        <?php endif; ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <small>
                                                        <?php if ($prestamo['renovado']): ?>
                                                            <i class="bi bi-check-circle text-success"></i> Sí
                                                        <?php else: ?>
                                                            <span class="text-muted">No</span>
                                                        <?php endif; ?>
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
                                No tienes historial de préstamos.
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