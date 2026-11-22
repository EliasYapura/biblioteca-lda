/**
 * Página de inicio (dashboard.blade.php): el panel del personal con GET /panel, o el del
 * socio con el estado de la cuenta de GET /cuenta (docs/api-contrato.md, 4.6 y 5).
 *
 * Qué sección se ve lo decide marco.js con los permisos; esta página sólo pide los datos
 * de las secciones que corresponden.
 */

import { api } from '../api/cliente';
import { obtenerSesion, tienePermiso } from '../api/sesion';
import { mostrarError } from '../ui/avisos';
import { hora, nombreCompleto } from '../ui/formato';
import { listar, mostrarEstado, rellenar } from '../ui/plantillas';

if (obtenerSesion()) {
    if (tienePermiso('panel.consultar')) {
        cargarPanelDelPersonal();
    }
    if (tienePermiso('cuenta.propia')) {
        cargarEstadoDeLaCuenta();
    }
}

async function cargarPanelDelPersonal() {
    const seccion = document.getElementById('panel-personal');
    const vencenHoy = document.getElementById('vencen-hoy');

    try {
        const { data } = await api.obtener('/panel');

        rellenar(seccion.querySelector('.row'), data);

        listar(vencenHoy.querySelector('[data-lista]'), document.getElementById('fila-vence-hoy'), data.vencen_hoy, {
            calculados: {
                hora: (prestamo) => hora(prestamo.fecha_vencimiento),
                socio: (prestamo) => nombreCompleto(prestamo.socio),
            },
        });
        mostrarEstado(vencenHoy, data.vencen_hoy.length > 0 ? 'datos' : 'vacio');
    } catch (error) {
        mostrarEstado(vencenHoy, 'error');
        mostrarError(error);
    }
}

async function cargarEstadoDeLaCuenta() {
    const contenedor = document.getElementById('estado-cuenta');

    try {
        const { data } = await api.obtener('/cuenta');
        const resumen = data.socio.estado_cuenta.resumen;

        contenedor.querySelector('.alert').classList.add(`alert-${resumen.nivel}`);
        contenedor.querySelector('.bi').classList.add(`bi-${resumen.icono}`);
        rellenar(contenedor, resumen);
        contenedor.classList.remove('d-none');
    } catch (error) {
        mostrarError(error);
    }
}
