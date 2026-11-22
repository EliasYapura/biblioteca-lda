/**
 * Listado de socios (socios/index.blade.php): GET /api/v1/socios con búsqueda y paginado,
 * y la baja con motivo (DELETE /api/v1/socios/{id}).
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { nombreCompleto } from '../../ui/formato';
import { paginaActual, paginar } from '../../ui/paginacion';
import { clases, listar, mostrarEstado } from '../../ui/plantillas';

const POR_PAGINA = 15;

if (obtenerSesion()) {
    conectarConfirmaciones();
    cargar();
}

async function cargar() {
    const listado = document.getElementById('listado');
    const buscar = (new URLSearchParams(window.location.search).get('buscar') ?? '').trim();

    document.querySelector('#form-busqueda [name="buscar"]').value = buscar;
    document.getElementById('limpiar-busqueda').classList.toggle('d-none', buscar === '');

    try {
        const { data, meta } = await api.obtener('/socios', { buscar, page: paginaActual(), por_pagina: POR_PAGINA });

        listar(listado.querySelector('[data-lista]'), document.getElementById('fila-socio'), data, {
            calculados: {
                nombre_completo: nombreCompleto,
                tipo_etiqueta: (socio) => (socio.tipo === 'alumno' ? 'Alumno' : 'Profesor'),
            },
            ajustar: (fila, socio) => {
                clases(fila.querySelector('[data-tipo]'), socio.tipo === 'alumno' ? 'bg-primary' : 'bg-success');

                const estado = fila.querySelector('[data-estado-socio]');
                const sancionado = socio.estado_cuenta.sancionado;
                estado.textContent = sancionado ? 'Sancionado' : 'Activo';
                clases(estado, sancionado ? 'bg-danger' : 'bg-success');

                const baja = fila.querySelector('[data-bs-target="#modalBaja"]');
                baja.dataset.ruta = `/socios/${socio.id_socio}`;
                baja.dataset.nombre = nombreCompleto(socio);
            },
        });

        listado.querySelector('[data-mensaje-vacio]').textContent = buscar === ''
            ? 'No hay socios registrados'
            : `No se encontraron socios con el criterio de búsqueda "${buscar}"`;
        mostrarEstado(listado, data.length > 0 ? 'datos' : 'vacio');
        paginar(listado.querySelector('[data-paginacion]'), meta);
    } catch (error) {
        mostrarEstado(listado, 'error');
        mostrarError(error);
    }
}
