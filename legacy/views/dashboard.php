<?php

// dashboard
require_once '../utils/auth.php';
verificarSesion(); // Verifica que el usuario esté logueado

// Obtener datos de la sesión
$nombre_usuario = $_SESSION['nombre_usuario'];
$rol = $_SESSION['rol'];

// Conexión a BD para obtener estadísticas
require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Inicializar variables
$total_socios = 0;
$total_libros = 0;
$prestamos_activos = 0;
$prestamos_vencidos = 0;

// Solo calcular estadísticas si es admin u operador
if ($rol == 'administrador' || $rol == 'operador') {
    // Total de socios activos
    $query_socios = "SELECT COUNT(*) as total FROM socios WHERE activo = 1";
    $stmt = $db->prepare($query_socios);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_socios = $result['total'];

    // Total de libros en catálogo (activos)
    $query_libros = "SELECT COUNT(*) as total FROM libros WHERE activo = 1";
    $stmt = $db->prepare($query_libros);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_libros = $result['total'];

    // Préstamos activos
    $query_prestamos = "SELECT COUNT(*) as total FROM prestamos WHERE estado = 'activo'";
    $stmt = $db->prepare($query_prestamos);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $prestamos_activos = $result['total'];

    // Préstamos vencidos (activos pero con fecha vencida)
    $query_vencidos = "SELECT COUNT(*) as total FROM prestamos 
                       WHERE estado = 'activo' 
                       AND fecha_vencimiento < NOW()";
    $stmt = $db->prepare($query_vencidos);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $prestamos_vencidos = $result['total'];
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #212529;
        }

        .sidebar .nav-link {
            color: #adb5bd;
            padding: 0.75rem 1rem;
            border-radius: 0.25rem;
            margin-bottom: 0.25rem;
        }

        .sidebar .nav-link:hover {
            background-color: #495057;
            color: #fff;
        }

        .sidebar .nav-link.active {
            background-color: #0d6efd;
            color: #fff;
        }

        .sidebar .nav-link i {
            margin-right: 0.5rem;
        }

        .main-content {
            padding: 2rem;
        }

        .user-info {
            color: #adb5bd;
            padding: 1rem;
            border-bottom: 1px solid #495057;
            margin-bottom: 1rem;
        }

        .badge-rol {
            font-size: 0.75rem;
            padding: 0.25rem 0.5rem;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse p-0">
                <div class="position-sticky pt-3">
                    <!-- Info del usuario -->
                    <div class="user-info">
                        <h6 class="mb-1"><?php echo htmlspecialchars($nombre_usuario); ?></h6>
                        <span class="badge badge-rol 
                            <?php
                            echo $rol == 'administrador' ? 'bg-danger' : ($rol == 'operador' ? 'bg-warning text-dark' : 'bg-info');
                            ?>">
                            <?php echo ucfirst($rol); ?>
                        </span>
                    </div>

                    <!-- Menú de navegación -->
                    <ul class="nav flex-column px-2">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="bi bi-house-door"></i> Inicio
                            </a>
                        </li>

                        <?php if ($rol == 'administrador' || $rol == 'operador'): ?>
                            <!-- Gestión de Socios -->
                            <li class="nav-item">
                                <a class="nav-link" href="socios/listado.php">
                                    <i class="bi bi-people"></i> Socios
                                </a>
                            </li>

                            <!-- Gestión de Libros -->
                            <li class="nav-item">
                                <a class="nav-link" href="libros/listado.php">
                                    <i class="bi bi-book"></i> Libros
                                </a>
                            </li>

                            <!-- Gestión de Préstamos -->
                            <li class="nav-item">
                                <a class="nav-link" href="prestamos/listado.php">
                                    <i class="bi bi-arrow-left-right"></i> Préstamos
                                </a>
                            </li>

                            <!-- Gestión de Reservas -->
                            <li class="nav-item">
                                <a class="nav-link" href="reservas/listado.php">
                                    <i class="bi bi-calendar-check"></i> Reservas
                                </a>
                            </li>

                            <!-- Informes -->
                            <li class="nav-item">
                                <a class="nav-link" href="informes/index.php">
                                    <i class="bi bi-file-earmark-text"></i> Informes
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($rol == 'administrador'): ?>
                            <!-- Gestión de Usuarios (solo admin) -->
                            <li class="nav-item">
                                <a class="nav-link" href="usuarios/listado.php">
                                    <i class="bi bi-person-gear"></i> Usuarios
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($rol == 'socio'): ?>
                            <!-- Vista de Socio -->
                            <li class="nav-item">
                                <a class="nav-link" href="socio/mi_perfil.php">
                                    <i class="bi bi-person"></i> Mi Perfil
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="socio/mis_prestamos.php">
                                    <i class="bi bi-book-half"></i> Mis Préstamos
                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="socio/mis_reservas.php">
                                    <i class="bi bi-calendar2"></i> Mis Reservas
                                </a>
                            </li>
                        <?php endif; ?>

                        <!-- Cerrar Sesión -->
                        <li class="nav-item mt-3">
                            <a class="nav-link text-danger" href="../utils/auth.php?action=logout">
                                <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Contenido Principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <!-- Header -->
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard - Sistema de Biblioteca</h1>
                </div>

                <?php
                // Mostrar mensaje de error de permisos si existe
                if (isset($_GET['error']) && $_GET['error'] == 'permiso') {
                    echo '<div class="alert alert-danger alert-dismissible fade show" role="alert">';
                    echo 'No tienes permisos para acceder a esa sección.';
                    echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
                    echo '</div>';
                }
                ?>

                <!-- Contenido según el rol -->
                <?php if ($rol == 'administrador' || $rol == 'operador'): ?>
                    <!-- Dashboard para Admin/Operador -->
                    <div class="row g-4">
                        <div class="col-md-3">
                            <div class="card text-white bg-primary">
                                <div class="card-body">
                                    <h5 class="card-title">Socios</h5>
                                    <p class="card-text display-6"><?php echo $total_socios; ?></p>
                                    <small>Registrados</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-success">
                                <div class="card-body">
                                    <h5 class="card-title">Libros</h5>
                                    <p class="card-text display-6"><?php echo $total_libros; ?></p>
                                    <small>En catálogo</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-warning">
                                <div class="card-body">
                                    <h5 class="card-title">Préstamos</h5>
                                    <p class="card-text display-6"><?php echo $prestamos_activos; ?></p>
                                    <small>Activos</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card text-white bg-danger">
                                <div class="card-body">
                                    <h5 class="card-title">Vencidos</h5>
                                    <p class="card-text display-6"><?php echo $prestamos_vencidos; ?></p>
                                    <small>Sin devolver</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Accesos Rápidos</h5>
                                </div>
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <a href="socios/nuevo.php" class="btn btn-outline-primary">
                                            <i class="bi bi-person-plus"></i> Nuevo Socio
                                        </a>
                                        <a href="libros/nuevo.php" class="btn btn-outline-success">
                                            <i class="bi bi-book"></i> Nuevo Libro
                                        </a>
                                        <a href="prestamos/nuevo.php" class="btn btn-outline-warning">
                                            <i class="bi bi-arrow-right"></i> Registrar Préstamo
                                        </a>
                                        <a href="reservas/nuevo.php" class="btn btn-outline-info">
                                            <i class="bi bi-calendar-plus"></i> Nueva Reserva
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Préstamos que vencen hoy</h5>
                                </div>
                                <div class="card-body">
                                    <?php
                                    // Consultar préstamos que vencen hoy
                                    $query_hoy = "SELECT p.*, s.apellido, s.nombres, l.titulo, e.codigo_ejemplar
                                                  FROM prestamos p
                                                  INNER JOIN socios s ON p.id_socio = s.id_socio
                                                  INNER JOIN ejemplares e ON p.id_ejemplar = e.id_ejemplar
                                                  INNER JOIN libros l ON e.id_libro = l.id_libro
                                                  WHERE p.estado = 'activo'
                                                  AND DATE(p.fecha_vencimiento) = CURDATE()
                                                  ORDER BY p.fecha_vencimiento ASC
                                                  LIMIT 5";
                                    $stmt = $db->prepare($query_hoy);
                                    $stmt->execute();
                                    $prestamos_hoy = $stmt->fetchAll(PDO::FETCH_ASSOC);

                                    if (count($prestamos_hoy) > 0):
                                    ?>
                                        <div class="list-group">
                                            <?php foreach ($prestamos_hoy as $p): ?>
                                                <div class="list-group-item">
                                                    <div class="d-flex w-100 justify-content-between">
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($p['titulo']); ?></h6>
                                                        <small><?php echo date('H:i', strtotime($p['fecha_vencimiento'])); ?></small>
                                                    </div>
                                                    <p class="mb-1">
                                                        <small>
                                                            <i class="bi bi-person"></i> <?php echo htmlspecialchars($p['apellido'] . ', ' . $p['nombres']); ?>
                                                        </small>
                                                    </p>
                                                    <small class="text-muted">Código: <?php echo htmlspecialchars($p['codigo_ejemplar']); ?></small>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <p class="text-muted">No hay préstamos que venzan hoy.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($rol == 'socio'): ?>
                    <!-- Dashboard para Socio -->
                    <div class="row g-4">
                        <div class="col-md-12">
                            <div class="alert alert-info">
                                <h4 class="alert-heading">Bienvenido, <?php echo htmlspecialchars($nombre_usuario); ?>!</h4>
                                <p>Desde aquí puedes consultar tu perfil, ver tus préstamos activos y el historial de reservas.</p>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="bi bi-book display-1 text-primary"></i>
                                    <h5 class="card-title mt-3">Mis Préstamos</h5>
                                    <p class="card-text">Consulta tus libros prestados</p>
                                    <a href="socio/mis_prestamos.php" class="btn btn-primary">Ver</a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="bi bi-calendar-check display-1 text-success"></i>
                                    <h5 class="card-title mt-3">Mis Reservas</h5>
                                    <p class="card-text">Consulta tus reservas</p>
                                    <a href="socio/mis_reservas.php" class="btn btn-success">Ver</a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <i class="bi bi-person display-1 text-info"></i>
                                    <h5 class="card-title mt-3">Mi Perfil</h5>
                                    <p class="card-text">Consulta tus datos</p>
                                    <a href="socio/mi_perfil.php" class="btn btn-info">Ver</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>