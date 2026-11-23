@extends('layouts.app')

@section('title', 'Mi Perfil')
@section('permiso', 'cuenta.propia')

@push('scripts')
    @vite('resources/js/paginas/portal/perfil.js')
@endpush

@section('actions')
    <a href="{{ route('portal.perfil.password.edit') }}" class="btn btn-primary">
        <i class="bi bi-key"></i> Cambiar mi contraseña
    </a>
@endsection

{{--
    Sin datos: resources/js/paginas/portal/perfil.js los pide a GET /api/v1/cuenta y las
    imágenes del DNI a GET /api/v1/cuenta/dni/{lado}.
--}}
@section('content')
    @include('portal.partials.estado-cuenta')

    <div id="perfil">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-circle"></i> Datos Personales</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">Apellido y Nombres</dt>
                        <dd class="col-sm-9" data-campo="nombre_completo"></dd>
                        <dt class="col-sm-3">DNI</dt>
                        <dd class="col-sm-9" data-campo="dni"></dd>
                        <dt class="col-sm-3">Tipo</dt>
                        <dd class="col-sm-9" data-campo="tipo_etiqueta"></dd>
                        <dt class="col-sm-3" data-campo="etiqueta_carreras"></dt>
                        <dd class="col-sm-9" style="white-space: pre-line;" data-campo="carreras_o_materias"></dd>
                        <dt class="col-sm-3">Domicilio</dt>
                        <dd class="col-sm-9" data-campo="domicilio_completo"></dd>
                        <dt class="col-sm-3">Teléfono</dt>
                        <dd class="col-sm-9" data-campo="telefono"></dd>
                        <dt class="col-sm-3">Correo</dt>
                        <dd class="col-sm-9" data-campo="correo"></dd>
                        <dt class="col-sm-3">Socio desde</dt>
                        <dd class="col-sm-9 mb-0" data-campo="alta"></dd>
                    </dl>
                    <p class="text-muted small mt-3 mb-0">
                        <i class="bi bi-info-circle"></i> Para corregir algún dato, consultar en la biblioteca.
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
                            <div class="col-md-6 text-center" data-lado="{{ $lado }}">
                                <div class="fw-semibold mb-2">{{ $etiqueta }}</div>
                                <a target="_blank" rel="noopener" class="d-none" data-con-imagen>
                                    <img alt="{{ $etiqueta }}" class="img-thumbnail" style="max-height: 220px;">
                                </a>
                                <div class="alert alert-secondary d-none" data-sin-imagen><i class="bi bi-image"></i> Sin imagen</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
