{{--
    Formulario compartido entre alta (create) y edición (edit) de socios. No trae valores
    ni errores del servidor: resources/js/paginas/socios/formulario.js lo completa con
    GET /api/v1/socios/{id} al editar y marca los errores que devuelve la API.
    Parámetro: $esEdicion.
--}}
@php
    $provincias = [
        'Buenos Aires' => 'Buenos Aires', 'CABA' => 'Ciudad Autónoma de Buenos Aires', 'Catamarca' => 'Catamarca',
        'Chaco' => 'Chaco', 'Chubut' => 'Chubut', 'Córdoba' => 'Córdoba', 'Corrientes' => 'Corrientes',
        'Entre Ríos' => 'Entre Ríos', 'Formosa' => 'Formosa', 'Jujuy' => 'Jujuy', 'La Pampa' => 'La Pampa',
        'La Rioja' => 'La Rioja', 'Mendoza' => 'Mendoza', 'Misiones' => 'Misiones', 'Neuquén' => 'Neuquén',
        'Río Negro' => 'Río Negro', 'Salta' => 'Salta', 'San Juan' => 'San Juan', 'San Luis' => 'San Luis',
        'Santa Cruz' => 'Santa Cruz', 'Santa Fe' => 'Santa Fe', 'Santiago del Estero' => 'Santiago del Estero',
        'Tierra del Fuego' => 'Tierra del Fuego', 'Tucumán' => 'Tucumán',
    ];
@endphp

<h6 class="border-bottom pb-2 mb-3">Datos Personales</h6>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="apellido" class="form-label">Apellido *</label>
        <input type="text" id="apellido" name="apellido" maxlength="100" required class="form-control">
    </div>
    <div class="col-md-6">
        <label for="nombres" class="form-label">Nombres *</label>
        <input type="text" id="nombres" name="nombres" maxlength="100" required class="form-control">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="dni" class="form-label">DNI *</label>
        <input type="text" id="dni" name="dni" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" required
            placeholder="8 dígitos sin puntos" class="form-control">
    </div>
    <div class="col-md-4">
        <label for="telefono" class="form-label">Teléfono *</label>
        <input type="text" id="telefono" name="telefono" maxlength="20" required class="form-control">
    </div>
    <div class="col-md-4">
        <label for="correo" class="form-label">Correo Electrónico *</label>
        <input type="email" id="correo" name="correo" maxlength="100" required class="form-control">
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Domicilio</h6>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="domicilio" class="form-label">Dirección *</label>
        <input type="text" id="domicilio" name="domicilio" maxlength="200" required placeholder="Calle y número" class="form-control">
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="localidad" class="form-label">Localidad *</label>
        <input type="text" id="localidad" name="localidad" maxlength="100" required class="form-control">
    </div>
    <div class="col-md-6">
        <label for="provincia" class="form-label">Provincia *</label>
        <select id="provincia" name="provincia" required class="form-select">
            <option value="">Seleccionar...</option>
            @foreach ($provincias as $valor => $etiqueta)
                {{-- En el alta se propone la provincia de la sede. --}}
                <option value="{{ $valor }}" @selected(! $esEdicion && $valor === 'Santa Cruz')>{{ $etiqueta }}</option>
            @endforeach
        </select>
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Tipo de Socio</h6>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="tipo" class="form-label">Tipo *</label>
        <select id="tipo" name="tipo" required class="form-select">
            <option value="">Seleccionar...</option>
            <option value="alumno">Alumno</option>
            <option value="profesor">Profesor</option>
        </select>
    </div>
    <div class="col-md-8" id="contenedor_carreras_materias">
        <label for="carreras_o_materias" class="form-label">
            <span id="label_carreras_materias">Carreras</span> *
        </label>
        <textarea id="carreras_o_materias" name="carreras_o_materias" rows="3" required class="form-control"></textarea>
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Imágenes del DNI</h6>
@if ($esEdicion)
    <p class="text-muted small">Dejar los campos vacíos para conservar las imágenes actuales.</p>
@endif
<div class="row mb-3">
    @foreach (['frente' => 'DNI Frente', 'dorso' => 'DNI Dorso'] as $lado => $etiqueta)
        <div class="col-md-6" data-lado="{{ $lado }}">
            <label for="dni_{{ $lado }}" class="form-label">{{ $etiqueta }} {{ $esEdicion ? '' : '*' }}</label>
            <input type="file" id="dni_{{ $lado }}" name="dni_{{ $lado }}" accept=".jpg,.jpeg" @required(! $esEdicion)
                data-preview="preview_{{ $lado }}" class="form-control">
            <small class="text-muted">Formato: JPG/JPEG - Máximo 5MB</small>
            <div id="preview_{{ $lado }}" class="mt-2"></div>

            @if ($esEdicion)
                <div class="mt-2 d-none" data-imagen-actual>
                    <strong class="small">Imagen actual:</strong><br>
                    <img alt="{{ $etiqueta }} actual" class="img-thumbnail" style="max-height: 150px;">
                </div>
            @endif
        </div>
    @endforeach
</div>
