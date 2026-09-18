@extends('layouts.app')

@section('title', 'Devolver Préstamo')

@section('actions')
    <a href="{{ route('prestamos.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

@section('content')
    @php($vencido = $prestamo->estaVencido())

    @if ($vencido)
        <div class="alert alert-danger" role="alert">
            <h5 class="alert-heading"><i class="bi bi-exclamation-triangle-fill"></i> ¡PRÉSTAMO VENCIDO!</h5>
            <p class="mb-0">
                Este préstamo tiene <strong>{{ $prestamo->diasRetraso() }} día(s) de retraso</strong>.
                El socio será <strong>sancionado automáticamente</strong> al registrar la devolución y no podrá
                realizar nuevos préstamos ni reservas.
            </p>
        </div>
    @else
        <div class="alert alert-success" role="alert">
            <i class="bi bi-check-circle"></i> La devolución está dentro del plazo establecido.
        </div>
    @endif

    @include('prestamos._info')

    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0"><i class="bi bi-box-arrow-in-down me-2"></i>Registrar Devolución</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('prestamos.devolver', $prestamo) }}">
                @csrf

                <div class="mb-3">
                    <label for="observacion" class="form-label">Observación sobre el estado del ejemplar</label>
                    <textarea id="observacion" name="observacion" rows="4" maxlength="1000"
                        class="form-control @error('observacion') is-invalid @enderror"
                        placeholder="Ej: Ejemplar devuelto en buen estado, sin daños visibles...">{{ old('observacion', $prestamo->ejemplar->observacion) }}</textarea>
                    @error('observacion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <small class="text-muted">
                        <i class="bi bi-info-circle"></i> Describa el estado físico del ejemplar al momento de la devolución.
                    </small>
                </div>

                @if ($vencido)
                    <div class="alert alert-warning">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="confirmar_sancion" required>
                            <label class="form-check-label" for="confirmar_sancion">
                                <strong>Confirmo que entiendo que el socio será sancionado</strong> y no podrá realizar
                                préstamos ni reservas hasta nueva indicación.
                            </label>
                        </div>
                    </div>
                @endif

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="bi bi-check-circle"></i> Registrar Devolución
                    </button>
                    <a href="{{ route('prestamos.index') }}" class="btn btn-secondary btn-lg">
                        <i class="bi bi-x-circle"></i> Cancelar
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
