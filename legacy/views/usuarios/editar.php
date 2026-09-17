<?php
// dashboard/usuarios/editar.php

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Usuario.php';

// Verificar sesión y permisos (solo administrador)
verificarSesion();
verificarRol(['administrador']);

// Verificar que se recibió el ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

$id_usuario = $_GET['id'];

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);

// Obtener datos del usuario
$datos = $usuario->obtenerPorId($id_usuario);

if (!$datos) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}

// Obtener socios sin usuario (excluyendo el actual si tiene socio)
$socios_disponibles = $usuario->obtenerSociosSinUsuario();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Incluir sidebar -->
            <?php include '../includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Editar Usuario</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="ver.php?id=<?php echo $id_usuario; ?>" class="btn btn-info me-2">
                            <i class="bi bi-eye"></i> Ver Detalles
                        </a>
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Modificar Datos del Usuario</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="procesar.php" id="formUsuario">
                                    <input type="hidden" name="accion" value="actualizar">
                                    <input type="hidden" name="id_usuario" value="<?php echo $id_usuario; ?>">

                                    <!-- Nombre de usuario -->
                                    <div class="mb-3">
                                        <label for="nombre_usuario" class="form-label">
                                            Nombre de Usuario <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                            class="form-control"
                                            id="nombre_usuario"
                                            name="nombre_usuario"
                                            value="<?php echo htmlspecialchars($datos['nombre_usuario']); ?>"
                                            required
                                            maxlength="50"
                                            pattern="[a-zA-Z0-9._-]+"
                                            placeholder="Ej: juan.perez">
                                        <div class="form-text">
                                            Solo letras, números, puntos, guiones y guiones bajos. Sin espacios.
                                        </div>
                                    </div>

                                    <!-- Rol -->
                                    <div class="mb-3">
                                        <label for="rol" class="form-label">
                                            Rol <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select"
                                            id="rol"
                                            name="rol"
                                            required>
                                            <option value="administrador" <?php echo $datos['rol'] == 'administrador' ? 'selected' : ''; ?>>
                                                Administrador
                                            </option>
                                            <option value="operador" <?php echo $datos['rol'] == 'operador' ? 'selected' : ''; ?>>
                                                Operador
                                            </option>
                                            <option value="socio" <?php echo $datos['rol'] == 'socio' ? 'selected' : ''; ?>>
                                                Socio
                                            </option>
                                        </select>
                                    </div>

                                    <!-- Socio vinculado (se muestra/oculta según el rol) -->
                                    <div class="mb-3" id="divSocio" style="<?php echo $datos['rol'] == 'socio' ? '' : 'display:none;'; ?>">
                                        <label for="id_socio" class="form-label">
                                            Socio Vinculado <span class="text-danger" id="requiredSocio">*</span>
                                        </label>
                                        <select class="form-select"
                                            id="id_socio"
                                            name="id_socio">
                                            <option value="">Seleccione un socio...</option>

                                            <!-- Si ya tiene socio asignado, mostrarlo primero -->
                                            <?php if ($datos['id_socio']): ?>
                                                <option value="<?php echo $datos['id_socio']; ?>" selected>
                                                    <?php echo htmlspecialchars($datos['apellido'] . ', ' . $datos['nombres']); ?>
                                                    (DNI: <?php echo htmlspecialchars($datos['dni']); ?>)
                                                </option>
                                            <?php endif; ?>

                                            <!-- Mostrar socios disponibles -->
                                            <?php
                                            while ($socio = $socios_disponibles->fetch(PDO::FETCH_ASSOC)) {
                                                echo '<option value="' . $socio['id_socio'] . '">';
                                                echo htmlspecialchars($socio['apellido'] . ', ' . $socio['nombres']);
                                                echo ' (DNI: ' . htmlspecialchars($socio['dni']) . ')';
                                                echo '</option>';
                                            }
                                            ?>
                                        </select>
                                        <div class="form-text">
                                            Solo se muestran socios activos que no tienen usuario asignado.
                                        </div>
                                    </div>

                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle"></i>
                                        <strong>Nota:</strong> Para cambiar la contraseña, use el botón
                                        <a href="cambiar_password.php?id=<?php echo $id_usuario; ?>">Cambiar Contraseña</a>.
                                    </div>

                                    <hr>

                                    <!-- Botones -->
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="listado.php" class="btn btn-secondary">
                                            <i class="bi bi-x-circle"></i> Cancelar
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Guardar Cambios
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <div class="card bg-light">
                            <div class="card-header">
                                <h6 class="mb-0"><i class="bi bi-info-circle"></i> Información</h6>
                            </div>
                            <div class="card-body">
                                <h6>Roles del Sistema</h6>

                                <p class="small mb-2"><strong>Administrador:</strong></p>
                                <ul class="small text-muted mb-3">
                                    <li>Acceso total al sistema</li>
                                    <li>Gestión de usuarios</li>
                                </ul>

                                <p class="small mb-2"><strong>Operador:</strong></p>
                                <ul class="small text-muted mb-3">
                                    <li>Gestión de socios, libros, préstamos y reservas</li>
                                    <li>Sin acceso a usuarios</li>
                                </ul>

                                <p class="small mb-2"><strong>Socio:</strong></p>
                                <ul class="small text-muted mb-3">
                                    <li>Ver perfil personal</li>
                                    <li>Consultar préstamos y reservas</li>
                                    <li>Debe estar vinculado a un socio</li>
                                </ul>

                                <hr>

                                <h6>Usuario Actual</h6>
                                <p class="small text-muted mb-0">
                                    <strong>Creado:</strong><br>
                                    <?php
                                    $fecha = new DateTime($datos['fecha_creacion']);
                                    echo $fecha->format('d/m/Y H:i');
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mostrar/ocultar campo de socio según el rol seleccionado
        const rolSelect = document.getElementById('rol');
        const divSocio = document.getElementById('divSocio');
        const idSocioSelect = document.getElementById('id_socio');
        const requiredSocio = document.getElementById('requiredSocio');

        rolSelect.addEventListener('change', function() {
            if (this.value === 'socio') {
                divSocio.style.display = 'block';
                idSocioSelect.required = true;
            } else {
                divSocio.style.display = 'none';
                idSocioSelect.required = false;
                idSocioSelect.value = '';
            }
        });

        // Convertir nombre de usuario a minúsculas automáticamente
        document.getElementById('nombre_usuario').addEventListener('input', function(e) {
            this.value = this.value.toLowerCase();
        });

        // Validación antes de enviar
        document.getElementById('formUsuario').addEventListener('submit', function(e) {
            const rol = document.getElementById('rol').value;
            const idSocio = document.getElementById('id_socio').value;

            if (rol === 'socio' && !idSocio) {
                e.preventDefault();
                alert('Debe seleccionar un socio para usuarios de tipo "Socio"');
                document.getElementById('id_socio').focus();
                return false;
            }
        });
    </script>
</body>

</html>