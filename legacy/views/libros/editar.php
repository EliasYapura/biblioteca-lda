<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Libro.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Verificar que se recibió el ID
if (!isset($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

// Validar que el ID sea un número entero
$id_libro = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$id_libro) {
    header("Location: listado.php?error=sistema");
    exit();
}

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$libro = new Libro($db);

// Obtener datos del libro
$datos = $libro->obtenerPorId($id_libro);

// Verificar que el libro existe
if (!$datos) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}

// Mensajes de error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'isbn_duplicado':
            $mensaje = 'El ISBN ingresado ya está registrado en otro libro';
            $tipo_mensaje = 'danger';
            break;
        case 'validacion':
            $mensaje = 'Por favor complete todos los campos correctamente';
            $tipo_mensaje = 'danger';
            break;
        case 'sistema':
            $mensaje = 'Error del sistema. Intente nuevamente';
            $tipo_mensaje = 'danger';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Libro - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .required-field::after {
            content: " *";
            color: red;
        }

        .info-box {
            background-color: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include '../includes/sidebar.php'; ?>

            <!-- Contenido principal -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Editar Libro</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="listado.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Volver al listado
                        </a>
                    </div>
                </div>

                <!-- Mensajes -->
                <?php if ($mensaje): ?>
                    <div class="alert alert-<?php echo $tipo_mensaje; ?> alert-dismissible fade show" role="alert">
                        <?php echo $mensaje; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Información importante -->
                <div class="info-box">
                    <i class="bi bi-info-circle"></i>
                    <strong>Nota:</strong> Para agregar o quitar ejemplares físicos, use el botón "Gestionar Ejemplares" desde el listado. Aquí solo puede editar los datos generales del libro.
                </div>

                <!-- Formulario -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Datos del Libro</h5>
                        <small class="text-muted">Los campos marcados con (*) son obligatorios</small>
                    </div>
                    <div class="card-body">
                        <form id="formLibro" method="POST" action="procesar.php" onsubmit="return validarFormulario()">
                            <input type="hidden" name="accion" value="editar">
                            <input type="hidden" name="id_libro" value="<?php echo $datos['id_libro']; ?>">

                            <!-- Identificación del Libro -->
                            <h6 class="border-bottom pb-2 mb-3">Identificación</h6>

                            <div class="row mb-3">
                                <div class="col-md-8">
                                    <label for="titulo" class="form-label required-field">Título</label>
                                    <input type="text"
                                        class="form-control"
                                        id="titulo"
                                        name="titulo"
                                        required
                                        maxlength="200"
                                        value="<?php echo htmlspecialchars($datos['titulo']); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="isbn" class="form-label required-field">ISBN</label>
                                    <input type="text"
                                        class="form-control"
                                        id="isbn"
                                        name="isbn"
                                        required
                                        maxlength="20"
                                        value="<?php echo htmlspecialchars($datos['isbn']); ?>">
                                    <small class="text-muted">Código único del libro</small>
                                </div>
                            </div>

                            <!-- Autoría y Publicación -->
                            <h6 class="border-bottom pb-2 mb-3 mt-4">Autoría y Publicación</h6>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="autor" class="form-label required-field">Autor</label>
                                    <input type="text"
                                        class="form-control"
                                        id="autor"
                                        name="autor"
                                        required
                                        maxlength="150"
                                        value="<?php echo htmlspecialchars($datos['autor']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="editorial" class="form-label required-field">Editorial</label>
                                    <input type="text"
                                        class="form-control"
                                        id="editorial"
                                        name="editorial"
                                        required
                                        maxlength="100"
                                        value="<?php echo htmlspecialchars($datos['editorial']); ?>">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="edicion" class="form-label required-field">Edición</label>
                                    <input type="text"
                                        class="form-control"
                                        id="edicion"
                                        name="edicion"
                                        required
                                        maxlength="50"
                                        value="<?php echo htmlspecialchars($datos['edicion']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="disciplina" class="form-label required-field">Disciplina</label>
                                    <select class="form-select" id="disciplina" name="disciplina" required>
                                        <option value="">Seleccione una disciplina...</option>
                                        <?php
                                        $disciplinas = [
                                            'Informática',
                                            'Matemática',
                                            'Física',
                                            'Química',
                                            'Ingeniería',
                                            'Administración',
                                            'Economía',
                                            'Derecho',
                                            'Ciencias Sociales',
                                            'Literatura',
                                            'Historia',
                                            'Filosofía',
                                            'Biología',
                                            'Medicina',
                                            'Arquitectura',
                                            'Arte',
                                            'Educación',
                                            'Psicología',
                                            'Otro'
                                        ];
                                        foreach ($disciplinas as $disc) {
                                            $selected = ($datos['disciplina'] == $disc) ? 'selected' : '';
                                            echo "<option value=\"$disc\" $selected>$disc</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Cantidad de Ejemplares -->
                            <h6 class="border-bottom pb-2 mb-3 mt-4">Inventario</h6>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="cantidad_ejemplares" class="form-label required-field">Cantidad Total de Ejemplares</label>
                                    <input type="number"
                                        class="form-control"
                                        id="cantidad_ejemplares"
                                        name="cantidad_ejemplares"
                                        required
                                        min="0"
                                        max="999"
                                        value="<?php echo $datos['cantidad_ejemplares']; ?>"
                                        readonly>
                                    <small class="text-muted">Este campo se actualiza automáticamente según los ejemplares activos</small>
                                </div>
                                <div class="col-md-8">
                                    <div class="alert alert-warning mt-4">
                                        <i class="bi bi-exclamation-triangle"></i>
                                        <strong>Atención:</strong> La cantidad de ejemplares es de solo lectura. Para agregar o eliminar ejemplares, use la opción "Gestionar Ejemplares" desde el listado.
                                    </div>
                                </div>
                            </div>

                            <!-- Botones -->
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Guardar Cambios
                                    </button>
                                    <a href="ejemplares.php?id=<?php echo $datos['id_libro']; ?>" class="btn btn-success">
                                        <i class="bi bi-stack"></i> Gestionar Ejemplares
                                    </a>
                                    <a href="listado.php" class="btn btn-secondary">
                                        <i class="bi bi-x-circle"></i> Cancelar
                                    </a>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validar formulario antes de enviar
        function validarFormulario() {
            // Validar ISBN (básico)
            const isbn = document.getElementById('isbn').value.trim();
            if (isbn.length < 10) {
                alert('El ISBN debe tener al menos 10 caracteres');
                document.getElementById('isbn').focus();
                return false;
            }

            // Validar título
            const titulo = document.getElementById('titulo').value.trim();
            if (titulo.length < 3) {
                alert('El título debe tener al menos 3 caracteres');
                document.getElementById('titulo').focus();
                return false;
            }

            // Validar autor
            const autor = document.getElementById('autor').value.trim();
            if (autor.length < 3) {
                alert('El nombre del autor debe tener al menos 3 caracteres');
                document.getElementById('autor').focus();
                return false;
            }

            return confirm('¿Está seguro de que desea guardar los cambios en este libro?');
        }

        // Limpiar ISBN (solo permitir números, guiones y X)
        document.getElementById('isbn').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9\-X]/gi, '');
        });
    </script>
</body>

</html>