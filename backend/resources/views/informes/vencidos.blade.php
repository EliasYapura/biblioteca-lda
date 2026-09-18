@extends('layouts.app')

@section('title', 'Libros No Devueltos')

@section('actions')
    @include('informes._acciones')
@endsection

@section('content')
    <p class="text-muted">Generado el {{ now()->format('d/m/Y H:i') }} — {{ $prestamos->count() }} préstamo(s) vencido(s).</p>

    <div class="card">
        <div class="card-body">
            @if ($prestamos->isEmpty())
                <div class="alert alert-success mb-0"><i class="bi bi-check-circle"></i> No hay préstamos vencidos.</div>
            @else
                @include('informes._tabla-prestamos', ['conRetraso' => true])
            @endif
        </div>
    </div>
@endsection
