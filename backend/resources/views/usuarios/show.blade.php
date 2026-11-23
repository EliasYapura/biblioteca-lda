@extends('layouts.app')

@section('title', 'Detalle del Usuario')
@section('permiso', 'usuarios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/usuarios/ficha.js')
@endpush

@section('actions')
    <a href="{{ route('usuarios.edit', $idUsuario) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Editar</a>
    <a href="{{ route('usuarios.password.edit', $idUsuario) }}" class="btn btn-primary"><i class="bi bi-key"></i> Cambiar contraseña</a>
    <a href="{{ route('usuarios.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
@endsection

{{-- Sin datos: resources/js/paginas/usuarios/ficha.js los pide a GET /api/v1/usuarios/{id}. --}}
@section('content')
    <div id="ficha" data-id-usuario="{{ $idUsuario }}">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="row g-4 d-none" data-estado="datos">
            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-person-badge"></i> Información del Usuario</h5>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">Nombre de Usuario</dt>
                            <dd class="col-sm-8" data-campo="nombre_usuario"></dd>
                            <dt class="col-sm-4">Rol</dt>
                            <dd class="col-sm-8"><span class="badge" data-rol></span></dd>
                            <dt class="col-sm-4">Estado</dt>
                            <dd class="col-sm-8"><span class="badge" data-estado-cuenta></span></dd>
                            <dt class="col-sm-4">Fecha de Creación</dt>
                            <dd class="col-sm-8 mb-0" data-campo="creacion"></dd>
                        </dl>
                    </div>
                </div>

                <div class="card d-none" data-si="socio">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Socio Vinculado</h5>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">DNI</dt>
                            <dd class="col-sm-8" data-campo="socio.dni"></dd>
                            <dt class="col-sm-4">Apellido y Nombres</dt>
                            <dd class="col-sm-8"><a data-href="{{ url('socios') }}/{id_socio}" data-campo="socio_nombre"></a></dd>
                            <dt class="col-sm-4">Correo</dt>
                            <dd class="col-sm-8" data-campo="socio.correo"></dd>
                            <dt class="col-sm-4">Teléfono</dt>
                            <dd class="col-sm-8 mb-0" data-campo="socio.telefono"></dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-info-circle"></i> Permisos del rol "<span data-campo="rol_etiqueta"></span>"</h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-0" data-campo="permisos_del_rol"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
