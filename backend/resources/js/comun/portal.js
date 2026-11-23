/**
 * Lo que comparten las páginas del socio (el portal web y el inicio): el aviso del estado
 * de la cuenta y la regla de si puede pedir la renovación de un préstamo.
 *
 * Todo sale de la API con el token del socio, que sólo ve lo suyo.
 */

import { fecha } from '../ui/formato';
import { clases, rellenar } from '../ui/plantillas';

/**
 * Completa el aviso de portal/partials/estado-cuenta con estado_cuenta.resumen.
 *
 * @param {object} resumen  { nivel, icono, titulo, detalle, puede_operar }
 * @param {object} [opciones]
 * @param {boolean} [opciones.soloSiNoPuedeOperar=false]  Las páginas de préstamos y
 *        reservas sólo lo muestran cuando hay algo que impide operar.
 */
export function mostrarEstadoDeLaCuenta(resumen, { soloSiNoPuedeOperar = false } = {}) {
    const contenedor = document.getElementById('estado-cuenta');
    if (!contenedor || (soloSiNoPuedeOperar && resumen.puede_operar)) {
        return;
    }

    clases(contenedor.querySelector('.alert'), `alert-${resumen.nivel}`);
    clases(contenedor.querySelector('.bi'), `bi-${resumen.icono}`);
    rellenar(contenedor, resumen);
    contenedor.classList.remove('d-none');
}

/**
 * Por qué el socio no puede pedir la renovación de un préstamo, o null si puede.
 *
 * Espejo de SolicitudRenovacionService::motivoNoRenovable y de la misma regla de la
 * aplicación (mobile/lib/core/reglas/reglas_biblioteca.dart), para no ofrecer un botón
 * que termina en error. La API la vuelve a verificar al recibir el pedido.
 *
 * @param {object} prestamo  PrestamoResource, con su última solicitud de renovación.
 * @param {object} socio     SocioResource de GET /cuenta.
 * @param {object[]} activos Los préstamos activos del socio.
 */
export function motivoNoPuedeSolicitar(prestamo, socio, activos) {
    if (prestamo.solicitud_renovacion?.estado === 'pendiente') {
        return null; // Se muestra como "Solicitada", no como un impedimento.
    }
    if (prestamo.renovado) return 'Este préstamo ya fue renovado anteriormente.';
    if (prestamo.fecha_devolucion !== null) return 'El préstamo no está activo.';
    if (prestamo.vencido) return 'El préstamo está vencido, no se puede renovar.';

    const estado = socio.estado_cuenta;
    if (estado.suspendido_hasta) {
        return `La cuenta del socio está suspendida hasta el ${fecha(estado.suspendido_hasta)}.`;
    }
    if (estado.sancionado) return 'El socio está sancionado y no puede renovar préstamos.';
    if (activos.some((otro) => otro.id_prestamo !== prestamo.id_prestamo && otro.vencido)) {
        return 'El socio tiene otros préstamos vencidos sin devolver.';
    }
    if (prestamo.solicitud_renovacion?.estado === 'rechazada') {
        return 'La biblioteca ya rechazó la renovación de este préstamo. Se pide una sola vez: para más tiempo, hay que consultar en la biblioteca.';
    }

    return null;
}

export const ESTADOS_SOLICITUD = {
    aprobada: { etiqueta: 'Aprobada', clase: 'bg-success' },
    rechazada: { etiqueta: 'Rechazada', clase: 'bg-danger' },
    pendiente: { etiqueta: 'Pendiente', clase: 'bg-warning text-dark' },
};
