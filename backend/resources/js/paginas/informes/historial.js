/**
 * Historial completo de préstamos (informes/historial.blade.php): GET /api/v1/prestamos con
 * los filtros del formulario, que viajan en la dirección (retiro_desde, retiro_hasta,
 * estado, socio, libro) y se envían tal cual a la API.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { estadoDelPrestamo } from '../../comun/prestamos';
import { marcarErrores, mostrarError } from '../../ui/avisos';
import { fechaHora, nombreCompleto } from '../../ui/formato';
import { cargarEnFormulario } from '../../ui/formulario';
import { paginaActual, paginar } from '../../ui/paginacion';
import { clases, listar, mostrarEstado, mostrarSegun, rellenar } from '../../ui/plantillas';

const FILTROS = ['retiro_desde', 'retiro_hasta', 'estado', 'socio', 'libro'];
const POR_PAGINA = 25;

const informe = document.getElementById('informe');
const formulario = document.getElementById('form-filtros');

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    const parametros = new URLSearchParams(window.location.search);
    const filtros = Object.fromEntries(FILTROS.map((campo) => [campo, (parametros.get(campo) ?? '').trim()]));
    filtros.estado ||= 'todos';
    cargarEnFormulario(formulario, filtros);

    try {
        const { data, meta } = await api.obtener('/prestamos', { ...filtros, page: paginaActual(), por_pagina: POR_PAGINA });

        rellenar(informe.querySelector('[data-estado="datos"] > p'), { total: meta.total });
        listar(informe.querySelector('[data-lista]'), document.getElementById('fila-historial'), data, {
            calculados: {
                socio_nombre: (p) => nombreCompleto(p.socio),
                retiro: (p) => fechaHora(p.fecha_retiro),
                vencimiento: (p) => fechaHora(p.fecha_vencimiento),
                devolucion: (p) => (p.fecha_devolucion ? fechaHora(p.fecha_devolucion) : '-'),
            },
            ajustar: (fila, prestamo) => {
                mostrarSegun(fila, prestamo);
                const estado = estadoDelPrestamo(prestamo);
                const badge = fila.querySelector('[data-estado-prestamo]');
                badge.textContent = estado.texto === 'VENCIDO' ? 'Vencido' : estado.texto;
                clases(badge, estado.clase);
            },
        });
        informe.querySelector('[data-vacio]').classList.toggle('d-none', data.length > 0);
        paginar(informe.querySelector('[data-paginacion]'), meta);
        mostrarEstado(informe, 'datos');
    } catch (error) {
        mostrarEstado(informe, 'error');
        // Un filtro inválido (p. ej. "hasta" anterior a "desde") se marca en su campo.
        if (!(error.esValidacion && marcarErrores(formulario, error.errores))) {
            mostrarError(error);
        }
    }
}
