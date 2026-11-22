{{-- Formulario compartido entre alta y edición de usuarios. Requiere $usuario y $socios. --}}
@php
    $esEdicion = $usuario->exists;
    $rol = old('rol', $usuario->rol);
@endphp

<div class="row mb-3">
    <div class="col-md-6">
        <label for="nombre_usuario" class="form-label">Nombre de Usuario *</label>
        <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="50" required autocomplete="off"
            class="form-control @error('nombre_usuario') is-invalid @enderror" value="{{ old('nombre_usuario', $usuario->nombre_usuario) }}">
        @error('nombre_usuario')
            <div class="invalid-feedback">{{ $message }}</div>
        @else
            <small class="text-muted">Se guarda en minúsculas. Ej: apellido.nombre</small>
        @enderror
    </div>
    <div class="col-md-6">
        <label for="rol" class="form-label">Rol *</label>
        <select id="rol" name="rol" required class="form-select @error('rol') is-invalid @enderror">
            <option value="administrador" @selected($rol === 'administrador')>Administrador</option>
            <option value="operador" @selected($rol === 'operador')>Operador</option>
            <option value="socio" @selected($rol === 'socio')>Socio</option>
        </select>
        @error('rol') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row mb-3 {{ $rol === 'socio' ? '' : 'd-none' }}" id="contenedor_socio">
    <div class="col-md-12">
        <label for="id_socio" class="form-label">Socio Vinculado *</label>
        <select id="id_socio" name="id_socio" class="form-select @error('id_socio') is-invalid @enderror">
            <option value="">Seleccionar un socio...</option>
            @foreach ($socios as $socio)
                <option value="{{ $socio->id_socio }}" @selected((string) old('id_socio', $usuario->id_socio) === (string) $socio->id_socio)>
                    {{ $socio->nombre_completo }} - DNI {{ $socio->dni }}
                </option>
            @endforeach
        </select>
        @error('id_socio')
            <div class="invalid-feedback">{{ $message }}</div>
        @else
            <small class="text-muted">Solo se listan socios activos que todavía no tienen usuario.</small>
        @enderror
    </div>
</div>

@unless ($esEdicion)
    <div class="row mb-3">
        <div class="col-md-6">
            <label for="password" class="form-label">Contraseña *</label>
            <input type="password" id="password" name="password" minlength="6" required autocomplete="new-password"
                class="form-control @error('password') is-invalid @enderror">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-md-6">
            <label for="password_confirmation" class="form-label">Confirmar Contraseña *</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="6" required
                autocomplete="new-password" class="form-control">
        </div>
    </div>
@endunless

@push('scripts')
    <script>
        document.getElementById('rol').addEventListener('change', function () {
            document.getElementById('contenedor_socio').classList.toggle('d-none', this.value !== 'socio');
        });
    </script>
@endpush
