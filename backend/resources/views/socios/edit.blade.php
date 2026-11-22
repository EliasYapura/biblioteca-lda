@extends('layouts.app')

@section('title', 'Editar Socio')
@section('permiso', 'socios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/socios/formulario.js')
@endpush

@section('actions')
    <a href="{{ route('socios.show', $idSocio) }}" class="btn btn-info">
        <i class="bi bi-eye"></i> Ver detalles
    </a>
    <a href="{{ route('socios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0"><span data-campo="nombre_completo">Cargando…</span>
                <small class="text-muted">(DNI <span data-campo="dni"></span>)</small></h5>
        </div>
        <div class="card-body">
            {{-- Los datos van a PATCH /api/v1/socios/{id} y las imágenes nuevas, a POST /api/v1/socios/{id}/dni. --}}
            <form id="form-socio" data-id-socio="{{ $idSocio }}" novalidate>
                @include('socios._form', ['esEdicion' => true])

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Guardar Cambios
                    </button>
                    <a href="{{ route('socios.index') }}" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
