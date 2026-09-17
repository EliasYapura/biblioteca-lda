<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Ejemplar.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$ejemplar = new Ejemplar($db);

// Verificar que venga el ID del libro
if (!isset($_POST['id_libro'])) {
    header("Location: listado.php");
    exit();
}

$id_libro = filter_var($_POST['id_libro'], FILTER_VALIDATE_INT);
if (!$id_libro) {
    header("Location: listado.php?error=sistema");
    exit();
}

// ====================================
// CREAR EJEMPLAR
// ====================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'crear') {

    try {
        // Recoger y limpiar datos
        $datos = [
            'id_libro' => $id_libro,
            'codigo_ejemplar' => trim($_POST['codigo_ejemplar']),
            'observacion' => trim($_POST['observacion'])
        ];

        // Validaciones backend
        $errores = [];

        if (empty($datos['codigo_ejemplar'])) {
            $errores[] = 'codigo_ejemplar';
        }
        if (empty($datos['observacion'])) {
            $errores[] = 'observacion';
        }

        if (!empty($errores)) {
            header("Location: ejemplares.php?id=$id_libro&error=validacion");
            exit();
        }

        // Verificar que el código no exista
        if ($ejemplar->codigoExiste($datos['codigo_ejemplar'])) {
            header("Location: ejemplares.php?id=$id_libro&error=codigo_duplicado");
            exit();
        }

        // Usar transacción para crear ejemplar y actualizar cantidad en libro
        $db->beginTransaction();

        try {
            // Crear ejemplar
            if ($ejemplar->crear($datos)) {
                // Actualizar cantidad de ejemplares en la tabla libros
                $ejemplar->actualizarCantidadEnLibro($id_libro);

                $db->commit();
                header("Location: ejemplares.php?id=$id_libro&success=creado");
                exit();
            } else {
                $db->rollBack();
                header("Location: ejemplares.php?id=$id_libro&error=sistema");
                exit();
            }
        } catch (Exception $e) {
            $db->rollBack();
            header("Location: ejemplares.php?id=$id_libro&error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: ejemplares.php?id=$id_libro&error=sistema");
        exit();
    }
}

// ====================================
// EDITAR EJEMPLAR
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'editar') {

    try {
        // Validar ID del ejemplar
        $id_ejemplar = filter_var($_POST['id_ejemplar'], FILTER_VALIDATE_INT);
        if (!$id_ejemplar) {
            header("Location: ejemplares.php?id=$id_libro&error=sistema");
            exit();
        }

        // Recoger datos
        $datos = [
            'observacion' => trim($_POST['observacion'])
        ];

        // Validaciones backend
        if (empty($datos['observacion'])) {
            header("Location: ejemplares.php?id=$id_libro&error=validacion");
            exit();
        }

        // Actualizar ejemplar
        if ($ejemplar->actualizar($id_ejemplar, $datos)) {
            header("Location: ejemplares.php?id=$id_libro&success=actualizado");
            exit();
        } else {
            header("Location: ejemplares.php?id=$id_libro&error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: ejemplares.php?id=$id_libro&error=sistema");
        exit();
    }
}

// ====================================
// BAJA DE EJEMPLAR
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'baja') {

    $id_ejemplar = filter_var($_POST['id_ejemplar'], FILTER_VALIDATE_INT);
    $motivo = trim($_POST['motivo']);

    if (!$id_ejemplar) {
        header("Location: ejemplares.php?id=$id_libro&error=sistema");
        exit();
    }

    try {
        // Verificar si está prestado
        if ($ejemplar->estaPrestado($id_ejemplar)) {
            header("Location: ejemplares.php?id=$id_libro&error=prestado");
            exit();
        }

        // Verificar si está reservado
        if ($ejemplar->estaReservado($id_ejemplar)) {
            header("Location: ejemplares.php?id=$id_libro&error=prestado");
            exit();
        }

        // Usar transacción para dar de baja y actualizar cantidad
        $db->beginTransaction();

        try {
            // Dar de baja
            if ($ejemplar->darDeBaja($id_ejemplar)) {
                // Registrar en auditoría
                $ejemplar->registrarAuditoriaBaja($id_ejemplar, $_SESSION['id_usuario'], $motivo);

                // Actualizar cantidad de ejemplares en la tabla libros
                $ejemplar->actualizarCantidadEnLibro($id_libro);

                $db->commit();
                header("Location: ejemplares.php?id=$id_libro&success=eliminado");
                exit();
            } else {
                $db->rollBack();
                header("Location: ejemplares.php?id=$id_libro&error=sistema");
                exit();
            }
        } catch (Exception $e) {
            $db->rollBack();
            header("Location: ejemplares.php?id=$id_libro&error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: ejemplares.php?id=$id_libro&error=sistema");
        exit();
    }
}

// Si llega aquí sin acción válida, redirigir
header("Location: ejemplares.php?id=$id_libro");
exit();
