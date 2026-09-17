<?php
session_start();
require_once '../../utils/auth.php';
require_once '../../config/database.php';
require_once '../../models/Socio.php';

// Verificar sesión y permisos
verificarSesion();
verificarRol(['administrador', 'operador']);

// Verificar que se recibió el ID y que sea válido
if (!isset($_GET['id'])) {
    header("Location: listado.php");
    exit();
}

// Validar que el ID sea un número entero
$id_socio = filter_var($_GET['id'], FILTER_VALIDATE_INT);
if (!$id_socio) {
    header("Location: listado.php?error=sistema");
    exit();
}

// Conexión a BD
$database = new Database();
$db = $database->getConnection();
$socio = new Socio($db);

// Obtener datos del socio
$datos_socio = $socio->obtenerPorId($id_socio);

// Verificar que el socio existe
if (!$datos_socio) {
    header("Location: listado.php?error=no_encontrado");
    exit();
}

// Mensajes de error
$mensaje = '';
$tipo_mensaje = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'dni_duplicado':
            $mensaje = 'El DNI ingresado ya está registrado en el sistema';
            $tipo_mensaje = 'danger';
            break;
        case 'formato_imagen':
            $mensaje = 'Las imágenes deben estar en formato JPG/JPEG';
            $tipo_mensaje = 'danger';
            break;
        case 'tamano_imagen':
            $mensaje = 'Las imágenes no deben superar los 5MB';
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
    <title>Editar Socio - Biblioteca</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        .preview-container {
            margin-top: 10px;
            max-width: 300px;
        }

        .preview-container img {
            max-width: 100%;
            height: auto;
            border: 2px solid #ddd;
            border-radius: 5px;
            padding: 5px;
        }

        .required-field::after {
            content: " *";
            color: red;
        }

        .imagen-actual {
            padding: 10px;
            background-color: #f8f9fa;
            border-radius: 5px;
            margin-bottom: 10px;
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
                    <h1 class="h2">Editar Socio</h1>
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

                <!-- Formulario -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Datos del Socio</h5>
                        <small class="text-muted">Los campos marcados con (*) son obligatorios</small>
                    </div>
                    <div class="card-body">
                        <form id="formSocio" method="POST" action="procesar.php" enctype="multipart/form-data" onsubmit="return validarFormulario()">
                            <input type="hidden" name="accion" value="editar">
                            <input type="hidden" name="id_socio" value="<?php echo $datos_socio['id_socio']; ?>">

                            <!-- Datos Personales -->
                            <h6 class="border-bottom pb-2 mb-3">Datos Personales</h6>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="apellido" class="form-label required-field">Apellido</label>
                                    <input type="text"
                                        class="form-control"
                                        id="apellido"
                                        name="apellido"
                                        required
                                        maxlength="100"
                                        value="<?php echo htmlspecialchars($datos_socio['apellido']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="nombres" class="form-label required-field">Nombres</label>
                                    <input type="text"
                                        class="form-control"
                                        id="nombres"
                                        name="nombres"
                                        required
                                        maxlength="100"
                                        value="<?php echo htmlspecialchars($datos_socio['nombres']); ?>">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="dni" class="form-label required-field">DNI</label>
                                    <input type="text"
                                        class="form-control"
                                        id="dni"
                                        name="dni"
                                        required
                                        pattern="[0-9]{8}"
                                        maxlength="8"
                                        value="<?php echo htmlspecialchars($datos_socio['dni']); ?>">
                                    <small class="text-muted">8 dígitos sin puntos</small>
                                </div>
                                <div class="col-md-4">
                                    <label for="telefono" class="form-label required-field">Teléfono</label>
                                    <input type="tel"
                                        class="form-control"
                                        id="telefono"
                                        name="telefono"
                                        required
                                        maxlength="20"
                                        value="<?php echo htmlspecialchars($datos_socio['telefono']); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="correo" class="form-label required-field">Correo Electrónico</label>
                                    <input type="email"
                                        class="form-control"
                                        id="correo"
                                        name="correo"
                                        required
                                        maxlength="100"
                                        value="<?php echo htmlspecialchars($datos_socio['correo']); ?>">
                                </div>
                            </div>

                            <!-- Domicilio -->
                            <h6 class="border-bottom pb-2 mb-3 mt-4">Domicilio</h6>

                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label for="domicilio" class="form-label required-field">Dirección</label>
                                    <input type="text"
                                        class="form-control"
                                        id="domicilio"
                                        name="domicilio"
                                        required
                                        maxlength="200"
                                        value="<?php echo htmlspecialchars($datos_socio['domicilio']); ?>">
                                </div>
                            </div>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="localidad" class="form-label required-field">Localidad</label>
                                    <input type="text"
                                        class="form-control"
                                        id="localidad"
                                        name="localidad"
                                        required
                                        maxlength="100"
                                        value="<?php echo htmlspecialchars($datos_socio['localidad']); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label for="provincia" class="form-label required-field">Provincia</label>
                                    <select class="form-select" id="provincia" name="provincia" required>
                                        <option value="">Seleccione...</option>
                                        <?php
                                        $provincias = [
                                            'Buenos Aires',
                                            'CABA',
                                            'Catamarca',
                                            'Chaco',
                                            'Chubut',
                                            'Córdoba',
                                            'Corrientes',
                                            'Entre Ríos',
                                            'Formosa',
                                            'Jujuy',
                                            'La Pampa',
                                            'La Rioja',
                                            'Mendoza',
                                            'Misiones',
                                            'Neuquén',
                                            'Río Negro',
                                            'Salta',
                                            'San Juan',
                                            'San Luis',
                                            'Santa Cruz',
                                            'Santa Fe',
                                            'Santiago del Estero',
                                            'Tierra del Fuego',
                                            'Tucumán'
                                        ];
                                        foreach ($provincias as $prov) {
                                            $selected = ($datos_socio['provincia'] == $prov) ? 'selected' : '';
                                            echo "<option value=\"$prov\" $selected>$prov</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Tipo de Socio -->
                            <h6 class="border-bottom pb-2 mb-3 mt-4">Tipo de Socio</h6>

                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="tipo" class="form-label required-field">Tipo</label>
                                    <select class="form-select" id="tipo" name="tipo" required onchange="mostrarCampoTipo()">
                                        <option value="">Seleccione...</option>
                                        <option value="alumno" <?php echo ($datos_socio['tipo'] == 'alumno') ? 'selected' : ''; ?>>Alumno</option>
                                        <option value="profesor" <?php echo ($datos_socio['tipo'] == 'profesor') ? 'selected' : ''; ?>>Profesor</option>
                                    </select>
                                </div>
                                <div class="col-md-8" id="contenedor_carreras_materias" style="<?php echo (!empty($datos_socio['tipo'])) ? 'display: block;' : 'display: none;'; ?>">
                                    <label for="carreras_o_materias" class="form-label required-field">
                                        <span id="label_carreras_materias">
                                            <?php echo ($datos_socio['tipo'] == 'alumno') ? 'Carreras' : 'Materias a cargo'; ?>
                                        </span>
                                    </label>
                                    <textarea class="form-control"
                                        id="carreras_o_materias"
                                        name="carreras_o_materias"
                                        rows="3"><?php echo htmlspecialchars($datos_socio['carreras_o_materias']); ?></textarea>
                                    <small class="text-muted" id="help_carreras_materias">
                                        <?php echo ($datos_socio['tipo'] == 'alumno') ? 'Indique en qué carrera/s está inscripto' : 'Indique qué materia/s tiene a cargo'; ?>
                                    </small>
                                </div>
                            </div>

                            <!-- Imágenes del DNI -->
                            <h6 class="border-bottom pb-2 mb-3 mt-4">Imágenes del DNI</h6>
                            <p class="text-muted small">Deje los campos vacíos si no desea cambiar las imágenes actuales</p>

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="dni_frente" class="form-label">DNI Frente</label>

                                    <!-- Mostrar imagen actual si existe -->
                                    <?php if (!empty($datos_socio['dni_frente_imagen'])): ?>
                                        <div class="imagen-actual">
                                            <strong>Imagen actual:</strong><br>
                                            <img src="../../uploads/dni/<?php echo htmlspecialchars($datos_socio['dni_frente_imagen']); ?>"
                                                alt="DNI Frente"
                                                style="max-width: 200px; margin-top: 10px;">
                                            <p class="mb-0 mt-2 small text-muted">
                                                <i class="bi bi-info-circle"></i> Suba una nueva imagen solo si desea reemplazarla
                                            </p>
                                        </div>
                                    <?php endif; ?>

                                    <input type="file"
                                        class="form-control"
                                        id="dni_frente"
                                        name="dni_frente"
                                        accept=".jpg,.jpeg"
                                        onchange="previsualizarImagen(this, 'preview_frente')">
                                    <small class="text-muted">Formato: JPG/JPEG - Máximo 5MB</small>
                                    <div id="preview_frente" class="preview-container"></div>
                                </div>
                                <div class="col-md-6">
                                    <label for="dni_dorso" class="form-label">DNI Dorso</label>

                                    <!-- Mostrar imagen actual si existe -->
                                    <?php if (!empty($datos_socio['dni_dorso_imagen'])): ?>
                                        <div class="imagen-actual">
                                            <strong>Imagen actual:</strong><br>
                                            <img src="../../uploads/dni/<?php echo htmlspecialchars($datos_socio['dni_dorso_imagen']); ?>"
                                                alt="DNI Dorso"
                                                style="max-width: 200px; margin-top: 10px;">
                                            <p class="mb-0 mt-2 small text-muted">
                                                <i class="bi bi-info-circle"></i> Suba una nueva imagen solo si desea reemplazarla
                                            </p>
                                        </div>
                                    <?php endif; ?>

                                    <input type="file"
                                        class="form-control"
                                        id="dni_dorso"
                                        name="dni_dorso"
                                        accept=".jpg,.jpeg"
                                        onchange="previsualizarImagen(this, 'preview_dorso')">
                                    <small class="text-muted">Formato: JPG/JPEG - Máximo 5MB</small>
                                    <div id="preview_dorso" class="preview-container"></div>
                                </div>
                            </div>

                            <!-- Botones -->
                            <div class="row mt-4">
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-save"></i> Guardar Cambios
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
        // Mostrar campo de carreras o materias según el tipo
        function mostrarCampoTipo() {
            const tipo = document.getElementById('tipo').value;
            const contenedor = document.getElementById('contenedor_carreras_materias');
            const label = document.getElementById('label_carreras_materias');
            const help = document.getElementById('help_carreras_materias');
            const campo = document.getElementById('carreras_o_materias');

            if (tipo === 'alumno') {
                contenedor.style.display = 'block';
                label.textContent = 'Carreras';
                help.textContent = 'Indique en qué carrera/s está inscripto';
                campo.required = true;
                campo.placeholder = 'Ej: Ingeniería en Sistemas, Licenciatura en Administración';
            } else if (tipo === 'profesor') {
                contenedor.style.display = 'block';
                label.textContent = 'Materias a cargo';
                help.textContent = 'Indique qué materia/s tiene a cargo';
                campo.required = true;
                campo.placeholder = 'Ej: Programación I, Base de Datos';
            } else {
                contenedor.style.display = 'none';
                campo.required = false;
            }
        }

        // Previsualizar imágenes antes de subir
        function previsualizarImagen(input, previewId) {
            const preview = document.getElementById(previewId);

            if (input.files && input.files[0]) {
                // Validar tamaño (5MB = 5242880 bytes)
                if (input.files[0].size > 5242880) {
                    alert('La imagen no debe superar los 5MB');
                    input.value = '';
                    preview.innerHTML = '';
                    return;
                }

                // Validar formato
                const fileName = input.files[0].name.toLowerCase();
                if (!fileName.endsWith('.jpg') && !fileName.endsWith('.jpeg')) {
                    alert('Solo se permiten archivos JPG/JPEG');
                    input.value = '';
                    preview.innerHTML = '';
                    return;
                }

                // Mostrar preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = '<strong>Nueva imagen:</strong><br><img src="' + e.target.result + '" alt="Preview">';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Validar formulario antes de enviar
        function validarFormulario() {
            // Validar DNI (8 dígitos)
            const dni = document.getElementById('dni').value;
            if (!/^[0-9]{8}$/.test(dni)) {
                alert('El DNI debe tener exactamente 8 dígitos numéricos');
                document.getElementById('dni').focus();
                return false;
            }

            // Validar email
            const correo = document.getElementById('correo').value;
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(correo)) {
                alert('Ingrese un correo electrónico válido');
                document.getElementById('correo').focus();
                return false;
            }

            // Validar que se seleccionó un tipo
            const tipo = document.getElementById('tipo').value;
            if (tipo === '') {
                alert('Debe seleccionar el tipo de socio');
                document.getElementById('tipo').focus();
                return false;
            }

            // Validar campo de carreras/materias según el tipo
            if (tipo === 'alumno' || tipo === 'profesor') {
                const carrerasMaterias = document.getElementById('carreras_o_materias').value.trim();
                if (carrerasMaterias === '') {
                    alert('Debe indicar las ' + (tipo === 'alumno' ? 'carreras' : 'materias'));
                    document.getElementById('carreras_o_materias').focus();
                    return false;
                }
            }

            return true;
        }

        // Validación en tiempo real del DNI (solo números)
        document.getElementById('dni').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });

        // Validación en tiempo real del teléfono
        document.getElementById('telefono').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9\-\+\(\)\s]/g, '');
        });
    </script>
</body>

</html>