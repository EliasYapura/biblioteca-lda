@extends('layouts.app')

@section('title', 'Cambiar Contraseña')

@section('actions')
    <a href="{{ route('usuarios.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-key"></i> Usuario: {{ $usuario->nombre_usuario }}</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('usuarios.password.update', $usuario) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="password" class="form-label">Nueva Contraseña *</label>
                            <input type="password" id="password" name="password" minlength="6" required autocomplete="new-password"
                                class="form-control @error('password') is-invalid @enderror">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <small class="text-muted">Mínimo 6 caracteres.</small>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirmar Nueva Contraseña *</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" minlength="6" required
                                autocomplete="new-password" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Cambiar Contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
