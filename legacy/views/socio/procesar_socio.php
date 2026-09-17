<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Usuario.php';

// Verificar sesión y que sea SOLO socio
verificarSesion();
verificarRol(['socio']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$usuario_model = new Usuario($db);

// Procesar según la acción
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    switch ($accion) {
        case 'cambiar_password':
            // Obtener datos del formulario
            $password_actual = trim($_POST['password_actual'] ?? '');
            $password_nueva = trim($_POST['password_nueva'] ?? '');
            $password_confirmar = trim($_POST['password_confirmar'] ?? '');

            // Validaciones
            if (empty($password_actual) || empty($password_nueva) || empty($password_confirmar)) {
                header("Location: cambiar_mi_password.php?error=campos_vacios");
                exit();
            }

            // Verificar que la nueva contraseña tenga al menos 6 caracteres
            if (strlen($password_nueva) < 6) {
                header("Location: cambiar_mi_password.php?error=password_corta");
                exit();
            }

            // Verificar que las contraseñas nuevas coincidan
            if ($password_nueva !== $password_confirmar) {
                header("Location: cambiar_mi_password.php?error=password_no_coincide");
                exit();
            }

            // Obtener el usuario actual de la sesión
            $id_usuario = $_SESSION['id_usuario'];

            // Obtener el usuario de la BD
            $usuario_data = $usuario_model->obtenerPorId($id_usuario);

            if (!$usuario_data) {
                header("Location: cambiar_mi_password.php?error=sistema");
                exit();
            }

            // Verificar que la contraseña actual sea correcta
            if (!password_verify($password_actual, $usuario_data['password_hash'])) {
                header("Location: cambiar_mi_password.php?error=password_actual");
                exit();
            }

            // Cambiar la contraseña
            if ($usuario_model->cambiarPassword($id_usuario, $password_nueva)) {
                header("Location: mi_perfil.php?success=password");
                exit();
            } else {
                header("Location: cambiar_mi_password.php?error=sistema");
                exit();
            }
            break;

        default:
            header("Location: mi_perfil.php");
            exit();
    }
} else {
    // Si no es POST, redirigir
    header("Location: mi_perfil.php");
    exit();
}
