{{--
    Estado de la cuenta del socio (App\Support\EstadoCuentaSocio): el mismo aviso que muestra
    la aplicación móvil. Parámetro: $estado.
--}}
<div class="alert alert-{{ $estado->nivel }} d-flex gap-2" role="status">
    <i class="bi bi-{{ $estado->icono }} flex-shrink-0"></i>
    <div>
        <strong>{{ $estado->titulo }}</strong><br>
        {{ $estado->detalle }}
    </div>
</div>
