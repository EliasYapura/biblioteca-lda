@extends('layouts.guest')

@section('title', 'Ingresar')

@push('scripts')
    @vite('resources/js/paginas/ingreso.js')
@endpush

@section('content')
    <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
            <h4>Sistema de Biblioteca</h4>
            <p class="mb-0 small">Acceso al Sistema</p>
        </div>
        <div class="card-body">
            {{-- Ingresa por la API (resources/js/paginas/ingreso.js): el formulario no se envía al servidor web. --}}
            <form id="form-ingreso" novalidate>
                <div class="mb-3">
                    <label for="nombre_usuario" class="form-label">Usuario</label>
                    <input type="text" id="nombre_usuario" name="nombre_usuario" class="form-control"
                        autocomplete="username" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" id="password" name="password" class="form-control"
                        autocomplete="current-password" required>
                </div>

                <button type="submit" class="btn btn-primary w-100">Ingresar</button>
            </form>
        </div>
    </div>
@endsection
