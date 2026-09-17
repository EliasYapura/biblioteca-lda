<?php

// historial_completo.php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();

// Parámetros de filtrado
$filtro_fecha_desde = isset($_GET['fecha_desde']) ? $_GET['fecha_desde'] : '';
$filtro_fecha_hasta = isset($_GET['fecha_hasta']) ? $_GET['fecha_hasta'] : '';
$filtro_socio = isset($_GET['socio']) ? trim($_GET['socio']) : '';
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : '';
$filtro_libro = isset($_GET['libro']) ? trim($_GET['libro']) : '';

// Paginación
$registros_por_pagina = 25;
$pagina_actual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Construir consulta con filtros
$where_conditions = [];
$params = [];

if (!empty($filtro_fecha_desde)) {
    $where_conditions[] = "DATE(p.fecha_retiro) >= :fecha_desde";
    $params[':fecha_desde'] = $filtro_fecha_desde;
}

if (!empty($filtro_fecha_hasta)) {
    $where_conditions[] = "DATE(p.fecha_retiro) <= :fecha_hasta";
    $params[':fecha_hasta'] = $filtro_fecha_hasta;
}

if (!empty($filtro_socio)) {
    $where_conditions[] = "(s.dni LIKE :socio OR s.apellido LIKE :socio OR s.nombres LIKE :socio OR CONCAT(s.apellido, ' ', s.nombres) LIKE :socio)";
    $params[':socio'] = '%' . $filtro_socio . '%';
}

if (!empty($filtro_estado)) {
    $where_conditions[] = "p.estado = :estado";
    $params[':estado'] = $filtro_estado;
}

