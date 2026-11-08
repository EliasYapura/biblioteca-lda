@extends('layouts.app')

@section('title', 'Editar Libro')

@section('actions')
    <a href="{{ route('libros.show', $libro) }}" class="btn btn-info">
        <i class="bi bi-eye"></i> Ver detalles
    </a>
    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ $libro->titulo }}</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('libros.update', $libro) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('libros._form')

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Guardar Cambios
                    </button>
                    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
