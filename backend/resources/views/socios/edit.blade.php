@extends('layouts.app')

@section('title', 'Editar Socio')

@section('actions')
    <a href="{{ route('socios.show', $socio) }}" class="btn btn-info">
        <i class="bi bi-eye"></i> Ver detalles
    </a>
    <a href="{{ route('socios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ $socio->nombre_completo }} <small class="text-muted">(DNI {{ $socio->dni }})</small></h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('socios.update', $socio) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                @include('socios._form')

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
