<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Prestamo.php';
require_once '../../models/Socio.php';
require_once '../../models/Ejemplar.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$prestamo = new Prestamo($db);

// ====================================
// CREAR PRÉSTAMO
// ====================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'crear') {

    try {
        // Validar IDs
        $id_socio = filter_var($_POST['id_socio'], FILTER_VALIDATE_INT);
        $id_ejemplar = filter_var($_POST['id_ejemplar'], FILTER_VALIDATE_INT);

        if (!$id_socio || !$id_ejemplar) {
            header("Location: nuevo.php?error=validacion");
            exit();
        }

        // Validar que el socio puede realizar préstamo
        $validacion = $prestamo->puedeRealizarPrestamo($id_socio, $id_ejemplar);

        if (!$validacion['puede']) {
            // Guardar errores en sesión para mostrarlos en el formulario
            $_SESSION['errores_prestamo'] = $validacion['errores'];
            header("Location: nuevo.php?error=no_puede_prestar&id_socio=$id_socio&id_ejemplar=$id_ejemplar");
            exit();
        }

        // Preparar datos
        $datos = [
            'id_socio' => $id_socio,
            'id_ejemplar' => $id_ejemplar,
            'tipo' => isset($_POST['tipo']) ? $_POST['tipo'] : 'normal',
            'fecha_retiro' => date('Y-m-d H:i:s'), // Fecha actual
            'id_reserva' => isset($_POST['id_reserva']) ? $_POST['id_reserva'] : null
        ];

        // Crear préstamo (con transacción incluida en el modelo)
        if ($prestamo->crear($datos)) {
            header("Location: listado.php?success=creado");
            exit();
        } else {
            header("Location: nuevo.php?error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: nuevo.php?error=sistema");
        exit();
    }
}

// ====================================
// DEVOLVER PRÉSTAMO
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'devolver') {

    try {
        // Validar ID
        $id_prestamo = filter_var($_POST['id_prestamo'], FILTER_VALIDATE_INT);

        if (!$id_prestamo) {
            header("Location: listado.php?error=sistema");
            exit();
        }

        // Obtener observación (opcional)
        $observacion = isset($_POST['observacion']) ? trim($_POST['observacion']) : '';

        // Devolver préstamo (con transacción incluida)
        // La función automáticamente sanciona si está vencido
        if ($prestamo->devolver($id_prestamo, $observacion)) {
            // Verificar si fue sancionado
            $datos_prestamo = $prestamo->obtenerPorId($id_prestamo);
            $fecha_vencimiento = new DateTime($datos_prestamo['fecha_vencimiento']);
            $fecha_devolucion = new DateTime($datos_prestamo['fecha_devolucion']);

            if (estaVencido($fecha_vencimiento, $fecha_devolucion)) {
                header("Location: listado.php?success=devuelto&sancionado=1");
            } else {
                header("Location: listado.php?success=devuelto");
            }
            exit();
        } else {
            header("Location: listado.php?error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: listado.php?error=sistema");
        exit();
    }
}

// ====================================
// RENOVAR PRÉSTAMO
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'renovar') {

    try {
        // Validar ID
        $id_prestamo = filter_var($_POST['id_prestamo'], FILTER_VALIDATE_INT);

        if (!$id_prestamo) {
            header("Location: listado.php?error=sistema");
            exit();
        }

        // Verificar si puede renovar
        $validacion = $prestamo->puedeRenovar($id_prestamo);

        if (!$validacion['puede']) {
            $_SESSION['error_renovar'] = $validacion['motivo'];
            header("Location: listado.php?error=no_puede_renovar");
            exit();
        }

        // Renovar préstamo (con transacción incluida)
        if ($prestamo->renovar($id_prestamo)) {
            header("Location: ver.php?id=$id_prestamo&success=renovado");
            exit();
        } else {
            header("Location: listado.php?error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: listado.php?error=sistema");
        exit();
    }
}

// Si llega aquí sin acción válida, redirigir
header("Location: listado.php");
exit();
