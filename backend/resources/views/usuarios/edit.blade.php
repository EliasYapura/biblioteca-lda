@extends('layouts.app')

@section('title', 'Editar Usuario')
@section('permiso', 'usuarios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/usuarios/formulario.js')
@endpush

@section('actions')
    <a href="{{ route('usuarios.password.edit', $idUsuario) }}" class="btn btn-primary">
        <i class="bi bi-key"></i> Cambiar contraseña
    </a>
    <a href="{{ route('usuarios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0" data-campo="nombre_usuario">Cargando…</h5>
        </div>
        <div class="card-body">
            {{-- Se envía a PATCH /api/v1/usuarios/{id}. --}}
            <form id="form-usuario" data-id-usuario="{{ $idUsuario }}" novalidate>
                @include('usuarios._form', ['esEdicion' => true])

                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar Cambios</button>
                <a href="{{ route('usuarios.index') }}" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancelar</a>
            </form>
        </div>
    </div>
@endsection