if (!empty($filtro_libro)) {
    $where_conditions[] = "(l.titulo LIKE :libro OR l.isbn LIKE :libro OR l.autor LIKE :libro)";
    $params[':libro'] = '%' . $filtro_libro . '%';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Consulta para contar total de registros
$query_count = "SELECT COUNT(*) as total 
                FROM prestamos p
                INNER JOIN socios s ON p.id_socio = s.id_socio
                INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                INNER JOIN libros l ON e.id_libro = l.id_libro
                $where_clause";

$stmt_count = $db->prepare($query_count);
foreach ($params as $key => $value) {
    $stmt_count->bindValue($key, $value);
}
$stmt_count->execute();
$total_registros = $stmt_count->fetch(PDO::FETCH_ASSOC)['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Consulta principal con paginación
$query = "SELECT p.id_prestamo, p.fecha_retiro, p.fecha_vencimiento, p.fecha_devolucion, 
                 p.estado, p.renovado,
                 s.apellido, s.nombres, s.dni,
                 l.titulo, l.autor, l.isbn,
                 e.codigo_ejemplar,
                 CASE 
                    WHEN p.estado = 'activo' AND p.fecha_vencimiento < NOW() THEN 'vencido'
                    ELSE p.estado
                 END as estado_real,
                 CASE 
                    WHEN p.estado = 'devuelto' AND p.fecha_devolucion > p.fecha_vencimiento THEN DATEDIFF(p.fecha_devolucion, p.fecha_vencimiento)
                    WHEN p.estado = 'activo' AND p.fecha_vencimiento < NOW() THEN DATEDIFF(NOW(), p.fecha_vencimiento)
                    ELSE 0
                 END as dias_retraso
          FROM prestamos p
          INNER JOIN socios s ON p.id_socio = s.id_socio
          INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
          INNER JOIN libros l ON e.id_libro = l.id_libro
          $where_clause
          ORDER BY p.fecha_retiro DESC, p.id_prestamo DESC
          LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', $registros_por_pagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$prestamos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial Completo de Préstamos - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }

            .no-print-container {
                margin-left: 0 !important;
                max-width: 100% !important;
            }

            .table {
                font-size: 0.75rem;
            }

            .col-md-3,
            .col-lg-2 {
                display: none !important;
            }
        }

        .badge-estado {
            min-width: 80px;
        }

        .filtros-card {
            background-color: #f8f9fa;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 no-print-container">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom no-print">
                    <h1 class="h2"><i class="bi bi-journal-text text-secondary me-2"></i>Historial Completo de Préstamos</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button onclick="window.print()" class="btn btn-primary">
                                <i class="bi bi-printer"></i> Imprimir / PDF
                            </button>
                            <a href="index.php" class="btn btn-secondary">
                                <i class="bi bi-arrow-left"></i> Volver
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Formulario de filtros -->
                <div class="card mb-3 filtros-card no-print">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-funnel"></i> Filtros de Búsqueda</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" action="" id="formFiltros">
                            <div class="row g-3">
                                <!-- Rango de fechas -->
                                <div class="col-md-3">
                                    <label for="fecha_desde" class="form-label">Fecha Desde</label>
                                    <input type="date"
                                        class="form-control"
                                        id="fecha_desde"
                                        name="fecha_desde"
                                        value="<?php echo htmlspecialchars($filtro_fecha_desde); ?>">
                                </div>
                                <div class="col-md-3">
                                    <label for="fecha_hasta" class="form-label">Fecha Hasta</label>
                                    <input type="date"
                                        class="form-control"
                                        id="fecha_hasta"
                                        name="fecha_hasta"
                                        value="<?php echo htmlspecialchars($filtro_fecha_hasta); ?>">
                                </div>

                                <!-- Socio -->
                                <div class="col-md-3">
                                    <label for="socio" class="form-label">Socio (DNI o Nombre)</label>
                                    <input type="text"
                                        class="form-control"
                                        id="socio"
                                        name="socio"
                                        placeholder="Ej: 12345678 o García"
                                        value="<?php echo htmlspecialchars($filtro_socio); ?>">
                                </div>

                                <!-- Estado -->
                                <div class="col-md-3">
                                    <label for="estado" class="form-label">Estado</label>
                                    <select class="form-select" id="estado" name="estado">
                                        <option value="">Todos los estados</option>
                                        <option value="activo" <?php echo $filtro_estado === 'activo' ? 'selected' : ''; ?>>Activo</option>
                                        <option value="devuelto" <?php echo $filtro_estado === 'devuelto' ? 'selected' : ''; ?>>Devuelto</option>
                                        <option value="cancelado" <?php echo $filtro_estado === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                                    </select>
                                </div>

                                <!-- Libro -->
                                <div class="col-md-6">
                                    <label for="libro" class="form-label">Libro (Título, ISBN o Autor)</label>
                                    <input type="text"
                                        class="form-control"
                                        id="libro"
                                        name="libro"
                                        placeholder="Ej: Cien años de soledad"
                                        value="<?php echo htmlspecialchars($filtro_libro); ?>">
                                </div>

                                <!-- Botones -->
                                <div class="col-md-6">
                                    <label class="form-label d-block">&nbsp;</label>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-search"></i> Buscar
                                    </button>
                                    <a href="historial_completo.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Limpiar Filtros
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Información del informe -->
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h5 class="card-title mb-3">
                                    <i class="bi bi-file-earmark-text"></i> Informe de Historial de Préstamos
                                </h5>
                                <p class="mb-1"><strong>Descripción:</strong> Listado completo de préstamos con filtros personalizados</p>
                                <p class="mb-0"><strong>Fecha de generación:</strong> <?php echo date('d/m/Y H:i'); ?></p>
                                <?php if (!empty($filtro_fecha_desde) || !empty($filtro_fecha_hasta) || !empty($filtro_socio) || !empty($filtro_estado) || !empty($filtro_libro)): ?>
                                    <p class="mb-0 mt-2"><strong>Filtros aplicados:</strong></p>
                                    <ul class="mb-0">
                                        <?php if (!empty($filtro_fecha_desde)): ?>
                                            <li>Desde: <?php echo date('d/m/Y', strtotime($filtro_fecha_desde)); ?></li>
                                        <?php endif; ?>
                                        <?php if (!empty($filtro_fecha_hasta)): ?>
                                            <li>Hasta: <?php echo date('d/m/Y', strtotime($filtro_fecha_hasta)); ?></li>
                                        <?php endif; ?>
                                        <?php if (!empty($filtro_socio)): ?>
                                            <li>Socio: "<?php echo htmlspecialchars($filtro_socio); ?>"</li>
                                        <?php endif; ?>
                                        <?php if (!empty($filtro_estado)): ?>
                                            <li>Estado: <?php echo ucfirst($filtro_estado); ?></li>
                                        <?php endif; ?>
                                        <?php if (!empty($filtro_libro)): ?>
                                            <li>Libro: "<?php echo htmlspecialchars($filtro_libro); ?>"</li>
                                        <?php endif; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 text-end">
                                <div class="alert alert-secondary mb-0">
                                    <h2 class="mb-0"><?php echo $total_registros; ?></h2>
                                    <small>Registros encontrados</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabla de préstamos -->
                <?php if ($total_registros > 0): ?>
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm">
                                    <thead class="table-secondary">
                                        <tr>
                                            <th>ID</th>
                                            <th>Socio</th>
                                            <th>Libro</th>
                                            <th>Ejemplar</th>
                                            <th>Fecha Retiro</th>
                                            <th>Vencimiento</th>
                                            <th>Devolución</th>
                                            <th>Estado</th>
                                            <th>Retraso</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($prestamos as $prestamo): ?>
                                            <tr>
                                                <td><?php echo $prestamo['id_prestamo']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($prestamo['apellido'] . ', ' . $prestamo['nombres']); ?></strong><br>
                                                    <small class="text-muted">DNI: <?php echo htmlspecialchars($prestamo['dni']); ?></small>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($prestamo['titulo']); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($prestamo['autor']); ?></small>
                                                </td>
                                                <td>
                                                    <code><?php echo htmlspecialchars($prestamo['codigo_ejemplar']); ?></code>
                                                </td>
                                                <td>
                                                    <?php
                                                    $fecha_retiro = new DateTime($prestamo['fecha_retiro']);
                                                    echo $fecha_retiro->format('d/m/Y');
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $fecha_venc = new DateTime($prestamo['fecha_vencimiento']);
                                                    echo $fecha_venc->format('d/m/Y');
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    if ($prestamo['fecha_devolucion']) {
                                                        $fecha_dev = new DateTime($prestamo['fecha_devolucion']);
                                                        echo $fecha_dev->format('d/m/Y');
                                                    } else {
                                                        echo '<span class="text-muted">-</span>';
                                                    }
                                                    ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $estado = $prestamo['estado_real'];
                                                    $badge_class = 'secondary';
                                                    $icono = '';

                                                    switch ($estado) {
                                                        case 'activo':
                                                            $badge_class = 'success';
                                                            $icono = '<i class="bi bi-check-circle"></i> ';
                                                            break;
                                                        case 'vencido':
                                                            $badge_class = 'danger';
                                                            $icono = '<i class="bi bi-exclamation-triangle"></i> ';
                                                            break;
                                                        case 'devuelto':
                                                            $badge_class = 'primary';
                                                            $icono = '<i class="bi bi-book"></i> ';
                                                            break;
                                                        case 'cancelado':
                                                            $badge_class = 'dark';
                                                            $icono = '<i class="bi bi-x-circle"></i> ';
                                                            break;
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?php echo $badge_class; ?> badge-estado">
                                                        <?php echo $icono . ucfirst($estado); ?>
                                                    </span>
                                                    <?php if ($prestamo['renovado']): ?>
                                                        <br><small class="badge bg-info mt-1">Renovado</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($prestamo['dias_retraso'] > 0): ?>
                                                        <span class="badge bg-warning text-dark">
                                                            <?php echo $prestamo['dias_retraso']; ?> día(s)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Paginación -->
                            <?php if ($total_paginas > 1): ?>
                                <nav aria-label="Navegación de páginas" class="mt-3 no-print">
                                    <ul class="pagination justify-content-center">
                                        <!-- Primera página -->
                                        <li class="page-item <?php echo $pagina_actual == 1 ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?pagina=1<?php echo !empty($filtro_fecha_desde) ? '&fecha_desde=' . $filtro_fecha_desde : ''; ?><?php echo !empty($filtro_fecha_hasta) ? '&fecha_hasta=' . $filtro_fecha_hasta : ''; ?><?php echo !empty($filtro_socio) ? '&socio=' . urlencode($filtro_socio) : ''; ?><?php echo !empty($filtro_estado) ? '&estado=' . $filtro_estado : ''; ?><?php echo !empty($filtro_libro) ? '&libro=' . urlencode($filtro_libro) : ''; ?>">
                                                <i class="bi bi-chevron-double-left"></i>
                                            </a>
                                        </li>

                                        <!-- Página anterior -->
                                        <li class="page-item <?php echo $pagina_actual == 1 ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?pagina=<?php echo $pagina_actual - 1; ?><?php echo !empty($filtro_fecha_desde) ? '&fecha_desde=' . $filtro_fecha_desde : ''; ?><?php echo !empty($filtro_fecha_hasta) ? '&fecha_hasta=' . $filtro_fecha_hasta : ''; ?><?php echo !empty($filtro_socio) ? '&socio=' . urlencode($filtro_socio) : ''; ?><?php echo !empty($filtro_estado) ? '&estado=' . $filtro_estado : ''; ?><?php echo !empty($filtro_libro) ? '&libro=' . urlencode($filtro_libro) : ''; ?>">
                                                <i class="bi bi-chevron-left"></i>
                                            </a>
                                        </li>

                                        <!-- Páginas numeradas -->
                                        <?php
                                        $rango_inicio = max(1, $pagina_actual - 2);
                                        $rango_fin = min($total_paginas, $pagina_actual + 2);

                                        for ($i = $rango_inicio; $i <= $rango_fin; $i++):
                                        ?>
                                            <li class="page-item <?php echo $i == $pagina_actual ? 'active' : ''; ?>">
                                                <a class="page-link" href="?pagina=<?php echo $i; ?><?php echo !empty($filtro_fecha_desde) ? '&fecha_desde=' . $filtro_fecha_desde : ''; ?><?php echo !empty($filtro_fecha_hasta) ? '&fecha_hasta=' . $filtro_fecha_hasta : ''; ?><?php echo !empty($filtro_socio) ? '&socio=' . urlencode($filtro_socio) : ''; ?><?php echo !empty($filtro_estado) ? '&estado=' . $filtro_estado : ''; ?><?php echo !empty($filtro_libro) ? '&libro=' . urlencode($filtro_libro) : ''; ?>">
                                                    <?php echo $i; ?>
                                                </a>
                                            </li>
                                        <?php endfor; ?>

                                        <!-- Página siguiente -->
                                        <li class="page-item <?php echo $pagina_actual == $total_paginas ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?pagina=<?php echo $pagina_actual + 1; ?><?php echo !empty($filtro_fecha_desde) ? '&fecha_desde=' . $filtro_fecha_desde : ''; ?><?php echo !empty($filtro_fecha_hasta) ? '&fecha_hasta=' . $filtro_fecha_hasta : ''; ?><?php echo !empty($filtro_socio) ? '&socio=' . urlencode($filtro_socio) : ''; ?><?php echo !empty($filtro_estado) ? '&estado=' . $filtro_estado : ''; ?><?php echo !empty($filtro_libro) ? '&libro=' . urlencode($filtro_libro) : ''; ?>">
                                                <i class="bi bi-chevron-right"></i>
                                            </a>
                                        </li>

                                        <!-- Última página -->
                                        <li class="page-item <?php echo $pagina_actual == $total_paginas ? 'disabled' : ''; ?>">
                                            <a class="page-link" href="?pagina=<?php echo $total_paginas; ?><?php echo !empty($filtro_fecha_desde) ? '&fecha_desde=' . $filtro_fecha_desde : ''; ?><?php echo !empty($filtro_fecha_hasta) ? '&fecha_hasta=' . $filtro_fecha_hasta : ''; ?><?php echo !empty($filtro_socio) ? '&socio=' . urlencode($filtro_socio) : ''; ?><?php echo !empty($filtro_estado) ? '&estado=' . $filtro_estado : ''; ?><?php echo !empty($filtro_libro) ? '&libro=' . urlencode($filtro_libro) : ''; ?>">
                                                <i class="bi bi-chevron-double-right"></i>
                                            </a>
                                        </li>
                                    </ul>
                                    <p class="text-center text-muted">
                                        Página <?php echo $pagina_actual; ?> de <?php echo $total_paginas; ?>
                                        (<?php echo $total_registros; ?> registros totales)
                                    </p>
                                </nav>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Estadísticas del resultado -->
                    <div class="card mt-3">
                        <div class="card-header bg-secondary text-white">
                            <h6 class="mb-0"><i class="bi bi-bar-chart"></i> Estadísticas del Resultado</h6>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <?php
                                // Calcular estadísticas
                                $stats_activos = 0;
                                $stats_devueltos = 0;
                                $stats_vencidos = 0;
                                $stats_cancelados = 0;

                                foreach ($prestamos as $p) {
                                    switch ($p['estado_real']) {
                                        case 'activo':
                                            $stats_activos++;
                                            break;
                                        case 'vencido':
                                            $stats_vencidos++;
                                            break;
                                        case 'devuelto':
                                            $stats_devueltos++;
                                            break;
                                        case 'cancelado':
                                            $stats_cancelados++;
                                            break;
                                    }
                                }
                                ?>
                                <div class="col-md-3">
                                    <div class="border rounded p-3">
                                        <h3 class="text-success"><?php echo $stats_activos; ?></h3>
                                        <p class="mb-0 text-muted">Activos</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="border rounded p-3">
                                        <h3 class="text-danger"><?php echo $stats_vencidos; ?></h3>
                                        <p class="mb-0 text-muted">Vencidos</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="border rounded p-3">
                                        <h3 class="text-primary"><?php echo $stats_devueltos; ?></h3>
                                        <p class="mb-0 text-muted">Devueltos</p>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="border rounded p-3">
                                        <h3 class="text-dark"><?php echo $stats_cancelados; ?></h3>
                                        <p class="mb-0 text-muted">Cancelados</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i>
                        <strong>No se encontraron resultados.</strong> Intenta ajustar los filtros de búsqueda.
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>