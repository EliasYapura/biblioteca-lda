@extends('layouts.app')

@section('title', 'Nuevo Libro')

@section('actions')
    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Datos del Libro</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('libros.store') }}" enctype="multipart/form-data">
                @csrf

                @include('libros._form')

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Guardar Libro
                    </button>
                    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
