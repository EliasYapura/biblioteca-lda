{{--
    Tabla de préstamos con el contacto del socio. La completa mostrarTablaDePrestamos()
    (resources/js/comun/informes.js). $conRetraso muestra la columna de días de retraso en
    lugar de la de estado.
--}}
@php($conRetraso ??= false)

<div class="table-responsive">
    <table class="table table-sm table-striped align-middle" data-tabla-prestamos data-con-retraso="{{ $conRetraso ? '1' : '0' }}">
        <thead>
            <tr>
                <th>Socio</th>
                <th>DNI</th>
                <th>Contacto</th>
                <th>Libro</th>
                <th>Ejemplar</th>
                <th>Fecha Retiro</th>
                <th>Vencimiento</th>
                <th @class(['text-center' => $conRetraso])>{{ $conRetraso ? 'Días Retraso' : 'Estado' }}</th>
            </tr>
        </thead>
        <tbody data-lista></tbody>
    </table>
</div>

<template id="fila-informe-prestamo">
    <tr>
        <td><a data-href="{{ url('socios') }}/{id_socio}" data-campo="socio_nombre"></a></td>
        <td data-campo="socio.dni"></td>
        <td>
            <small><i class="bi bi-telephone"></i> <span data-campo="socio.telefono"></span><br>
                <i class="bi bi-envelope"></i> <span data-campo="socio.correo"></span></small>
        </td>
        <td data-campo="libro.titulo"></td>
        <td><code data-campo="ejemplar.codigo_ejemplar"></code></td>
        <td data-campo="retiro"></td>
        <td data-campo="vencimiento"></td>
        <td data-columna="retraso" class="text-center"><span class="badge bg-danger" data-campo="dias_retraso"></span></td>
        <td data-columna="estado">
            <span class="badge" data-estado-prestamo></span>
            <small class="text-info d-none" data-si="renovado">Renovado</small>
        </td>
    </tr>
</template>
