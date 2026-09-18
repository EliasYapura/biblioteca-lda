@extends('layouts.app')

@section('title', 'Nuevo Usuario')

@section('actions')
    <a href="{{ route('usuarios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Datos del Usuario</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('usuarios.store') }}">
                @csrf

                @include('usuarios._form')

                <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Crear Usuario</button>
                <a href="{{ route('usuarios.index') }}" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancelar</a>
            </form>
        </div>
    </div>
@endsection
