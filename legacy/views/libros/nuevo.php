<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Libro.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Mensajes de error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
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
    <title>Nuevo Libro - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .required-field::after {
            content: " *";
            color: red;
        }

        .info-box {
            background-color: #e7f3ff;
            border-left: 4px solid #0d6efd;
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
                    <h1 class="h2">Nuevo Libro</h1>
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
                    <strong>Nota importante:</strong> Si el ISBN ya existe en el sistema, se actualizará automáticamente la cantidad de ejemplares del libro existente.
                </div>

                <!-- Formulario -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Datos del Libro</h5>
                        <small class="text-muted">Los campos marcados con (*) son obligatorios</small>
                    </div>
                    <div class="card-body">
                        <form id="formLibro" method="POST" action="procesar.php" onsubmit="return validarFormulario()">
                            <input type="hidden" name="accion" value="crear">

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
                                        placeholder="Ingrese el título completo del libro">
                                </div>
                                <div class="col-md-4">
                                    <label for="isbn" class="form-label required-field">ISBN</label>
                                    <input type="text"
                                        class="form-control"
                                        id="isbn"
                                        name="isbn"
                                        required
                                        maxlength="20"
                                        placeholder="978-3-16-148410-0">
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
                                        placeholder="Nombre del autor">
                                </div>
                                <div class="col-md-6">
                                    <label for="editorial" class="form-label required-field">Editorial</label>
                                    <input type="text"
                                        class="form-control"
                                        id="editorial"
                                        name="editorial"
                                        required
                                        maxlength="100"
                                        placeholder="Nombre de la editorial">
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
                                        placeholder="Ej: 1ra Edición, 2da Edición Revisada">
                                </div>
                                <div class="col-md-6">
                                    <label for="disciplina" class="form-label required-field">Disciplina</label>
                                    <select class="form-select" id="disciplina" name="disciplina" required>
                                        <option value="">Seleccione una disciplina...</option>
                                        <option value="Informática">Informática</option>
                                        <option value="Matemática">Matemática</option>
                                        <option value="Física">Física</option>
                                        <option value="Química">Química</option>
                                        <option value="Ingeniería">Ingeniería</option>
                                        <option value="Administración">Administración</option>
                                        <option value="Economía">Economía</option>
                                        <option value="Derecho">Derecho</option>
                                        <option value="Ciencias Sociales">Ciencias Sociales</option>
                                        <option value="Literatura">Literatura</option>
                                        <option value="Historia">Historia</option>
                                        <option value="Filosofía">Filosofía</option>
                                        <option value="Biología">Biología</option>
                                        <option value="Medicina">Medicina</option>
                                        <option value="Arquitectura">Arquitectura</option>
                                        <option value="Arte">Arte</option>
                                        <option value="Educación">Educación</option>
                                        <option value="Psicología">Psicología</option>
                                        <option value="Otro">Otro</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Cantidad de Ejemplares -->
                            <h6 class="border-bottom pb-2 mb-3 mt-4">Inventario</h6>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="cantidad_ejemplares" class="form-label required-field">Cantidad de Ejemplares</label>
                                    <input type="number"
                                        class="form-control"
                                        id="cantidad_ejemplares"
                                        name="cantidad_ejemplares"
                                        required
                                        min="1"
                                        max="999"
                                        value="1"
                                        placeholder="1">
                                    <small class="text-muted">¿Cuántos ejemplares físicos ingresan?</small>
                                </div>
                                <div class="col-md-8">
                                    <div class="alert alert-info mt-4">
                                        <i class="bi bi-lightbulb"></i>
                                        <strong>Importante:</strong> Se crearán automáticamente los registros de ejemplares con códigos únicos. Luego podrá gestionar cada ejemplar individualmente.
                                    </div>
                                </div>
                            </div>

                            <!-- Botones -->
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Guardar Libro
                                    </button>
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
            // Validar ISBN (básico, puede ser más complejo)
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

            // Validar cantidad de ejemplares
            const cantidad = parseInt(document.getElementById('cantidad_ejemplares').value);
            if (cantidad < 1 || cantidad > 999) {
                alert('La cantidad de ejemplares debe ser entre 1 y 999');
                document.getElementById('cantidad_ejemplares').focus();
                return false;
            }

            return true;
        }

        // Limpiar ISBN (solo permitir números, guiones y X)
        document.getElementById('isbn').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9\-X]/gi, '');
        });

        // Validar cantidad en tiempo real
        document.getElementById('cantidad_ejemplares').addEventListener('input', function(e) {
            const valor = parseInt(this.value);
            if (valor < 1) {
                this.value = 1;
            } else if (valor > 999) {
                this.value = 999;
            }
        });

        // Capitalizar primera letra del título
        document.getElementById('titulo').addEventListener('blur', function(e) {
            if (this.value.length > 0) {
                this.value = this.value.charAt(0).toUpperCase() + this.value.slice(1);
            }
        });
    </script>
</body>

</html>