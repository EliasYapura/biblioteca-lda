<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Socio.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$socio = new Socio($db);

// ====================================
// CREAR SOCIO
// ====================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'crear') {

    try {
        // 1. Recoger y limpiar datos
        $datos = [
            'apellido' => trim($_POST['apellido']),
            'nombres' => trim($_POST['nombres']),
            'dni' => trim($_POST['dni']),
            'domicilio' => trim($_POST['domicilio']),
            'localidad' => trim($_POST['localidad']),
            'provincia' => trim($_POST['provincia']),
            'telefono' => trim($_POST['telefono']),
            'correo' => trim($_POST['correo']),
            'tipo' => $_POST['tipo'],
            'carreras_o_materias' => trim($_POST['carreras_o_materias']),
            'dni_frente_imagen' => '',
            'dni_dorso_imagen' => ''
        ];

        // 2. Validaciones backend (por seguridad, aunque también valides en frontend)
        $errores = [];

        if (empty($datos['apellido'])) $errores[] = 'apellido';
        if (empty($datos['nombres'])) $errores[] = 'nombres';
        if (empty($datos['dni']) || !preg_match('/^[0-9]{8}$/', $datos['dni'])) $errores[] = 'dni';
        if (empty($datos['correo']) || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) $errores[] = 'correo';

        if (!empty($errores)) {
            header("Location: nuevo.php?error=validacion&campos=" . implode(',', $errores));
            exit();
        }

        // 3. Verificar si el DNI ya existe
        if ($socio->dniExiste($datos['dni'])) {
            header("Location: nuevo.php?error=dni_duplicado");
            exit();
        }

        // 4. Manejo de imágenes del DNI
        $upload_dir = "../../uploads/dni/";

        // Crear la carpeta si no existe
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $imagenes_requeridas = ['dni_frente', 'dni_dorso'];
        $imagenes_cargadas = true;

        foreach ($imagenes_requeridas as $campo) {
            if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] != 0) {
                $imagenes_cargadas = false;
                break;
            }

            $ext = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));

            // Validar extensión (solo jpg/jpeg según el PDF)
            if ($ext != 'jpg' && $ext != 'jpeg') {
                header("Location: nuevo.php?error=formato_imagen");
                exit();
            }

            // Validar tamaño (máximo 5MB)
            if ($_FILES[$campo]['size'] > 5242880) {
                header("Location: nuevo.php?error=tamano_imagen");
                exit();
            }

            // Generar nombre único
            $nombre_archivo = $datos['dni'] . "_" . $campo . "_" . time() . "." . $ext;
            $ruta_destino = $upload_dir . $nombre_archivo;

            // Mover archivo
            if (move_uploaded_file($_FILES[$campo]['tmp_name'], $ruta_destino)) {
                $datos[$campo . "_imagen"] = $nombre_archivo;
            } else {
                header("Location: nuevo.php?error=subida_imagen");
                exit();
            }
        }

        // Verificar que ambas imágenes se cargaron
        if (!$imagenes_cargadas) {
            header("Location: nuevo.php?error=imagenes_requeridas");
            exit();
        }

        // 5. Guardar en BD
        if ($socio->crear($datos)) {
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
// EDITAR SOCIO
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'editar') {

    try {
        // Validar ID
        $id_socio = filter_var($_POST['id_socio'], FILTER_VALIDATE_INT);
        if (!$id_socio) {
            header("Location: listado.php?error=sistema");
            exit();
        }

        // Recoger datos (SIN las imágenes por ahora)
        $datos = [
            'apellido' => trim($_POST['apellido']),
            'nombres' => trim($_POST['nombres']),
            'dni' => trim($_POST['dni']),
            'domicilio' => trim($_POST['domicilio']),
            'localidad' => trim($_POST['localidad']),
            'provincia' => trim($_POST['provincia']),
            'telefono' => trim($_POST['telefono']),
            'correo' => trim($_POST['correo']),
            'tipo' => $_POST['tipo'],
            'carreras_o_materias' => trim($_POST['carreras_o_materias'])
        ];

        // Validaciones backend
        $errores = [];

        if (empty($datos['apellido'])) $errores[] = 'apellido';
        if (empty($datos['nombres'])) $errores[] = 'nombres';
        if (empty($datos['dni']) || !preg_match('/^[0-9]{8}$/', $datos['dni'])) $errores[] = 'dni';
        if (empty($datos['correo']) || !filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) $errores[] = 'correo';

        if (!empty($errores)) {
            header("Location: editar.php?id=$id_socio&error=validacion&campos=" . implode(',', $errores));
            exit();
        }

        // Verificar si el DNI ya existe (excluyendo el socio actual)
        if ($socio->dniExiste($datos['dni'], $id_socio)) {
            header("Location: editar.php?id=$id_socio&error=dni_duplicado");
            exit();
        }

        // Manejo de imágenes (SOLO si se suben nuevas)
        $upload_dir = "../../uploads/dni/";

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Obtener datos actuales del socio (para eliminar imágenes viejas)
        $socio_actual = $socio->obtenerPorId($id_socio);

        foreach (['dni_frente', 'dni_dorso'] as $campo) {
            // Solo procesar si se subió un archivo nuevo
            if (isset($_FILES[$campo]) && $_FILES[$campo]['error'] == 0) {
                $ext = strtolower(pathinfo($_FILES[$campo]['name'], PATHINFO_EXTENSION));

                // Validar formato
                if ($ext != 'jpg' && $ext != 'jpeg') {
                    header("Location: editar.php?id=$id_socio&error=formato_imagen");
                    exit();
                }

                // Validar tamaño (máximo 5MB)
                if ($_FILES[$campo]['size'] > 5242880) {
                    header("Location: editar.php?id=$id_socio&error=tamano_imagen");
                    exit();
                }

                $nombre_archivo = $datos['dni'] . "_" . $campo . "_" . time() . "." . $ext;
                $ruta_destino = $upload_dir . $nombre_archivo;

                if (move_uploaded_file($_FILES[$campo]['tmp_name'], $ruta_destino)) {
                    // Eliminar imagen anterior si existe
                    if (!empty($socio_actual[$campo . '_imagen'])) {
                        $ruta_anterior = $upload_dir . $socio_actual[$campo . '_imagen'];
                        if (file_exists($ruta_anterior)) {
                            unlink($ruta_anterior);
                        }
                    }

                    // SOLO AQUÍ agregamos al array $datos
                    $datos[$campo . "_imagen"] = $nombre_archivo;
                } else {
                    header("Location: editar.php?id=$id_socio&error=subida_imagen");
                    exit();
                }
            }
        }

        // Actualizar en BD
        if ($socio->actualizar($id_socio, $datos)) {
            header("Location: listado.php?success=actualizado");
            exit();
        } else {
            header("Location: editar.php?id=$id_socio&error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: editar.php?id=$id_socio&error=sistema");
        exit();
    }
}

// ====================================
// BAJA DE SOCIO
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'baja') {

    $id_socio = $_POST['id_socio'];
    $motivo = trim($_POST['motivo']);

    try {
        // Verificar si tiene préstamos activos
        if ($socio->tienePrestamosActivos($id_socio)) {
            header("Location: listado.php?error=prestamos");
            exit();
        }

        // Dar de baja
        if ($socio->darDeBaja($id_socio)) {
            // Registrar en auditoría
            $socio->registrarAuditoriaBaja($id_socio, $_SESSION['id_usuario'], $motivo);

            header("Location: listado.php?success=eliminado");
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
