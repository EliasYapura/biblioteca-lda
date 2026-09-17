<?php
// ============================================
// FUNCIONES DE AUTENTICACIÓN
// ============================================

function verificarSesion()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['id_usuario'])) {
        header("Location: /biblioteca/views/index.php?error=sesion");
        exit();
    }
}

function verificarRol($roles_permitidos)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['rol']) || !in_array($_SESSION['rol'], $roles_permitidos)) {
        header("Location: /biblioteca/views/dashboard.php?error=permiso");
        exit();
    }
}

function cerrarSesion()
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    session_unset();
    session_destroy();
    header("Location: /biblioteca/views/index.php?logout=1");
    exit();
}

// ============================================
// MANEJO DE LOGOUT
// ============================================

if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    cerrarSesion();
}

// ============================================
// PROCESO DE LOGIN
// ============================================
// SOLO ejecutar si viene de index.php (no desde procesar.php u otros)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['usuario']) && isset($_POST['password']) && !isset($_POST['accion'])) {
    require_once __DIR__ . '/../config/database.php';

    $database = new Database();
    $db = $database->getConnection();

    $user = trim($_POST['usuario']);
    $pass = $_POST['password'];

    try {
        $query = "SELECT * FROM usuarios WHERE nombre_usuario = :user AND activo = 1";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user', $user);
        $stmt->execute();

        if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if (password_verify($pass, $row['password_hash'])) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }

                $_SESSION['id_usuario'] = $row['id_usuario'];
                $_SESSION['nombre_usuario'] = $row['nombre_usuario'];
                $_SESSION['rol'] = $row['rol'];
                $_SESSION['id_socio'] = $row['id_socio'];

                header("Location: /biblioteca/views/dashboard.php");
                exit();
            } else {
                header("Location: /biblioteca/views/index.php?error=password");
                exit();
            }
        } else {
            header("Location: /biblioteca/views/index.php?error=usuario");
            exit();
        }
    } catch (PDOException $e) {
        header("Location: /biblioteca/views/index.php?error=sistema");
        exit();
    }
}
