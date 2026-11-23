{{--
    Estado de la cuenta del socio (App\Support\EstadoCuentaSocio): el mismo aviso que muestra
    la aplicación móvil. Lo completa mostrarEstadoDeLaCuenta() (resources/js/comun/portal.js)
    con estado_cuenta.resumen de GET /api/v1/cuenta.
--}}
<div class="d-none" id="estado-cuenta">
    <div class="alert d-flex gap-2" role="status">
        <i class="bi flex-shrink-0"></i>
        <div>
            <strong data-campo="titulo"></strong><br>
            <span data-campo="detalle"></span>
        </div>
    </div>
</div>
