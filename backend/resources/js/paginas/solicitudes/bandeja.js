/**
 * Bandeja de solicitudes de renovación (solicitudes/index.blade.php), para operadores y
 * administradores: GET /api/v1/solicitudes-renovacion con `estado=pendiente` (por orden
 * de llegada) o `estado=resueltas`, la aprobación (POST …/aprobacion) y el rechazo con
 * motivo (POST …/rechazo).
 *
 * Es el aviso al personal que pide la corrección: las solicitudes del socio quedan acá,
 * con un contador visible en el menú, hasta que alguien las resuelve.
 */

import { api, pedir } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { fechaHora, nombreCompleto } from '../../ui/formato';
import { paginaActual, paginar } from '../../ui/paginacion';
import { clases, listar, mostrarEstado, mostrarSegun } from '../../ui/plantillas';

const ESTADOS = {
    aprobada: { texto: 'Aprobada', clase: 'bg-success' },
    rechazada: { texto: 'Rechazada', clase: 'bg-danger' },
    pendiente: { texto: 'Pendiente', clase: 'bg-warning text-dark' },
};
const POR_PAGINA = 15;

const bandeja = document.getElementById('bandeja');
const pestana = new URLSearchParams(window.location.search).get('estado') === 'resueltas' ? 'resueltas' : 'pendiente';

if (obtenerSesion()) {
    conectarConfirmaciones();
    cargar();
}

async function cargar() {
    document.querySelectorAll('#pestanas [data-pestana]').forEach((enlace) => {
        enlace.classList.toggle('active', enlace.dataset.pestana === pestana);
    });
    mostrarColumnas(document);
    bandeja.querySelector('[data-mensaje-vacio]').textContent = pestana === 'pendiente'
        ? 'No hay solicitudes esperando resolución.'
        : 'Todavía no se resolvió ninguna solicitud.';

    try {
        const { data, meta } = await api.obtener('/solicitudes-renovacion', { estado: pestana, page: paginaActual(), por_pagina: POR_PAGINA });

        listar(bandeja.querySelector('[data-lista]'), document.getElementById('fila-solicitud'), data, {
            calculados: {
                socio_nombre: (s) => nombreCompleto(s.prestamo.socio),
                vencimiento: (s) => fechaHora(s.prestamo.fecha_vencimiento),
                solicitada: (s) => fechaHora(s.fecha_solicitud),
                resuelta: (s) => fechaHora(s.fecha_resolucion),
                resuelta_por_texto: (s) => s.resuelta_por ?? '—',
            },
            ajustar: (fila, solicitud) => {
                mostrarColumnas(fila);
                mostrarSegun(fila, solicitud);

                const estado = ESTADOS[solicitud.estado] ?? ESTADOS.pendiente;
                const badge = fila.querySelector('[data-estado-solicitud]');
                badge.textContent = estado.texto;
                clases(badge, estado.clase);

                fila.querySelector('[data-aprobar]').addEventListener('click', (evento) => aprobar(evento.currentTarget, solicitud));

                const rechazar = fila.querySelector('[data-bs-target="#modalRechazo"]');
                rechazar.dataset.ruta = `/solicitudes-renovacion/${solicitud.id_solicitud}/rechazo`;
                rechazar.dataset.nombre = `${nombreCompleto(solicitud.prestamo.socio)}: ${solicitud.prestamo.libro.titulo}`;
            },
        });

        mostrarEstado(bandeja, data.length > 0 ? 'datos' : 'vacio');
        paginar(bandeja.querySelector('[data-paginacion]'), meta);
    } catch (error) {
        mostrarEstado(bandeja, 'error');
        mostrarError(error);
    }
}

/**
 * La API vuelve a verificar las reglas: si mientras tanto el socio quedó sancionado, la
 * aprobación se rechaza (409) y se informa por qué.
 */
async function aprobar(boton, solicitud) {
    boton.disabled = true;
    try {
        await pedir('POST', `/solicitudes-renovacion/${solicitud.id_solicitud}/aprobacion`);
        dejarAviso('Renovación aprobada. El préstamo quedó renovado.', 'success');
        window.location.reload();
    } catch (error) {
        mostrarError(error);
        // Una aprobación rechazada por las reglas deja la solicitud resuelta: se actualiza
        // la bandeja para que no siga ofreciéndola.
        cargar();
    }
}

/**
 * Las columnas de acciones sólo en las pendientes; las de estado y resolución, sólo en las
 * resueltas.
 */
function mostrarColumnas(raiz) {
    raiz.querySelectorAll('[data-columna]').forEach((celda) => {
        celda.classList.toggle('d-none', celda.dataset.columna !== pestana);
    });
}
