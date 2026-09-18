@foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $clave => $clase)
    @if (session($clave))
        <div class="alert alert-{{ $clase }} alert-dismissible fade show" role="alert">
            {{ session($clave) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
    @endif
@endforeach

{{-- Errores de reglas de negocio (p. ej. motivos por los que no se puede prestar) --}}
@if ($errors->has('regla'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <strong>No se pudo completar la operación:</strong>
        <ul class="mb-0 mt-1">
            @foreach ($errors->get('regla') as $mensaje)
                <li>{{ $mensaje }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
@endif
