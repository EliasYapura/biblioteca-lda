@extends('layouts.app')

@section('title', 'Mi Perfil')

@section('actions')
    <a href="{{ route('portal.perfil.password.edit') }}" class="btn btn-primary">
        <i class="bi bi-key"></i> Cambiar mi contraseña
    </a>
@endsection

@section('content')
    @if ($socio->sancionado)
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <strong>Usted se encuentra sancionado</strong> por una devolución fuera de término.
            No puede realizar préstamos ni reservas. Comuníquese con la biblioteca.
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="bi bi-person-circle"></i> Datos Personales</h5>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Apellido y Nombres</dt>
                <dd class="col-sm-9">{{ $socio->nombre_completo }}</dd>
                <dt class="col-sm-3">DNI</dt>
                <dd class="col-sm-9">{{ $socio->dni }}</dd>
                <dt class="col-sm-3">Tipo</dt>
                <dd class="col-sm-9">{{ ucfirst($socio->tipo) }}</dd>
                <dt class="col-sm-3">{{ $socio->tipo === 'alumno' ? 'Carreras' : 'Materias a cargo' }}</dt>
                <dd class="col-sm-9" style="white-space: pre-line;">{{ $socio->carreras_o_materias }}</dd>
                <dt class="col-sm-3">Domicilio</dt>
                <dd class="col-sm-9">{{ $socio->domicilio }}, {{ $socio->localidad }}, {{ $socio->provincia }}</dd>
                <dt class="col-sm-3">Teléfono</dt>
                <dd class="col-sm-9">{{ $socio->telefono }}</dd>
                <dt class="col-sm-3">Correo</dt>
                <dd class="col-sm-9">{{ $socio->correo }}</dd>
                <dt class="col-sm-3">Socio desde</dt>
                <dd class="col-sm-9 mb-0">{{ $socio->fecha_alta?->format('d/m/Y') }}</dd>
            </dl>
            <p class="text-muted small mt-3 mb-0">
                <i class="bi bi-info-circle"></i> Si algún dato es incorrecto, solicite la corrección en la biblioteca.
            </p>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0"><i class="bi bi-card-image"></i> Documentación</h5>
        </div>
        <div class="card-body">
            <div class="row">
                @foreach (['frente' => 'DNI Frente', 'dorso' => 'DNI Dorso'] as $lado => $etiqueta)
                    <div class="col-md-6 text-center">
                        <div class="fw-semibold mb-2">{{ $etiqueta }}</div>
                        @if ($socio->{"dni_{$lado}_imagen"})
                            <a href="{{ route('portal.perfil.dni', $lado) }}" target="_blank" rel="noopener">
                                <img src="{{ route('portal.perfil.dni', $lado) }}" alt="{{ $etiqueta }}" class="img-thumbnail" style="max-height: 220px;">
                            </a>
                        @else
                            <div class="alert alert-secondary"><i class="bi bi-image"></i> Sin imagen</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endsection
