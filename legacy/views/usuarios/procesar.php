<?php
// dashboard/usuarios/procesar.php

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Usuario.php';

// Verificar sesión y permisos (solo administrador)
verificarSesion();
verificarRol(['administrador']);

// Verificar que se recibió una acción
if (!isset($_POST['accion'])) {
    header("Location: listado.php");
    exit();
}

$accion = $_POST['accion'];

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$usuario = new Usuario($db);

try {
    switch ($accion) {
        case 'crear':
            // Validar campos obligatorios
            if (
                empty($_POST['nombre_usuario']) ||
                empty($_POST['password']) ||
                empty($_POST['password_confirm']) ||
                empty($_POST['rol'])
            ) {
                header("Location: nuevo.php?error=campos_vacios");
                exit();
            }

            // Validar que las contraseñas coincidan
            if ($_POST['password'] !== $_POST['password_confirm']) {
                header("Location: nuevo.php?error=password_no_coincide");
                exit();
            }

            // Validar que el nombre de usuario no exista
            if ($usuario->existeNombreUsuario($_POST['nombre_usuario'])) {
                header("Location: nuevo.php?error=usuario_existe");
                exit();
            }

            // Si es tipo socio, validar que se seleccionó un socio y que no tenga usuario
            if ($_POST['rol'] == 'socio') {
                if (empty($_POST['id_socio'])) {
                    header("Location: nuevo.php?error=socio_requerido");
                    exit();
                }

                if ($usuario->socioTieneUsuario($_POST['id_socio'])) {
                    header("Location: nuevo.php?error=socio_tiene_usuario");
                    exit();
                }
            }

            // Preparar datos
            $usuario->nombre_usuario = strtolower(trim($_POST['nombre_usuario']));
            $usuario->password_hash = $_POST['password'];
            $usuario->rol = $_POST['rol'];
            $usuario->id_socio = ($_POST['rol'] == 'socio' && !empty($_POST['id_socio'])) ? $_POST['id_socio'] : null;

            // Crear usuario
            if ($usuario->crear()) {
                header("Location: listado.php?success=creado");
            } else {
                header("Location: nuevo.php?error=sistema");
            }
            break;

        case 'actualizar':
            // Validar campos obligatorios
            if (
                empty($_POST['id_usuario']) ||
                empty($_POST['nombre_usuario']) ||
                empty($_POST['rol'])
            ) {
                header("Location: listado.php?error=campos_vacios");
                exit();
            }

            $id_usuario = $_POST['id_usuario'];

            // Validar que el nombre de usuario no exista (excluyendo el usuario actual)
            if ($usuario->existeNombreUsuario($_POST['nombre_usuario'], $id_usuario)) {
                header("Location: editar.php?id=$id_usuario&error=usuario_existe");
                exit();
            }

            // Si es tipo socio, validar socio
            if ($_POST['rol'] == 'socio') {
                if (empty($_POST['id_socio'])) {
                    header("Location: editar.php?id=$id_usuario&error=socio_requerido");
                    exit();
                }

                if ($usuario->socioTieneUsuario($_POST['id_socio'], $id_usuario)) {
                    header("Location: editar.php?id=$id_usuario&error=socio_tiene_usuario");
                    exit();
                }
            }

            // Preparar datos
            $usuario->id_usuario = $id_usuario;
            $usuario->nombre_usuario = strtolower(trim($_POST['nombre_usuario']));
            $usuario->rol = $_POST['rol'];
            $usuario->id_socio = ($_POST['rol'] == 'socio' && !empty($_POST['id_socio'])) ? $_POST['id_socio'] : null;

            // Actualizar usuario
            if ($usuario->actualizar()) {
                header("Location: listado.php?success=actualizado");
            } else {
                header("Location: editar.php?id=$id_usuario&error=sistema");
            }
            break;

        case 'cambiar_password':
            // Validar campos obligatorios
            if (
                empty($_POST['id_usuario']) ||
                empty($_POST['nueva_password']) ||
                empty($_POST['confirmar_password'])
            ) {
                header("Location: listado.php?error=campos_vacios");
                exit();
            }

            $id_usuario = $_POST['id_usuario'];

            // Validar que las contraseñas coincidan
            if ($_POST['nueva_password'] !== $_POST['confirmar_password']) {
                header("Location: cambiar_password.php?id=$id_usuario&error=password_no_coincide");
                exit();
            }

            // Validar longitud mínima
            if (strlen($_POST['nueva_password']) < 6) {
                header("Location: cambiar_password.php?id=$id_usuario&error=password_corta");
                exit();
            }

            // Cambiar contraseña
            if ($usuario->cambiarPassword($id_usuario, $_POST['nueva_password'])) {
                header("Location: listado.php?success=password");
            } else {
                header("Location: cambiar_password.php?id=$id_usuario&error=sistema");
            }
            break;

        case 'baja':
            // Validar ID
            if (empty($_POST['id_usuario'])) {
                header("Location: listado.php?error=id_invalido");
                exit();
            }

            $id_usuario = $_POST['id_usuario'];

            // Dar de baja
            if ($usuario->darDeBaja($id_usuario)) {
                header("Location: listado.php?success=baja");
            } else {
                header("Location: listado.php?error=sistema");
            }
            break;

        case 'reactivar':
            // Validar ID
            if (empty($_POST['id_usuario'])) {
                header("Location: listado.php?error=id_invalido");
                exit();
            }

            $id_usuario = $_POST['id_usuario'];

            // Reactivar
            if ($usuario->reactivar($id_usuario)) {
                header("Location: listado.php?success=reactivado");
            } else {
                header("Location: listado.php?error=sistema");
            }
            break;

        default:
            header("Location: listado.php");
            break;
    }
} catch (Exception $e) {
    // En caso de error, redirigir con mensaje de error
    error_log("Error en procesar.php: " . $e->getMessage());
    header("Location: listado.php?error=sistema");
}
