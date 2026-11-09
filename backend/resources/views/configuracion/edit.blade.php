@extends('layouts.app')

@section('title', 'Configuración')

@section('content')
    {{-- El título y los mensajes de éxito o error los muestra el layout. --}}
    <p class="text-muted">Parámetros de la biblioteca que define la administración.</p>

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h2 class="h6 mb-0">Parámetros de la biblioteca</h2>
                </div>
                <div class="card-body">
                    <h2 class="h6">Sanciones y suspensión</h2>
                    <p class="text-muted">
                        Las sanciones por devolución fuera de término se acumulan. Al llegar a
                        <strong>{{ $sancionesParaSuspender }}</strong> sanciones vigentes, la cuenta del
                        socio queda suspendida durante el plazo que se indique acá. Cumplido el
                        plazo, la suspensión termina sola y el contador vuelve a cero.
                    </p>

                    <form method="POST" action="{{ route('configuracion.update') }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="suspension_dias" class="form-label">
                                Duración de la suspensión, en días
                            </label>
                            <input type="number"
                                   class="form-control @error('suspension_dias') is-invalid @enderror"
                                   id="suspension_dias"
                                   name="suspension_dias"
                                   min="{{ $minimo }}"
                                   max="{{ $maximo }}"
                                   required
                                   value="{{ old('suspension_dias', $diasSuspension) }}">
                            @error('suspension_dias')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">
                                Entre {{ $minimo }} y {{ $maximo }} días. La suspensión es temporal:
                                para apartar a un socio de forma definitiva está la baja.
                            </div>
                        </div>

                        <div class="alert alert-light border small">
                            <i class="bi bi-info-circle me-1"></i>
                            El cambio se aplica a las suspensiones que se generen de ahora en más.
                            Las que ya están en curso conservan su fecha de fin.
                        </div>

                        <h2 class="h6 border-top pt-3 mt-4">Catálogo de la aplicación móvil</h2>
                        <p class="text-muted">
                            Un libro figura como <strong>novedad</strong> durante los días que se indiquen
                            acá, contados desde su fecha de alta. Los <strong>destacados</strong> se marcan
                            desde el formulario de cada libro.
                        </p>

                        <div class="mb-3">
                            <label for="novedad_dias" class="form-label">
                                Plazo de novedad, en días
                            </label>
                            <input type="number"
                                   class="form-control @error('novedad_dias') is-invalid @enderror"
                                   id="novedad_dias"
                                   name="novedad_dias"
                                   min="{{ $novedadMinimo }}"
                                   max="{{ $novedadMaximo }}"
                                   required
                                   value="{{ old('novedad_dias', $diasNovedad) }}">
                            @error('novedad_dias')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Entre {{ $novedadMinimo }} y {{ $novedadMaximo }} días.</div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i> Guardar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
