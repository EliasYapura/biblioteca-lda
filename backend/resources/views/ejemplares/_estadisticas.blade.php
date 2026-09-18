{{-- Tarjetas con la cantidad de ejemplares activos por estado. Requiere $libro y $estadisticas. --}}
<div class="row g-3">
    <div class="col-6 col-md">
        <div class="card text-white bg-primary text-center h-100">
            <div class="card-body">
                <h2 class="mb-0">{{ $libro->cantidad_ejemplares }}</h2>
                <small>Total</small>
            </div>
        </div>
    </div>
    @foreach (['disponible' => ['Disponibles', 'bg-success'], 'prestado' => ['Prestados', 'bg-warning text-dark'], 'reservado' => ['Reservados', 'bg-info'], 'en_sala' => ['En Sala', 'bg-secondary']] as $estado => [$etiqueta, $clase])
        <div class="col-6 col-md">
            <div class="card text-white {{ $clase }} text-center h-100">
                <div class="card-body">
                    <h2 class="mb-0">{{ $estadisticas[$estado] ?? 0 }}</h2>
                    <small>{{ $etiqueta }}</small>
                </div>
            </div>
        </div>
    @endforeach
</div>
