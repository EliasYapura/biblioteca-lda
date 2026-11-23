{{--
    Formulario compartido entre alta y edición de usuarios. No trae valores ni errores del
    servidor: resources/js/paginas/usuarios/formulario.js lo completa con la API y marca los
    errores. Los socios para vincular salen de GET /api/v1/socios?sin_usuario=1.
    Parámetro: $esEdicion.
--}}
<div class="row mb-3">
    <div class="col-md-6">
        <label for="nombre_usuario" class="form-label">Nombre de Usuario *</label>
        <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="50" required autocomplete="off" class="form-control">
        <small class="text-muted">Se guarda en minúsculas. Ej: apellido.nombre</small>
    </div>
    <div class="col-md-6">
        <label for="rol" class="form-label">Rol *</label>
        <select id="rol" name="rol" required class="form-select">
            <option value="administrador">Administrador</option>
            <option value="operador" selected>Operador</option>
            <option value="socio">Socio</option>
        </select>
    </div>
</div>

<div class="row mb-3 d-none" id="contenedor_socio">
    <div class="col-md-12">
        <label for="id_socio" class="form-label">Socio Vinculado *</label>
        <select id="id_socio" name="id_socio" class="form-select">
            <option value="">Seleccionar un socio...</option>
        </select>
        <small class="text-muted">Solo se listan socios activos que todavía no tienen usuario.</small>
    </div>
</div>

@unless ($esEdicion)
    <div class="row mb-3">
        <div class="col-md-6">
            <label for="password" class="form-label">Contraseña *</label>
            <input type="password" id="password" name="password" minlength="6" required autocomplete="new-password" class="form-control">
        </div>
        <div class="col-md-6">
            <label for="password_confirmation" class="form-label">Confirmar Contraseña *</label>
            <input type="password" id="password_confirmation" name="password_confirmation" minlength="6" required
                autocomplete="new-password" class="form-control">
        </div>
    </div>
@endunless
