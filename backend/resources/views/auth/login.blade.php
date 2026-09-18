@extends('layouts.guest')

@section('title', 'Ingresar')

@section('content')
    <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
            <h4>Sistema de Biblioteca</h4>
            <p class="mb-0 small">Acceso al Sistema</p>
        </div>
        <div class="card-body">
            <form action="{{ route('login.store') }}" method="POST" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="nombre_usuario" class="form-label">Usuario</label>
                    <input type="text" id="nombre_usuario" name="nombre_usuario" value="{{ old('nombre_usuario') }}"
                        class="form-control @error('nombre_usuario') is-invalid @enderror" required autofocus>
                    @error('nombre_usuario')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">Contraseña</label>
                    <input type="password" id="password" name="password"
                        class="form-control @error('password') is-invalid @enderror" required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-primary w-100">Ingresar</button>
            </form>
        </div>
    </div>
@endsection
