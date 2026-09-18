@extends('layouts.app')

@section('title', 'Detalle del Usuario')

@section('actions')
    <a href="{{ route('usuarios.edit', $usuario) }}" class="btn btn-warning"><i class="bi bi-pencil"></i> Editar</a>
    <a href="{{ route('usuarios.password.edit', $usuario) }}" class="btn btn-primary"><i class="bi bi-key"></i> Cambiar contraseña</a>
    <a href="{{ route('usuarios.index') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Volver</a>
@endsection

@section('content')
    @php
        $permisos = [
            'administrador' => 'Acceso total: socios, libros, préstamos, reservas, informes y gestión de usuarios.',
            'operador' => 'Socios, libros, préstamos, reservas e informes. Sin acceso a la gestión de usuarios.',
            'socio' => 'Solo consulta de su perfil, sus préstamos y sus reservas; puede reservar libros.',
        ];
    @endphp

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-badge"></i> Información del Usuario</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Nombre de Usuario</dt>
                        <dd class="col-sm-8">{{ $usuario->nombre_usuario }}</dd>
                        <dt class="col-sm-4">Rol</dt>
                        <dd class="col-sm-8"><span class="badge {{ $usuario->badge_rol }}">{{ ucfirst($usuario->rol) }}</span></dd>
                        <dt class="col-sm-4">Estado</dt>
                        <dd class="col-sm-8">
                            <span class="badge bg-{{ $usuario->activo ? 'success' : 'secondary' }}">{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span>
                        </dd>
                        <dt class="col-sm-4">Fecha de Creación</dt>
                        <dd class="col-sm-8 mb-0">{{ $usuario->fecha_creacion?->format('d/m/Y H:i') }}</dd>
                    </dl>
                </div>
            </div>

            @if ($usuario->socio)
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Socio Vinculado</h5>
                    </div>
                    <div class="card-body">
                        <dl class="row mb-0">
                            <dt class="col-sm-4">DNI</dt>
                            <dd class="col-sm-8">{{ $usuario->socio->dni }}</dd>
                            <dt class="col-sm-4">Apellido y Nombres</dt>
                            <dd class="col-sm-8"><a href="{{ route('socios.show', $usuario->socio) }}">{{ $usuario->socio->nombre_completo }}</a></dd>
                            <dt class="col-sm-4">Correo</dt>
                            <dd class="col-sm-8">{{ $usuario->socio->correo }}</dd>
                            <dt class="col-sm-4">Teléfono</dt>
                            <dd class="col-sm-8 mb-0">{{ $usuario->socio->telefono }}</dd>
                        </dl>
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="bi bi-info-circle"></i> Permisos del rol "{{ ucfirst($usuario->rol) }}"</h6>
                </div>
                <div class="card-body">
                    <p class="mb-0">{{ $permisos[$usuario->rol] }}</p>
                </div>
            </div>
        </div>
    </div>
@endsection
