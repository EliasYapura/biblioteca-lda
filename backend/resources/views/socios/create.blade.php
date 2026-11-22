@extends('layouts.app')

@section('title', 'Nuevo Socio')
@section('permiso', 'socios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/socios/formulario.js')
@endpush

@section('actions')
    <a href="{{ route('socios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">Datos del Socio</h5>
        </div>
        <div class="card-body">
            {{-- Se envía a POST /api/v1/socios (multipart), con las dos imágenes del DNI. --}}
            <form id="form-socio" novalidate>
                @include('socios._form', ['esEdicion' => false])

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save"></i> Guardar Socio
                    </button>
                    <a href="{{ route('socios.index') }}" class="btn btn-secondary">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
