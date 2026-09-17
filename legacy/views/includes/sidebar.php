<?php
// Este archivo se incluirá en todas las páginas
$rol = $_SESSION['rol'];
$nombre_usuario = $_SESSION['nombre_usuario'];
?>

<nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse p-0" style="min-height: 100vh;">
    <div class="position-sticky pt-3">
        <!-- Info del usuario -->
        <div class="user-info text-light px-3 pb-3 border-bottom border-secondary">
            <h6 class="mb-1"><?php echo htmlspecialchars($nombre_usuario); ?></h6>
            <span class="badge <?php
                                echo $rol == 'administrador' ? 'bg-danger' : ($rol == 'operador' ? 'bg-warning text-dark' : 'bg-info');
                                ?>">
                <?php echo ucfirst($rol); ?>
            </span>
        </div>

        <!-- Menú de navegación -->
        <ul class="nav flex-column px-2 mt-2">
            <li class="nav-item">
                <a class="nav-link text-light" href="/biblioteca/views/dashboard.php">
                    <i class="bi bi-house-door me-2"></i> Inicio
                </a>
            </li>

            <?php if ($rol == 'administrador' || $rol == 'operador'): ?>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/socios/listado.php">
                        <i class="bi bi-people me-2"></i> Socios
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/libros/listado.php">
                        <i class="bi bi-book me-2"></i> Libros
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/prestamos/listado.php">
                        <i class="bi bi-arrow-left-right me-2"></i> Préstamos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/reservas/listado.php">
                        <i class="bi bi-calendar-check me-2"></i> Reservas
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/informes/index.php">
                        <i class="bi bi-file-earmark-text me-2"></i> Informes
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($rol == 'administrador'): ?>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/usuarios/listado.php">
                        <i class="bi bi-person-gear me-2"></i> Usuarios
                    </a>
                </li>
            <?php endif; ?>

            <?php if ($rol == 'socio'): ?>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/socio/mi_perfil.php">
                        <i class="bi bi-person me-2"></i> Mi Perfil
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/socio/mis_prestamos.php">
                        <i class="bi bi-book-half me-2"></i> Mis Préstamos
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/biblioteca/views/socio/mis_reservas.php">
                        <i class="bi bi-calendar2 me-2"></i> Mis Reservas
                    </a>
                </li>
            <?php endif; ?>

            <li class="nav-item mt-3">
                <a class="nav-link text-danger" href="/biblioteca/utils/auth.php?action=logout">
                    <i class="bi bi-box-arrow-right me-2"></i> Cerrar Sesión
                </a>
            </li>
        </ul>
    </div>
</nav>