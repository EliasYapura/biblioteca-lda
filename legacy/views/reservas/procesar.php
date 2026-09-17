<?php
error_log("=== PROCESAR.PHP EJECUTADO ===");
error_log("Método: " . ($_SERVER['REQUEST_METHOD'] ?? 'NO DEFINIDO'));
error_log("POST vacío: " . (empty($_POST) ? 'SÍ' : 'NO'));

session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Reserva.php';
require_once '../../models/Socio.php';
require_once '../../models/Ejemplar.php';
require_once '../../utils/fecha_helper.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$reserva = new Reserva($db);


// ====================================
// CREAR RESERVA
// ====================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'crear') {

    try {

        // DEBUGGING - BORRAR DESPUÉS
        error_log("=== DEBUG RESERVA ===");
        error_log("POST completo: " . print_r($_POST, true));
        error_log("id_socio recibido: " . ($_POST['id_socio'] ?? 'NO EXISTE'));
        error_log("id_ejemplar recibido: " . ($_POST['id_ejemplar'] ?? 'NO EXISTE'));
        error_log("fecha_inicio: " . ($_POST['fecha_inicio'] ?? 'NO EXISTE'));
        error_log("fecha_fin: " . ($_POST['fecha_fin'] ?? 'NO EXISTE'));
        error_log("==================");

        // Validar IDs
        $id_socio = filter_var($_POST['id_socio'], FILTER_VALIDATE_INT);
        $id_ejemplar = filter_var($_POST['id_ejemplar'], FILTER_VALIDATE_INT);

        if (!$id_socio || !$id_ejemplar) {
            header("Location: nuevo.php?error=validacion");
            exit();
        }

        // Validar fechas
        $fecha_inicio = $_POST['fecha_inicio'];
        $fecha_fin = $_POST['fecha_fin'];

        if (empty($fecha_inicio) || empty($fecha_fin)) {
            header("Location: nuevo.php?error=validacion");
            exit();
        }

        // Convertir a objetos DateTime para validación
        $fecha_inicio_dt = DateTime::createFromFormat('Y-m-d', $fecha_inicio);
        $fecha_fin_dt = DateTime::createFromFormat('Y-m-d', $fecha_fin);

        if (!$fecha_inicio_dt || !$fecha_fin_dt) {
            header("Location: nuevo.php?error=fechas_invalidas");
            exit();
        }

        // Validar que fecha_inicio >= hoy
        $hoy = new DateTime();
        $hoy->setTime(0, 0, 0);

        if ($fecha_inicio_dt < $hoy) {
            header("Location: nuevo.php?error=fechas_invalidas");
            exit();
        }

        // Validar que fecha_fin > fecha_inicio
        if ($fecha_fin_dt <= $fecha_inicio_dt) {
            header("Location: nuevo.php?error=fechas_invalidas");
            exit();
        }

        // Validar que el socio puede realizar la reserva
        $validacion = $reserva->puedeRealizarReserva($id_socio, $id_ejemplar, $fecha_inicio_dt, $fecha_fin_dt);

        if (!$validacion['puede']) {
            // Guardar errores en sesión para mostrarlos en el formulario
            $_SESSION['errores_reserva'] = $validacion['errores'];
            header("Location: nuevo.php?error=no_puede_reservar&id_socio=$id_socio&id_ejemplar=$id_ejemplar");
            exit();
        }

        // Preparar datos
        $datos = [
            'id_socio' => $id_socio,
            'id_ejemplar' => $id_ejemplar,
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin' => $fecha_fin
        ];

        // Crear reserva (con transacción incluida en el modelo)
        if ($reserva->crear($datos)) {
            header("Location: listado.php?success=creado");
            exit();
        } else {
            header("Location: nuevo.php?error=sistema");
            exit();
        }
    } catch (Exception $e) {
        error_log("Error en crear reserva: " . $e->getMessage());
        header("Location: nuevo.php?error=sistema");
        exit();
    }
}

// ====================================
// EJECUTAR RESERVA (Convertir a préstamo)
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'ejecutar') {

    try {
        // Validar ID
        $id_reserva = filter_var($_POST['id_reserva'], FILTER_VALIDATE_INT);

        if (!$id_reserva) {
            header("Location: listado.php?error=sistema");
            exit();
        }

        // Obtener datos de la reserva
        $datos_reserva = $reserva->obtenerPorId($id_reserva);

        if (!$datos_reserva || $datos_reserva['estado'] != 'pendiente') {
            $_SESSION['error_ejecutar'] = 'La reserva no está en estado pendiente';
            header("Location: listado.php?error=no_puede_ejecutar");
            exit();
        }

        // Verificar que no tenga préstamos vencidos al momento de retirar
        require_once '../../models/Prestamo.php';
        $prestamo = new Prestamo($db);

        if ($prestamo->tienePrestamosVencidos($datos_reserva['id_socio'])) {
            // Cancelar la reserva automáticamente
            $reserva->cancelar($id_reserva, 'El socio tiene préstamos vencidos al momento de retirar los libros');

            $_SESSION['error_ejecutar'] = 'El socio tiene préstamos vencidos. La reserva ha sido cancelada automáticamente';
            header("Location: listado.php?error=socio_vencidos");
            exit();
        }

        // Ejecutar reserva (convertir a préstamo)
        if ($reserva->ejecutar($id_reserva)) {
            header("Location: listado.php?success=ejecutado");
            exit();
        } else {
            header("Location: listado.php?error=sistema");
            exit();
        }
    } catch (Exception $e) {
        error_log("Error en ejecutar reserva: " . $e->getMessage());
        header("Location: listado.php?error=sistema");
        exit();
    }
}

// ====================================
// CANCELAR RESERVA
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'cancelar') {

    try {
        // Validar ID
        $id_reserva = filter_var($_POST['id_reserva'], FILTER_VALIDATE_INT);

        if (!$id_reserva) {
            header("Location: listado.php?error=sistema");
            exit();
        }

        // Obtener motivo
        $motivo = isset($_POST['motivo']) ? trim($_POST['motivo']) : '';

        if (empty($motivo)) {
            $_SESSION['error_cancelar'] = 'Debe especificar un motivo de cancelación';
            header("Location: listado.php?error=motivo_requerido");
            exit();
        }

        // Cancelar reserva (con transacción incluida)
        if ($reserva->cancelar($id_reserva, $motivo)) {
            header("Location: listado.php?success=cancelado");
            exit();
        } else {
            header("Location: listado.php?error=sistema");
            exit();
        }
    } catch (Exception $e) {
        error_log("Error en cancelar reserva: " . $e->getMessage());
        header("Location: listado.php?error=sistema");
        exit();
    }
}

// Si llega aquí sin acción válida, redirigir
header("Location: listado.php");
exit();
