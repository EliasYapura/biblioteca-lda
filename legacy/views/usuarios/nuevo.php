<?php
// dashboard/usuarios/nuevo.php

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Usuario.php';

// Verificar sesión y permisos (solo administrador)
verificarSesion();
verificarRol(['administrador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);

// Obtener socios sin usuario asignado
$socios_disponibles = $usuario->obtenerSociosSinUsuario();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Usuario - Biblioteca</title>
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
                    <h1 class="h2">Nuevo Usuario</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver
                        </a>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-8">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Datos del Usuario</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="procesar.php" id="formUsuario">
                                    <input type="hidden" name="accion" value="crear">

                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle"></i>
                                        <strong>Nota:</strong> Solo se pueden crear usuarios de tipo "Socio".
                                        Ya existe un Administrador y un Operador en el sistema.
                                    </div>

                                    <!-- Nombre de usuario -->
                                    <div class="mb-3">
                                        <label for="nombre_usuario" class="form-label">
                                            Nombre de Usuario <span class="text-danger">*</span>
                                        </label>
                                        <input type="text"
                                            class="form-control"
                                            id="nombre_usuario"
                                            name="nombre_usuario"
                                            required
                                            maxlength="50"
                                            pattern="[a-zA-Z0-9._-]+"
                                            placeholder="Ej: juan.perez">
                                        <div class="form-text">
                                            Solo letras, números, puntos, guiones y guiones bajos. Sin espacios.
                                        </div>
                                    </div>

                                    <!-- Contraseña -->
                                    <div class="mb-3">
                                        <label for="password" class="form-label">
                                            Contraseña <span class="text-danger">*</span>
                                        </label>
                                        <input type="password"
                                            class="form-control"
                                            id="password"
                                            name="password"
                                            required
                                            minlength="6"
                                            placeholder="Mínimo 6 caracteres">
                                        <div class="form-text">
                                            La contraseña debe tener al menos 6 caracteres.
                                        </div>
                                    </div>

                                    <!-- Confirmar contraseña -->
                                    <div class="mb-3">
                                        <label for="password_confirm" class="form-label">
                                            Confirmar Contraseña <span class="text-danger">*</span>
                                        </label>
                                        <input type="password"
                                            class="form-control"
                                            id="password_confirm"
                                            name="password_confirm"
                                            required
                                            minlength="6"
                                            placeholder="Repita la contraseña">
                                    </div>

                                    <!-- Rol (fijo como socio) -->
                                    <input type="hidden" name="rol" value="socio">

                                    <!-- Socio vinculado -->
                                    <div class="mb-3">
                                        <label for="id_socio" class="form-label">
                                            Socio Vinculado <span class="text-danger">*</span>
                                        </label>
                                        <select class="form-select"
                                            id="id_socio"
                                            name="id_socio"
                                            required>
                                            <option value="">Seleccione un socio...</option>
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

                                    <hr>

                                    <!-- Botones -->
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <a href="listado.php" class="btn btn-secondary">
                                            <i class="bi bi-x-circle"></i> Cancelar
                                        </a>
                                        <button type="submit" class="btn btn-primary">
                                            <i class="bi bi-save"></i> Crear Usuario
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
                                <h6>Usuario de tipo Socio</h6>
                                <p class="small text-muted">
                                    Los usuarios tipo "Socio" pueden:
                                </p>
                                <ul class="small text-muted">
                                    <li>Ver su perfil personal</li>
                                    <li>Consultar sus préstamos activos e históricos</li>
                                    <li>Consultar sus reservas activas e históricas</li>
                                </ul>

                                <hr>

                                <h6>Importante</h6>
                                <p class="small text-muted">
                                    Para crear un usuario tipo Socio, primero debe existir el socio
                                    registrado en el módulo de Socios.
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
        // Validar que las contraseñas coincidan
        document.getElementById('formUsuario').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const password_confirm = document.getElementById('password_confirm').value;

            if (password !== password_confirm) {
                e.preventDefault();
                alert('Las contraseñas no coinciden. Por favor, verifique.');
                document.getElementById('password_confirm').focus();
                return false;
            }
        });

        // Convertir nombre de usuario a minúsculas automáticamente
        document.getElementById('nombre_usuario').addEventListener('input', function(e) {
            this.value = this.value.toLowerCase();
        });
    </script>
</body>

</html>