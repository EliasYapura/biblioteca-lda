@extends('layouts.app')

@section('title', 'Editar Usuario')

@section('actions')
    <a href="{{ route('usuarios.password.edit', $usuario) }}" class="btn btn-primary">
        <i class="bi bi-key"></i> Cambiar contraseña
    </a>
    <a href="{{ route('usuarios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ $usuario->nombre_usuario }}</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('usuarios.update', $usuario) }}">
                @csrf
                @method('PUT')

                @include('usuarios._form')

                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Guardar Cambios</button>
                <a href="{{ route('usuarios.index') }}" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancelar</a>
            </form>
        </div>
    </div>
@endsection
