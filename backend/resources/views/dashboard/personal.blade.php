@extends('layouts.app')

@section('title', 'Dashboard - Sistema de Biblioteca')

@section('content')
    <div class="row g-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary">
                <div class="card-body">
                    <h5 class="card-title">Socios</h5>
                    <p class="card-text display-6">{{ $totalSocios }}</p>
                    <small>Registrados</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Libros</h5>
                    <p class="card-text display-6">{{ $totalLibros }}</p>
                    <small>En catálogo</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Préstamos</h5>
                    <p class="card-text display-6">{{ $prestamosActivos }}</p>
                    <small>Activos</small>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-white bg-danger">
                <div class="card-body">
                    <h5 class="card-title">Vencidos</h5>
                    <p class="card-text display-6">{{ $prestamosVencidos }}</p>
                    <small>Sin devolver</small>
                </div>
            </div>
        </div>
    </div>

    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Accesos Rápidos</h5>
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="{{ route('socios.create') }}" class="btn btn-outline-primary">
                            <i class="bi bi-person-plus"></i> Nuevo Socio
                        </a>
                        <a href="{{ route('libros.create') }}" class="btn btn-outline-success">
                            <i class="bi bi-book"></i> Nuevo Libro
                        </a>
                        <a href="{{ route('prestamos.create') }}" class="btn btn-outline-warning">
                            <i class="bi bi-arrow-right"></i> Registrar Préstamo
                        </a>
                        <a href="{{ route('reservas.create') }}" class="btn btn-outline-info">
                            <i class="bi bi-calendar-plus"></i> Nueva Reserva
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Préstamos que vencen hoy</h5>
                </div>
                <div class="card-body">
                    @forelse ($prestamosHoy as $prestamo)
                        @if ($loop->first)
                            <div class="list-group">
                        @endif
                        <a href="{{ route('prestamos.show', $prestamo) }}" class="list-group-item list-group-item-action">
                            <div class="d-flex w-100 justify-content-between">
                                <h6 class="mb-1">{{ $prestamo->ejemplar->libro->titulo }}</h6>
                                <small>{{ $prestamo->fecha_vencimiento->format('H:i') }}</small>
                            </div>
                            <p class="mb-1">
                                <small><i class="bi bi-person"></i> {{ $prestamo->socio->nombre_completo }}</small>
                            </p>
                            <small class="text-muted">Código: {{ $prestamo->ejemplar->codigo_ejemplar }}</small>
                        </a>
                        @if ($loop->last)
                            </div>
                        @endif
                    @empty
                        <p class="text-muted mb-0">No hay préstamos que venzan hoy.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
