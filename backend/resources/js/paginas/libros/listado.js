/**
 * Listado de libros (libros/index.blade.php): GET /api/v1/libros con búsqueda y paginado,
 * y la baja con motivo (DELETE /api/v1/libros/{id}).
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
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
        const { data, meta } = await api.obtener('/libros', { buscar, page: paginaActual(), por_pagina: POR_PAGINA });

        listar(listado.querySelector('[data-lista]'), document.getElementById('fila-libro'), data, {
            ajustar: (fila, libro) => {
                clases(fila.querySelector('[data-disponibles]'), libro.ejemplares_disponibles > 0 ? 'bg-success' : 'bg-danger');

                const baja = fila.querySelector('[data-bs-target="#modalBaja"]');
                baja.dataset.ruta = `/libros/${libro.id_libro}`;
                baja.dataset.nombre = libro.titulo;
            },
        });

        listado.querySelector('[data-mensaje-vacio]').textContent = buscar === ''
            ? 'No hay libros registrados'
            : `No se encontraron libros con el criterio de búsqueda "${buscar}"`;
        mostrarEstado(listado, data.length > 0 ? 'datos' : 'vacio');
        paginar(listado.querySelector('[data-paginacion]'), meta);
    } catch (error) {
        mostrarEstado(listado, 'error');
        mostrarError(error);
    }
}
