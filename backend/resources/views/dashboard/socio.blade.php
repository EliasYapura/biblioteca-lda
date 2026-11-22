@extends('layouts.app')

@section('title', 'Dashboard - Sistema de Biblioteca')

@section('content')
    <div class="row g-4">
        <div class="col-md-12">
            <div class="alert alert-info">
                <h4 class="alert-heading">¡Bienvenido/a, {{ $usuario->nombre_usuario }}!</h4>
                <p class="mb-0">Desde aquí se consultan el perfil, los préstamos activos y el historial de reservas.</p>
            </div>
        </div>

        @can('portal-socio')
            @if ($estado)
                <div class="col-md-12">
                    @include('portal.partials.estado-cuenta')
                </div>
            @endif
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="bi bi-book display-1 text-primary"></i>
                        <h5 class="card-title mt-3">Mis Préstamos</h5>
                        <p class="card-text">Consultar los libros prestados</p>
                        <a href="{{ route('portal.prestamos') }}" class="btn btn-primary">Ver</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="bi bi-calendar-check display-1 text-success"></i>
                        <h5 class="card-title mt-3">Mis Reservas</h5>
                        <p class="card-text">Consultar las reservas</p>
                        <a href="{{ route('portal.reservas.index') }}" class="btn btn-success">Ver</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body text-center">
                        <i class="bi bi-person display-1 text-info"></i>
                        <h5 class="card-title mt-3">Mi Perfil</h5>
                        <p class="card-text">Consultar los datos personales</p>
                        <a href="{{ route('portal.perfil') }}" class="btn btn-info">Ver</a>
                    </div>
                </div>
            </div>
        @else
            <div class="col-md-12">
                <div class="alert alert-warning mb-0">
                    El usuario no está vinculado a una ficha de socio. Consultar en la biblioteca.
                </div>
            </div>
        @endcan
    </div>
@endsection
