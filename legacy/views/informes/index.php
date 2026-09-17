<?php

// index.php

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';

// Verificar sesión y permisos (solo admin y operador)
verificarSesion();
verificarRol(['administrador', 'operador']);

// Obtener algunos datos estadísticos para mostrar en las tarjetas
$database = new Database();
$db = $database->getConnection();

// Contar préstamos vencidos
$query_vencidos = "SELECT COUNT(*) as total FROM prestamos 
                   WHERE estado = 'activo' 
                   AND fecha_vencimiento < NOW()";
$stmt = $db->query($query_vencidos);
$total_vencidos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Contar préstamos que vencen hoy
$query_hoy = "SELECT COUNT(*) as total FROM prestamos 
              WHERE estado = 'activo' 
              AND DATE(fecha_vencimiento) = CURDATE()";
$stmt = $db->query($query_hoy);
$total_vencen_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Contar reservas para hoy
$query_reservas = "SELECT COUNT(*) as total FROM reservas 
                   WHERE estado = 'pendiente' 
                   AND DATE(fecha_inicio) = CURDATE()";
$stmt = $db->query($query_reservas);
$total_reservas_hoy = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Contar préstamos activos totales
$query_activos = "SELECT COUNT(*) as total FROM prestamos WHERE estado = 'activo'";
$stmt = $db->query($query_activos);
$total_activos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Contar total de préstamos (para el historial)
$query_total = "SELECT COUNT(*) as total FROM prestamos";
$stmt = $db->query($query_total);
$total_prestamos = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informes - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .card-informe {
            transition: transform 0.2s, box-shadow 0.2s;
            cursor: pointer;
        }

        .card-informe:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
        }

        .card-danger .stat-number {
            color: #dc3545;
        }

        .card-warning .stat-number {
            color: #ffc107;
        }

        .card-info .stat-number {
            color: #0dcaf0;
        }

        .card-success .stat-number {
            color: #198754;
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
                    <h1 class="h2"><i class="bi bi-file-earmark-text me-2"></i>Informes y Reportes</h1>
                </div>

                <!-- Resumen estadístico -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card border-danger">
                            <div class="card-body text-center">
                                <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 2rem;"></i>
                                <div class="stat-number card-danger"><?php echo $total_vencidos; ?></div>
                                <p class="text-muted mb-0">Préstamos Vencidos</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-warning">
                            <div class="card-body text-center">
                                <i class="bi bi-clock-fill text-warning" style="font-size: 2rem;"></i>
                                <div class="stat-number card-warning"><?php echo $total_vencen_hoy; ?></div>
                                <p class="text-muted mb-0">Vencen Hoy</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-info">
                            <div class="card-body text-center">
                                <i class="bi bi-calendar-check-fill text-info" style="font-size: 2rem;"></i>
                                <div class="stat-number card-info"><?php echo $total_reservas_hoy; ?></div>
                                <p class="text-muted mb-0">Reservas Hoy</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <i class="bi bi-book-fill text-success" style="font-size: 2rem;"></i>
                                <div class="stat-number card-success"><?php echo $total_activos; ?></div>
                                <p class="text-muted mb-0">Préstamos Activos</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tarjetas de informes -->
                <h4 class="mb-3">Informes Disponibles</h4>

                <div class="row g-4">
                    <!-- Informe 1: Préstamos Vencidos -->
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-informe border-danger h-100" onclick="window.location.href='prestamos_vencidos.php'">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="bi bi-exclamation-triangle-fill text-danger" style="font-size: 3rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="card-title mb-0">Libros No Devueltos</h5>
                                        <small class="text-muted">Préstamos vencidos</small>
                                    </div>
                                </div>
                                <p class="card-text">
                                    Listado de socios morosos con libros no devueltos, fechas de vencimiento y datos de contacto.
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-danger"><?php echo $total_vencidos; ?> registros</span>
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Informe 2: Préstamos por Vencer -->
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-informe border-warning h-100" onclick="window.location.href='prestamos_por_vencer.php'">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="bi bi-clock-history text-warning" style="font-size: 3rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="card-title mb-0">Préstamos por Vencer</h5>
                                        <small class="text-muted">Por fecha específica</small>
                                    </div>
                                </div>
                                <p class="card-text">
                                    Consulta préstamos que vencen en una fecha determinada. Por defecto muestra los de hoy.
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-warning text-dark"><?php echo $total_vencen_hoy; ?> hoy</span>
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Informe 3: Reservas del Día -->
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-informe border-info h-100" onclick="window.location.href='reservas_hoy.php'">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="bi bi-calendar-check text-info" style="font-size: 3rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="card-title mb-0">Reservas del Día</h5>
                                        <small class="text-muted">Pendientes para hoy</small>
                                    </div>
                                </div>
                                <p class="card-text">
                                    Listado de reservas pendientes que deben retirarse hoy. Datos del socio y libro reservado.
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-info"><?php echo $total_reservas_hoy; ?> registros</span>
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sección de informes adicionales -->
                <h4 class="mb-3 mt-5">Consultas Avanzadas</h4>
                <div class="row g-4">
                    <!-- Informe 4: Historial de Préstamos -->
                    <div class="col-md-6 col-lg-4">
                        <div class="card card-informe border-secondary h-100" onclick="window.location.href='historial_completo.php'">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="flex-shrink-0">
                                        <i class="bi bi-journal-text text-secondary" style="font-size: 3rem;"></i>
                                    </div>
                                    <div class="flex-grow-1 ms-3">
                                        <h5 class="card-title mb-0">Historial Completo</h5>
                                        <small class="text-muted">Todos los préstamos</small>
                                    </div>
                                </div>
                                <p class="card-text">
                                    Historial completo de préstamos con filtros por fecha, socio, estado, libro, etc.
                                </p>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span class="badge bg-secondary"><?php echo $total_prestamos; ?> registros</span>
                                    <i class="bi bi-arrow-right-circle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>