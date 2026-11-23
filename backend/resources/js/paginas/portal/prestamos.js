/**
 * Préstamos del socio (portal/prestamos.blade.php), con su token: los activos, el
 * historial y sus solicitudes de renovación. Desde acá pide la renovación
 * (POST /api/v1/prestamos/{id}/solicitudes-renovacion), que no renueva: queda pendiente
 * hasta que la resuelve la biblioteca.
 */

import { api, pedir } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { fechaConDia } from '../../comun/prestamos';
import { ESTADOS_SOLICITUD, motivoNoPuedeSolicitar, mostrarEstadoDeLaCuenta } from '../../comun/portal';
import { mostrarError } from '../../ui/avisos';
import { fecha, fechaHora } from '../../ui/formato';
import { clases, listar, mostrarEstado, mostrarSegun, rellenar } from '../../ui/plantillas';

const COMUNES = {
    tipo_etiqueta: (p) => (p.tipo === 'sala' ? 'Sala' : 'Normal'),
    retiro: (p) => fecha(p.fecha_retiro),
    renovado_texto: (p) => (p.renovado ? 'Sí' : 'No'),
};

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    const activosEl = document.getElementById('activos');
    const historialEl = document.getElementById('historial');

    try {
        const [{ data: cuenta }, { data: activos }, { data: devueltos }, { data: solicitudes }] = await Promise.all([
            api.obtener('/cuenta'),
            api.obtener('/prestamos', { estado: 'activos', por_pagina: 50 }),
            api.obtener('/prestamos', { estado: 'devueltos', por_pagina: 50 }),
            api.obtener('/solicitudes-renovacion', { estado: 'todas', por_pagina: 20 }),
        ]);
        const socio = cuenta.socio;

        mostrarEstadoDeLaCuenta(socio.estado_cuenta.resumen, { soloSiNoPuedeOperar: true });
        rellenar(document.querySelector('.card-header'), { cantidad_activos: activos.length });

        listar(activosEl.querySelector('[data-lista]'), document.getElementById('fila-activo'), activos, {
            calculados: {
                ...COMUNES,
                vence: (p) => fechaConDia(p.fecha_vencimiento),
                solicitada_el: (p) => fechaHora(p.solicitud_renovacion?.fecha_solicitud),
            },
            ajustar: (fila, prestamo) => ajustarActivo(fila, prestamo, socio, activos),
        });
        mostrarEstado(activosEl, activos.length > 0 ? 'datos' : 'vacio');

        listar(historialEl.querySelector('[data-lista]'), document.getElementById('fila-devuelto'), devueltos, {
            calculados: {
                ...COMUNES,
                vencimiento: (p) => fechaHora(p.fecha_vencimiento),
                devolucion: (p) => fechaHora(p.fecha_devolucion),
            },
            ajustar: (fila, prestamo) => mostrarSegun(fila, prestamo),
        });
        mostrarEstado(historialEl, devueltos.length > 0 ? 'datos' : 'vacio');

        mostrarSolicitudes(solicitudes);
    } catch (error) {
        mostrarEstado(activosEl, 'error');
        mostrarEstado(historialEl, 'error');
        mostrarError(error);
    }
}

function ajustarActivo(fila, prestamo, socio, activos) {
    fila.querySelector('tr').classList.toggle('table-danger', prestamo.vencido);

    const estado = fila.querySelector('[data-estado-prestamo]');
    estado.textContent = prestamo.vencido ? `Vencido (${prestamo.dias_retraso} día/s)` : 'En término';
    clases(estado, prestamo.vencido ? 'bg-danger' : 'bg-success');

    const pendiente = prestamo.solicitud_renovacion?.estado === 'pendiente';
    const motivo = motivoNoPuedeSolicitar(prestamo, socio, activos);

    fila.querySelector('[data-solicitada]').classList.toggle('d-none', !pendiente);
    const motivoEl = fila.querySelector('[data-motivo]');
    motivoEl.textContent = motivo ?? '';
    motivoEl.classList.toggle('d-none', pendiente || motivo === null);

    const solicitar = fila.querySelector('[data-solicitar]');
    solicitar.classList.toggle('d-none', pendiente || motivo !== null);
    solicitar.addEventListener('click', () => solicitarRenovacion(solicitar, prestamo));
}

async function solicitarRenovacion(boton, prestamo) {
    boton.disabled = true;
    try {
        await pedir('POST', `/prestamos/${prestamo.id_prestamo}/solicitudes-renovacion`);
        dejarAviso('Solicitud enviada. La biblioteca va a revisarla y el resultado aparecerá en esta pantalla.', 'success');
        window.location.reload();
    } catch (error) {
        boton.disabled = false;
        mostrarError(error);
    }
}

function mostrarSolicitudes(solicitudes) {
    const tarjeta = document.getElementById('solicitudes');
    if (solicitudes.length === 0) {
        return;
    }

    listar(tarjeta.querySelector('[data-lista]'), document.getElementById('fila-solicitud'), solicitudes, {
        calculados: {
            solicitada: (s) => fechaHora(s.fecha_solicitud),
            respuesta: (s) => s.motivo_resolucion ?? '—',
            resuelta: (s) => fechaHora(s.fecha_resolucion),
        },
        ajustar: (fila, solicitud) => {
            const estado = ESTADOS_SOLICITUD[solicitud.estado] ?? ESTADOS_SOLICITUD.pendiente;
            const badge = fila.querySelector('[data-estado-solicitud]');
            badge.textContent = estado.etiqueta;
            clases(badge, estado.clase);
        },
    });
    tarjeta.classList.remove('d-none');
}
