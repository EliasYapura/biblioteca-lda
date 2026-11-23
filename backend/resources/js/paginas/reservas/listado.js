/**
 * Listado de reservas (reservas/index.blade.php): GET /api/v1/reservas con el filtro de
 * estado (?filtro= en la dirección, `estado` en la API) y paginado, el retiro y la
 * cancelación con motivo.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { conectarRetiro, diasHastaElInicio, estadoDeLaReserva, estaPendiente, fechaDeReserva } from '../../comun/reservas';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { fechaHora, nombreCompleto } from '../../ui/formato';
import { paginaActual, paginar } from '../../ui/paginacion';
import { clases, listar, mostrarEstado, mostrarSegun } from '../../ui/plantillas';

const FILTROS = ['pendientes', 'vencidas', 'ejecutadas', 'canceladas', 'todas'];
const POR_PAGINA = 20;

if (obtenerSesion()) {
    conectarRetiro();
    conectarConfirmaciones();
    cargar();
}

async function cargar() {
    const listado = document.getElementById('listado');
    const pedido = new URLSearchParams(window.location.search).get('filtro');
    const filtro = FILTROS.includes(pedido) ? pedido : 'pendientes';

    document.querySelectorAll('#filtros [data-filtro]').forEach((enlace) => {
        enlace.classList.toggle('active', enlace.dataset.filtro === filtro);
    });
    document.getElementById('titulo-filtro').textContent = filtro;

    try {
        const { data, meta } = await api.obtener('/reservas', { estado: filtro, page: paginaActual(), por_pagina: POR_PAGINA });

        listar(listado.querySelector('[data-lista]'), document.getElementById('fila-reserva'), data, {
            calculados: {
                socio_nombre: (r) => nombreCompleto(r.socio),
                inicio: (r) => fechaDeReserva(r.fecha_inicio),
                fin: (r) => fechaDeReserva(r.fecha_fin),
                retiro: (r) => fechaHora(r.fecha_retiro),
                cancelacion: (r) => fechaHora(r.fecha_cancelacion),
                plazo: (r) => {
                    const dias = diasHastaElInicio(r);
                    if (r.vencida) return `Vencida hace ${dias} día(s)`;
                    return dias === 0 ? 'Hoy' : `En ${dias} día(s)`;
                },
            },
            ajustar: (fila, reserva) => {
                const pendiente = estaPendiente(reserva);
                const estado = estadoDeLaReserva(reserva);

                fila.querySelector('tr').classList.toggle('table-danger', reserva.vencida);
                mostrarSegun(fila, reserva);

                const plazo = fila.querySelector('[data-plazo]');
                plazo.classList.toggle('d-none', !pendiente);
                clases(plazo.querySelector('small'), reserva.vencida ? 'text-danger fw-bold' : 'text-muted');

                const badge = fila.querySelector('[data-estado-reserva]');
                badge.textContent = estado.texto;
                clases(badge, estado.clase);

                fila.querySelectorAll('[data-pendiente]').forEach((boton) => boton.classList.toggle('d-none', !pendiente));
                fila.querySelector('[data-bs-target="#modalRetirar"]').dataset.ruta = `/reservas/${reserva.id_reserva}/ejecucion`;
                const cancelar = fila.querySelector('[data-bs-target="#modalCancelar"]');
                cancelar.dataset.ruta = `/reservas/${reserva.id_reserva}/cancelacion`;
                cancelar.dataset.nombre = `${nombreCompleto(reserva.socio)} - ${reserva.libro.titulo}`;
            },
        });

        mostrarEstado(listado, data.length > 0 ? 'datos' : 'vacio');
        paginar(listado.querySelector('[data-paginacion]'), meta);
    } catch (error) {
        mostrarEstado(listado, 'error');
        mostrarError(error);
    }
}
