@extends('layouts.app')

@section('title', 'Nuevo Libro')
@section('permiso', 'libros.gestionar')

@push('scripts')
    @vite('resources/js/paginas/libros/formulario.js')
@endpush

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
            {{-- Se envía a POST /api/v1/libros (multipart), con la portada si se elige una. --}}
            <form id="form-libro" novalidate>
                @include('libros._form', ['esEdicion' => false])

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
