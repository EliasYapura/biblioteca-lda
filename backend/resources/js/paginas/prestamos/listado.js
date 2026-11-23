/**
 * Listado de préstamos (prestamos/index.blade.php): GET /api/v1/prestamos con el filtro de
 * estado (?filtro= en la dirección, `estado` en la API) y paginado, y la renovación.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { conectarRenovacion, diasRestantes, estaActivo, estadoDelPrestamo, motivoNoRenovable } from '../../comun/prestamos';
import { mostrarError } from '../../ui/avisos';
import { fechaHora, nombreCompleto } from '../../ui/formato';
import { paginaActual, paginar } from '../../ui/paginacion';
import { clases, listar, mostrarEstado, mostrarSegun } from '../../ui/plantillas';

const FILTROS = { activos: 'activos', vencidos: 'vencidos', devueltos: 'devueltos', todos: 'todos' };
const POR_PAGINA = 20;

if (obtenerSesion()) {
    conectarRenovacion();
    cargar();
}

async function cargar() {
    const listado = document.getElementById('listado');
    const pedido = new URLSearchParams(window.location.search).get('filtro');
    const filtro = pedido in FILTROS ? pedido : 'activos';

    document.querySelectorAll('#filtros [data-filtro]').forEach((enlace) => {
        enlace.classList.toggle('active', enlace.dataset.filtro === filtro);
    });
    document.getElementById('titulo-filtro').textContent = FILTROS[filtro];

    try {
        const { data, meta } = await api.obtener('/prestamos', { estado: filtro, page: paginaActual(), por_pagina: POR_PAGINA });

        listar(listado.querySelector('[data-lista]'), document.getElementById('fila-prestamo'), data, {
            calculados: {
                socio_nombre: (p) => nombreCompleto(p.socio),
                tipo_etiqueta: (p) => (p.tipo === 'sala' ? 'Sala' : 'Normal'),
                retiro: (p) => fechaHora(p.fecha_retiro),
                vencimiento: (p) => fechaHora(p.fecha_vencimiento),
                plazo: (p) => (p.vencido ? `${p.dias_retraso} día(s) de retraso` : `${diasRestantes(p)} día(s) restantes`),
            },
            ajustar: (fila, prestamo) => {
                const activo = estaActivo(prestamo);
                const estado = estadoDelPrestamo(prestamo);

                fila.querySelector('tr').classList.toggle('table-danger', prestamo.vencido);
                clases(fila.querySelector('[data-tipo]'), prestamo.tipo === 'sala' ? 'bg-secondary' : 'bg-primary');
                mostrarSegun(fila, prestamo);

                const plazo = fila.querySelector('[data-plazo]');
                plazo.classList.toggle('d-none', !activo);
                clases(plazo.querySelector('small'), prestamo.vencido ? 'text-danger fw-bold' : 'text-muted');

                const badge = fila.querySelector('[data-estado-prestamo]');
                badge.textContent = estado.texto;
                clases(badge, estado.clase);

                fila.querySelector('[data-devolver]').classList.toggle('d-none', !activo);
                const renovar = fila.querySelector('[data-renovar]');
                renovar.classList.toggle('d-none', motivoNoRenovable(prestamo) !== null);
                renovar.dataset.ruta = `/prestamos/${prestamo.id_prestamo}/renovacion`;
            },
        });

        mostrarEstado(listado, data.length > 0 ? 'datos' : 'vacio');
        paginar(listado.querySelector('[data-paginacion]'), meta);
    } catch (error) {
        mostrarEstado(listado, 'error');
        mostrarError(error);
    }
}
