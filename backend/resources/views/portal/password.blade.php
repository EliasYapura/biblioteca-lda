@extends('layouts.app')

@section('title', 'Cambiar mi Contraseña')

@section('actions')
    <a href="{{ route('portal.perfil') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver a mi perfil
    </a>
@endsection

@section('content')
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('portal.perfil.password.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="password_actual" class="form-label">Contraseña actual *</label>
                            <input type="password" id="password_actual" name="password_actual" required autocomplete="current-password"
                                class="form-control @error('password_actual') is-invalid @enderror">
                            @error('password_actual') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Nueva contraseña *</label>
                            <input type="password" id="password" name="password" minlength="6" required autocomplete="new-password"
                                class="form-control @error('password') is-invalid @enderror">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <small class="text-muted">Mínimo 6 caracteres.</small>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Confirmar nueva contraseña *</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" minlength="6" required
                                autocomplete="new-password" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Cambiar Contraseña</button>
                        <a href="{{ route('portal.perfil') }}" class="btn btn-secondary">Cancelar</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
