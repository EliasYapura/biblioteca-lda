@extends('layouts.app')

@section('title', 'Gestión de Usuarios')

@section('actions')
    <a href="{{ route('usuarios.create') }}" class="btn btn-primary">
        <i class="bi bi-person-plus"></i> Nuevo Usuario
    </a>
@endsection

@section('content')
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('usuarios.index') }}" class="row g-3">
                <div class="col-md-10">
                    <input type="text" name="buscar" class="form-control" value="{{ $buscar }}"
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
        <div class="card-body">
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
                    <tbody>
                        @forelse ($usuarios as $usuario)
                            <tr>
                                <td>
                                    <strong>{{ $usuario->nombre_usuario }}</strong>
                                    @if ($usuario->is(auth()->user()))
                                        <span class="badge bg-light text-dark border">Usted</span>
                                    @endif
                                </td>
                                <td><span class="badge {{ $usuario->badge_rol }}">{{ ucfirst($usuario->rol) }}</span></td>
                                <td>
                                    @if ($usuario->socio)
                                        {{ $usuario->socio->nombre_completo }}<br><small class="text-muted">DNI {{ $usuario->socio->dni }}</small>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $usuario->activo ? 'success' : 'secondary' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span>
                                </td>
                                <td>{{ $usuario->fecha_creacion?->format('d/m/Y') }}</td>
                                <td>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="{{ route('usuarios.show', $usuario) }}" class="btn btn-info" title="Ver"><i class="bi bi-eye"></i></a>
                                        <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-warning" title="Editar"><i class="bi bi-pencil"></i></a>
                                        <a href="{{ route('usuarios.password.edit', $usuario) }}" class="btn btn-primary" title="Cambiar contraseña"><i class="bi bi-key"></i></a>
                                        @unless ($usuario->is(auth()->user()))
                                            @if ($usuario->activo)
                                                <form method="POST" action="{{ route('usuarios.baja', $usuario) }}"
                                                    onsubmit="return confirm('¿Dar de baja a este usuario? No podrá iniciar sesión.');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-danger btn-sm rounded-start-0" title="Dar de baja"><i class="bi bi-person-x"></i></button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('usuarios.reactivar', $usuario) }}"
                                                    onsubmit="return confirm('¿Reactivar a este usuario?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-success btn-sm rounded-start-0" title="Reactivar"><i class="bi bi-person-check"></i></button>
                                                </form>
                                            @endif
                                        @endunless
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">
                                    {{ $buscar !== '' ? "No se encontraron usuarios con \"{$buscar}\"" : 'No hay usuarios registrados' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $usuarios->links() }}
        </div>
    </div>
@endsection
