@extends('layouts.app')

@section('title', 'Devolver Préstamo')
@section('permiso', 'prestamos.gestionar')

@push('scripts')
    @vite('resources/js/paginas/prestamos/devolucion.js')
@endpush

@section('actions')
    <a href="{{ route('prestamos.index') }}" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
@endsection

{{--
    Sin datos: resources/js/paginas/prestamos/devolucion.js los pide a la API y registra la
    devolución con POST /api/v1/prestamos/{id}/devolucion.
--}}
@section('content')
    <div id="pagina-devolucion" data-id-prestamo="{{ $idPrestamo }}">
        <p class="text-muted" data-estado="cargando">Cargando…</p>

        <div class="d-none" data-estado="datos">
            <div class="alert alert-danger d-none" role="alert" data-si="vencido">
                <h5 class="alert-heading"><i class="bi bi-exclamation-triangle-fill"></i> ¡PRÉSTAMO VENCIDO!</h5>
                <p class="mb-0">
                    Este préstamo tiene <strong><span data-campo="dias_retraso"></span> día(s) de retraso</strong>.
                    El socio será <strong>sancionado automáticamente</strong> al registrar la devolución y no podrá
                    realizar nuevos préstamos ni reservas.
                </p>
            </div>
            <div class="alert alert-success d-none" role="alert" data-no="vencido">
                <i class="bi bi-check-circle"></i> La devolución está dentro del plazo establecido.
            </div>

            @include('prestamos._info')

            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="bi bi-box-arrow-in-down me-2"></i>Registrar Devolución</h5>
                </div>
                <div class="card-body">
                    <form id="form-devolucion" novalidate>
                        <div class="mb-3">
                            <label for="observacion" class="form-label">Observación sobre el estado del ejemplar</label>
                            <textarea id="observacion" name="observacion" rows="4" maxlength="1000" class="form-control"
                                placeholder="Ej: Ejemplar devuelto en buen estado, sin daños visibles..."></textarea>
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> Describir el estado físico del ejemplar al momento de la devolución.
                            </small>
                        </div>

                        <div class="alert alert-warning d-none" data-si="vencido">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="confirmar_sancion">
                                <label class="form-check-label" for="confirmar_sancion">
                                    <strong>Confirmo que entiendo que el socio será sancionado</strong> y no podrá realizar
                                    préstamos ni reservas hasta nueva indicación.
                                </label>
                            </div>
                        </div>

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
        </div>
    </div>
@endsection
