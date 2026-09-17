<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Libro.php';
require_once '../../models/Ejemplar.php'; // ← AGREGADO

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$libro = new Libro($db);
$ejemplar = new Ejemplar($db); // ← AGREGADO

// ====================================
// CREAR LIBRO
// ====================================
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'crear') {

    try {
        // Recoger y limpiar datos
        $datos = [
            'titulo' => trim($_POST['titulo']),
            'isbn' => trim($_POST['isbn']),
            'autor' => trim($_POST['autor']),
            'edicion' => trim($_POST['edicion']),
            'editorial' => trim($_POST['editorial']),
            'disciplina' => trim($_POST['disciplina']),
            'cantidad_ejemplares' => intval($_POST['cantidad_ejemplares'])
        ];

        // Validaciones backend
        $errores = [];

        if (empty($datos['titulo'])) $errores[] = 'titulo';
        if (empty($datos['isbn'])) $errores[] = 'isbn';
        if (empty($datos['autor'])) $errores[] = 'autor';
        if (empty($datos['edicion'])) $errores[] = 'edicion';
        if (empty($datos['editorial'])) $errores[] = 'editorial';
        if (empty($datos['disciplina'])) $errores[] = 'disciplina';
        if ($datos['cantidad_ejemplares'] < 1) $errores[] = 'cantidad_ejemplares';

        if (!empty($errores)) {
            header("Location: nuevo.php?error=validacion&campos=" . implode(',', $errores));
            exit();
        }

        // Verificar si el ISBN ya existe
        $libro_existente = $libro->obtenerPorIsbn($datos['isbn']);

        if ($libro_existente) {
            // El libro ya existe, actualizar cantidad e insertar ejemplares
            $db->beginTransaction();

            try {
                // Actualizar cantidad en tabla libros
                $libro->incrementarEjemplares($datos['isbn'], $datos['cantidad_ejemplares']);

                // Crear los ejemplares físicos
                for ($i = 0; $i < $datos['cantidad_ejemplares']; $i++) {
                    $ejemplar->crear([
                        'id_libro' => $libro_existente['id_libro'],
                        'codigo_ejemplar' => $datos['isbn'] . "-" . uniqid(),
                        'observacion' => 'Ingreso automático por incremento de stock'
                    ]);
                }

                $db->commit();
                header("Location: listado.php?success=cantidad_actualizada");
                exit();
            } catch (Exception $e) {
                $db->rollBack();
                header("Location: nuevo.php?error=sistema");
                exit();
            }
        } else {
            // Es un libro nuevo, crear libro y ejemplares
            $db->beginTransaction();

            try {
                // Crear libro
                $nuevo_id = $libro->crear($datos);

                if ($nuevo_id) {
                    // Crear los ejemplares físicos
                    for ($i = 1; $i <= $datos['cantidad_ejemplares']; $i++) {
                        $ejemplar->crear([
                            'id_libro' => $nuevo_id,
                            'codigo_ejemplar' => $datos['isbn'] . "-" . str_pad($i, 3, '0', STR_PAD_LEFT),
                            'observacion' => 'Nuevo ingreso'
                        ]);
                    }

                    $db->commit();
                    header("Location: listado.php?success=creado");
                    exit();
                } else {
                    $db->rollBack();
                    header("Location: nuevo.php?error=sistema");
                    exit();
                }
            } catch (Exception $e) {
                $db->rollBack();
                header("Location: nuevo.php?error=sistema");
                exit();
            }
        }
    } catch (Exception $e) {
        header("Location: nuevo.php?error=sistema");
        exit();
    }
}

// ====================================
// EDITAR LIBRO
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'editar') {

    try {
        // Validar ID
        $id_libro = filter_var($_POST['id_libro'], FILTER_VALIDATE_INT);
        if (!$id_libro) {
            header("Location: listado.php?error=sistema");
            exit();
        }

        // Recoger datos
        $datos = [
            'titulo' => trim($_POST['titulo']),
            'isbn' => trim($_POST['isbn']),
            'autor' => trim($_POST['autor']),
            'edicion' => trim($_POST['edicion']),
            'editorial' => trim($_POST['editorial']),
            'disciplina' => trim($_POST['disciplina']),
            'cantidad_ejemplares' => intval($_POST['cantidad_ejemplares'])
        ];

        // Validaciones backend
        $errores = [];

        if (empty($datos['titulo'])) $errores[] = 'titulo';
        if (empty($datos['isbn'])) $errores[] = 'isbn';
        if (empty($datos['autor'])) $errores[] = 'autor';
        if (empty($datos['edicion'])) $errores[] = 'edicion';
        if (empty($datos['editorial'])) $errores[] = 'editorial';
        if (empty($datos['disciplina'])) $errores[] = 'disciplina';
        if ($datos['cantidad_ejemplares'] < 0) $errores[] = 'cantidad_ejemplares';

        if (!empty($errores)) {
            header("Location: editar.php?id=$id_libro&error=validacion&campos=" . implode(',', $errores));
            exit();
        }

        // Verificar si el ISBN ya existe (excluyendo el libro actual)
        if ($libro->isbnExiste($datos['isbn'], $id_libro)) {
            header("Location: editar.php?id=$id_libro&error=isbn_duplicado");
            exit();
        }

        // Actualizar en BD
        if ($libro->actualizar($id_libro, $datos)) {
            // Sincronizar cantidad real con ejemplares activos
            $ejemplar->actualizarCantidadEnLibro($id_libro);

            header("Location: listado.php?success=actualizado");
            exit();
        } else {
            header("Location: editar.php?id=$id_libro&error=sistema");
            exit();
        }
    } catch (Exception $e) {
        header("Location: editar.php?id=$id_libro&error=sistema");
        exit();
    }
}

// ====================================
// BAJA DE LIBRO
// ====================================
else if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion']) && $_POST['accion'] == 'baja') {

    $id_libro = filter_var($_POST['id_libro'], FILTER_VALIDATE_INT);
    $motivo = trim($_POST['motivo']);

    if (!$id_libro) {
        header("Location: listado.php?error=sistema");
        exit();
    }

    try {
        // Verificar si tiene ejemplares prestados o reservados
        if ($libro->tieneEjemplaresPrestadosOReservados($id_libro)) {
            header("Location: listado.php?error=ejemplares_prestados");
            exit();
        }

        // Dar de baja
        if ($libro->darDeBaja($id_libro)) {
            // Registrar en auditoría
            $libro->registrarAuditoriaBaja($id_libro, $_SESSION['id_usuario'], $motivo);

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
