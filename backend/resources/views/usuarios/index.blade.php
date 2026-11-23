@extends('layouts.app')

@section('title', 'Gestión de Usuarios')
@section('permiso', 'usuarios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/usuarios/listado.js')
@endpush

@section('actions')
    <a href="{{ route('usuarios.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Nuevo Usuario
    </a>
@endsection

{{-- Sin datos: resources/js/paginas/usuarios/listado.js los pide a GET /api/v1/usuarios. --}}
@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('usuarios.index') }}" class="row g-3" id="form-busqueda">
                <div class="col-md-10">
                    <input type="text" name="buscar" class="form-control"
                        placeholder="Buscar por usuario, o por DNI / apellido / nombres del socio...">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search"></i> Buscar</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Listado de Usuarios</h5>
        </div>
        <div class="card-body" id="listado">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Socio Vinculado</th>
                            <th>Estado</th>
                            <th>Fecha Creación</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody data-estado="datos" class="d-none" data-lista></tbody>
                    <tbody data-estado="cargando">
                        <tr><td colspan="6" class="text-center text-muted">Cargando…</td></tr>
                    </tbody>
                    <tbody data-estado="vacio" class="d-none">
                        <tr><td colspan="6" class="text-center text-muted" data-mensaje-vacio></td></tr>
                    </tbody>
                </table>
            </div>

            <div data-paginacion></div>
        </div>
    </div>

    <template id="fila-usuario">
        <tr>
            <td>
                <strong data-campo="nombre_usuario"></strong>
                <span class="badge bg-light text-dark border d-none" data-propio>Sesión actual</span>
            </td>
            <td><span class="badge" data-rol></span></td>
            <td>
                <span class="d-none" data-si="socio"><span data-campo="socio_nombre"></span><br><small class="text-muted">DNI <span data-campo="socio.dni"></span></small></span>
                <span class="text-muted d-none" data-no="socio">-</span>
            </td>
            <td><span class="badge" data-estado-cuenta></span></td>
            <td data-campo="creacion"></td>
            <td>
                <div class="btn-group btn-group-sm" role="group">
                    <a data-href="{{ url('usuarios') }}/{id_usuario}" class="btn btn-info" title="Ver"><i class="bi bi-eye"></i></a>
                    <a data-href="{{ url('usuarios') }}/{id_usuario}/edit" class="btn btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                    <a data-href="{{ url('usuarios') }}/{id_usuario}/password" class="btn btn-primary" title="Cambiar contraseña"><i class="bi bi-key"></i></a>
                    <button type="button" class="btn btn-danger d-none" title="Dar de baja" data-baja
                        data-bs-toggle="modal" data-bs-target="#modalCuenta" data-metodo="DELETE" data-boton="Dar de baja">
                        <i class="bi bi-person-x"></i>
                    </button>
                    <button type="button" class="btn btn-success d-none" title="Reactivar" data-reactivar
                        data-bs-toggle="modal" data-bs-target="#modalCuenta" data-metodo="POST" data-boton="Reactivar">
                        <i class="bi bi-person-check"></i>
                    </button>
                </div>
            </td>
        </tr>
    </template>

    @include('partials.modal-confirmar', ['id' => 'modalCuenta', 'titulo' => 'Confirmar'])
@endsection
