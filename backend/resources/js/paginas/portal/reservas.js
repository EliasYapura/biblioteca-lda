/**
 * Reservas del socio (portal/reservas.blade.php), con su token: pendientes (vencidas
 * incluidas), retiradas y canceladas, y la cancelación de una propia con motivo opcional
 * (POST /api/v1/reservas/{id}/cancelacion, RF-09).
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { mostrarEstadoDeLaCuenta } from '../../comun/portal';
import { diasHastaElInicio, fechaDeReserva } from '../../comun/reservas';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { fechaHora } from '../../ui/formato';
import { clases, listar, mostrarEstado } from '../../ui/plantillas';

const COMUNES = {
    inicio: (r) => fechaDeReserva(r.fecha_inicio),
    fin: (r) => fechaDeReserva(r.fecha_fin),
    periodo: (r) => `${fechaDeReserva(r.fecha_inicio)} - ${fechaDeReserva(r.fecha_fin)}`,
    retiro: (r) => fechaHora(r.fecha_retiro),
    cancelacion: (r) => fechaHora(r.fecha_cancelacion),
};

if (obtenerSesion()) {
    conectarConfirmaciones();
    cargar();
}

async function cargar() {
    const secciones = ['pendientes', 'ejecutadas', 'canceladas'].map((id) => document.getElementById(id));

    try {
        const [{ data: cuenta }, { data: pendientes }, { data: ejecutadas }, { data: canceladas }] = await Promise.all([
            api.obtener('/cuenta'),
            api.obtener('/reservas', { estado: 'pendientes', por_pagina: 50 }),
            api.obtener('/reservas', { estado: 'ejecutadas', por_pagina: 30 }),
            api.obtener('/reservas', { estado: 'canceladas', por_pagina: 30 }),
        ]);

        const resumen = cuenta.socio.estado_cuenta.resumen;
        mostrarEstadoDeLaCuenta(resumen, { soloSiNoPuedeOperar: true });
        document.getElementById('nueva-reserva').classList.toggle('d-none', !resumen.puede_operar);

        mostrarSeccion(secciones[0], 'fila-pendiente', pendientes, ajustarPendiente);
        mostrarSeccion(secciones[1], 'fila-ejecutada', ejecutadas);
        mostrarSeccion(secciones[2], 'fila-cancelada', canceladas);
    } catch (error) {
        secciones.forEach((seccion) => mostrarEstado(seccion, 'error'));
        mostrarError(error);
    }
}

function mostrarSeccion(seccion, plantilla, reservas, ajustar) {
    listar(seccion.querySelector('[data-lista]'), document.getElementById(plantilla), reservas, { calculados: COMUNES, ajustar });
    mostrarEstado(seccion, reservas.length > 0 ? 'datos' : 'vacio');
}

function ajustarPendiente(fila, reserva) {
    fila.querySelector('tr').classList.toggle('table-danger', reserva.vencida);

    const badge = fila.querySelector('[data-estado-reserva]');
    badge.textContent = reserva.vencida ? 'Vencida' : 'Pendiente';
    clases(badge, reserva.vencida ? 'bg-danger' : 'bg-warning text-dark');

    // Cuántos días faltan para retirar, como mostraba el portal.
    const dias = diasHastaElInicio(reserva);
    const restantes = fila.querySelector('[data-restantes]');
    if (reserva.vencida) {
        const aviso = document.createElement('span');
        aviso.className = 'text-danger';
        aviso.textContent = 'No se retiró en fecha';
        restantes.append(aviso);
    } else if (dias === 0) {
        const hoy = document.createElement('strong');
        hoy.textContent = 'Retirar hoy';
        restantes.append(hoy);
    } else {
        restantes.textContent = `Faltan ${dias} día(s) para retirar`;
    }

    const cancelar = fila.querySelector('[data-bs-target="#modalCancelarReserva"]');
    cancelar.dataset.ruta = `/reservas/${reserva.id_reserva}/cancelacion`;
    cancelar.dataset.nombre = reserva.libro.titulo;
}
