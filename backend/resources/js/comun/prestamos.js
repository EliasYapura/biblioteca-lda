/**
 * Lo que comparten las páginas de préstamos: el estado como lo mostraba el mostrador, si
 * se puede renovar (la API vuelve a verificarlo), la tarjeta de datos
 * (prestamos/_info.blade.php) y el modal de renovación (prestamos/_modal-renovar).
 */

import { pedir } from '../api/cliente';
import { dejarAviso } from '../api/sesion';
import { mientrasEspera, mostrarError } from '../ui/avisos';
import { fechaHora, nombreCompleto } from '../ui/formato';
import { clases, mostrarSegun, rellenar } from '../ui/plantillas';

const DIAS = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

export function estaActivo(prestamo) {
    return prestamo.fecha_devolucion === null;
}

/**
 * El motivo por el que no se puede renovar, o null si se puede (Prestamo::motivoNoRenovable).
 */
export function motivoNoRenovable(prestamo) {
    if (prestamo.renovado) return 'Este préstamo ya fue renovado anteriormente.';
    if (!estaActivo(prestamo)) return 'El préstamo no está activo.';
    if (prestamo.vencido) return 'El préstamo está vencido, no se puede renovar.';
    return null;
}

/**
 * "Lunes 03/11/2026 18:00", como DiasHabiles::formatear.
 */
export function fechaConDia(iso) {
    return iso ? `${DIAS[new Date(iso).getDay()]} ${fechaHora(iso)}` : '-';
}

/**
 * Días corridos que faltan para el vencimiento, como el listado del mostrador.
 */
export function diasRestantes(prestamo) {
    return Math.max(0, Math.floor((Date.parse(prestamo.fecha_vencimiento) - Date.now()) / 86_400_000));
}

/**
 * La etiqueta del estado: VENCIDO, Activo o Devuelto.
 *
 * @returns {{texto: string, clase: string}}
 */
export function estadoDelPrestamo(prestamo) {
    if (prestamo.vencido) return { texto: 'VENCIDO', clase: 'bg-danger' };
    if (estaActivo(prestamo)) return { texto: 'Activo', clase: 'bg-warning text-dark' };
    return { texto: 'Devuelto', clase: 'bg-success' };
}

/**
 * Completa la tarjeta de datos del préstamo (prestamos/_info.blade.php).
 *
 * @param {ParentNode} raiz
 * @param {object} prestamo  PrestamoResource.
 * @param {object} socio     SocioResource (GET /socios/{id}): teléfono, correo y sanción.
 */
export function mostrarInfo(raiz, prestamo, socio) {
    rellenar(raiz, prestamo, {
        socio_nombre: () => nombreCompleto(socio),
        socio_dni: () => socio.dni,
        socio_telefono: () => socio.telefono,
        socio_correo: () => socio.correo,
        retiro: (p) => fechaConDia(p.fecha_retiro),
        vencimiento: (p) => fechaConDia(p.fecha_vencimiento),
        tipo_etiqueta: (p) => (p.tipo === 'sala' ? 'Consulta en Sala' : 'Préstamo Normal'),
    });
    mostrarSegun(raiz, { ...prestamo, socio_sancionado: socio.estado_cuenta.sancionado });

    clases(raiz.querySelector('[data-tipo]'), prestamo.tipo === 'sala' ? 'bg-secondary' : 'bg-primary');
    raiz.querySelector('[data-vencimiento]').classList.toggle('text-danger', prestamo.vencido);
    raiz.querySelector('[data-vencimiento]').classList.toggle('fw-bold', prestamo.vencido);
    raiz.querySelector('[data-enlace-socio]').href = `/socios/${prestamo.id_socio}`;
    raiz.querySelector('[data-enlace-libro]').href = `/libros/${prestamo.libro.id_libro}`;
}

/**
 * Modal de confirmación de la renovación (POST /api/v1/prestamos/{id}/renovacion). El
 * botón que lo abre indica el préstamo en data-ruta.
 */
export function conectarRenovacion() {
    const modal = document.getElementById('modalRenovar');
    if (!modal) {
        return;
    }

    let ruta = null;
    modal.addEventListener('show.bs.modal', (evento) => {
        ruta = evento.relatedTarget?.dataset.ruta;
    });

    const formulario = modal.querySelector('form');
    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();

        mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
            try {
                const { data } = await pedir('POST', ruta);
                dejarAviso(`Préstamo renovado correctamente. Nuevo vencimiento: ${fechaHora(data.fecha_vencimiento)}.`, 'success');
                window.location.assign(`/prestamos/${data.id_prestamo}`);
            } catch (error) {
                window.bootstrap.Modal.getInstance(modal)?.hide();
                mostrarError(error);
            }
        });
    });
}
