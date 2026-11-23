@extends('layouts.app')

@section('title', 'Cambiar Contraseña')
@section('permiso', 'usuarios.gestionar')

@push('scripts')
    @vite('resources/js/paginas/usuarios/password.js')
@endpush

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
                    <h5 class="mb-0"><i class="bi bi-key"></i> Usuario: <span data-campo="nombre_usuario">…</span></h5>
                </div>
                <div class="card-body">
                    {{-- Se envía a PUT /api/v1/usuarios/{id}/password: cierra todas las sesiones del usuario. --}}
                    <form id="form-password" data-id-usuario="{{ $idUsuario }}" novalidate>
                        <div class="mb-3">
                            <label for="password" class="form-label">Nueva Contraseña *</label>
                            <input type="password" id="password" name="password" minlength="6" required autocomplete="new-password" class="form-control">
                            <small class="text-muted">Mínimo 6 caracteres.</small>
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
