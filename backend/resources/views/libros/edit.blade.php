@extends('layouts.app')

@section('title', 'Editar Libro')
@section('permiso', 'libros.gestionar')

@push('scripts')
    @vite('resources/js/paginas/libros/formulario.js')
@endpush

@section('actions')
    <a href="{{ route('libros.show', $idLibro) }}" class="btn btn-info">
        <i class="bi bi-eye"></i> Ver detalles
    </a>
    <a href="{{ route('libros.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0" data-campo="titulo">Cargando…</h5>
        </div>
        <div class="card-body">
            {{--
                Los datos van a PATCH /api/v1/libros/{id}. La portada nueva, a
                POST /api/v1/libros/{id}/portada, y quitarla, a DELETE de ese mismo recurso.
            --}}
            <form id="form-libro" data-id-libro="{{ $idLibro }}" novalidate>
                @include('libros._form', ['esEdicion' => true])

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
