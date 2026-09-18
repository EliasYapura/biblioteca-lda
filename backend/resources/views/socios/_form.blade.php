{{-- Formulario compartido entre alta (create) y edición (edit) de socios. --}}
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
    $esEdicion = $socio->exists;
    $tipo = old('tipo', $socio->tipo);
@endphp

<h6 class="border-bottom pb-2 mb-3">Datos Personales</h6>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="apellido" class="form-label">Apellido *</label>
        <input type="text" id="apellido" name="apellido" maxlength="100" required
            class="form-control @error('apellido') is-invalid @enderror" value="{{ old('apellido', $socio->apellido) }}">
        @error('apellido') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="nombres" class="form-label">Nombres *</label>
        <input type="text" id="nombres" name="nombres" maxlength="100" required
            class="form-control @error('nombres') is-invalid @enderror" value="{{ old('nombres', $socio->nombres) }}">
        @error('nombres') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="dni" class="form-label">DNI *</label>
        <input type="text" id="dni" name="dni" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" required
            placeholder="8 dígitos sin puntos"
            class="form-control @error('dni') is-invalid @enderror" value="{{ old('dni', $socio->dni) }}">
        @error('dni') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="telefono" class="form-label">Teléfono *</label>
        <input type="text" id="telefono" name="telefono" maxlength="20" required
            class="form-control @error('telefono') is-invalid @enderror" value="{{ old('telefono', $socio->telefono) }}">
        @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label for="correo" class="form-label">Correo Electrónico *</label>
        <input type="email" id="correo" name="correo" maxlength="100" required
            class="form-control @error('correo') is-invalid @enderror" value="{{ old('correo', $socio->correo) }}">
        @error('correo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Domicilio</h6>
<div class="row mb-3">
    <div class="col-md-12">
        <label for="domicilio" class="form-label">Dirección *</label>
        <input type="text" id="domicilio" name="domicilio" maxlength="200" required placeholder="Calle y número"
            class="form-control @error('domicilio') is-invalid @enderror" value="{{ old('domicilio', $socio->domicilio) }}">
        @error('domicilio') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
<div class="row mb-3">
    <div class="col-md-6">
        <label for="localidad" class="form-label">Localidad *</label>
        <input type="text" id="localidad" name="localidad" maxlength="100" required
            class="form-control @error('localidad') is-invalid @enderror" value="{{ old('localidad', $socio->localidad) }}">
        @error('localidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label for="provincia" class="form-label">Provincia *</label>
        <select id="provincia" name="provincia" required class="form-select @error('provincia') is-invalid @enderror">
            <option value="">Seleccione...</option>
            @foreach ($provincias as $valor => $etiqueta)
                <option value="{{ $valor }}" @selected(old('provincia', $socio->provincia) === $valor)>{{ $etiqueta }}</option>
            @endforeach
        </select>
        @error('provincia') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Tipo de Socio</h6>
<div class="row mb-3">
    <div class="col-md-4">
        <label for="tipo" class="form-label">Tipo *</label>
        <select id="tipo" name="tipo" required class="form-select @error('tipo') is-invalid @enderror">
            <option value="">Seleccione...</option>
            <option value="alumno" @selected($tipo === 'alumno')>Alumno</option>
            <option value="profesor" @selected($tipo === 'profesor')>Profesor</option>
        </select>
        @error('tipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-8" id="contenedor_carreras_materias">
        <label for="carreras_o_materias" class="form-label">
            <span id="label_carreras_materias">{{ $tipo === 'profesor' ? 'Materias a cargo' : 'Carreras' }}</span> *
        </label>
        <textarea id="carreras_o_materias" name="carreras_o_materias" rows="3" required
            class="form-control @error('carreras_o_materias') is-invalid @enderror">{{ old('carreras_o_materias', $socio->carreras_o_materias) }}</textarea>
        @error('carreras_o_materias') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<h6 class="border-bottom pb-2 mb-3 mt-4">Imágenes del DNI</h6>
@if ($esEdicion)
    <p class="text-muted small">Deje los campos vacíos si no desea cambiar las imágenes actuales.</p>
@endif
<div class="row mb-3">
    @foreach (['frente' => 'DNI Frente', 'dorso' => 'DNI Dorso'] as $lado => $etiqueta)
        <div class="col-md-6">
            <label for="dni_{{ $lado }}" class="form-label">{{ $etiqueta }} {{ $esEdicion ? '' : '*' }}</label>
            <input type="file" id="dni_{{ $lado }}" name="dni_{{ $lado }}" accept=".jpg,.jpeg" @required(! $esEdicion)
                data-preview="preview_{{ $lado }}"
                class="form-control @error("dni_{$lado}") is-invalid @enderror">
            <small class="text-muted">Formato: JPG/JPEG - Máximo 5MB</small>
            @error("dni_{$lado}") <div class="invalid-feedback">{{ $message }}</div> @enderror
            <div id="preview_{{ $lado }}" class="mt-2"></div>

            @if ($esEdicion && $socio->{"dni_{$lado}_imagen"})
                <div class="mt-2">
                    <strong class="small">Imagen actual:</strong><br>
                    <img src="{{ route('socios.dni', [$socio, $lado]) }}" alt="{{ $etiqueta }} actual"
                        class="img-thumbnail" style="max-height: 150px;">
                </div>
            @endif
        </div>
    @endforeach
</div>

@push('scripts')
    <script>
        (function () {
            const tipo = document.getElementById('tipo');
            const label = document.getElementById('label_carreras_materias');
            const campo = document.getElementById('carreras_o_materias');

            tipo.addEventListener('change', function () {
                label.textContent = tipo.value === 'profesor' ? 'Materias a cargo' : 'Carreras';
                campo.placeholder = tipo.value === 'profesor'
                    ? 'Ej: Programación I, Base de Datos'
                    : 'Ej: Ingeniería en Sistemas, Licenciatura en Administración';
            });

            // Previsualización y validación rápida de las imágenes (el servidor vuelve a validar).
            document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
                input.addEventListener('change', function () {
                    const preview = document.getElementById(input.dataset.preview);
                    preview.innerHTML = '';
                    const archivo = input.files[0];
                    if (!archivo) return;

                    if (archivo.size > 5242880 || !/\.(jpe?g)$/i.test(archivo.name)) {
                        alert('La imagen debe ser JPG/JPEG y no superar los 5MB.');
                        input.value = '';
                        return;
                    }

                    const img = document.createElement('img');
                    img.src = URL.createObjectURL(archivo);
                    img.alt = 'Vista previa';
                    img.className = 'img-thumbnail';
                    img.style.maxHeight = '150px';
                    preview.appendChild(img);
                });
            });
        })();
    </script>
@endpush
