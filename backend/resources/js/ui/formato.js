/**
 * Fechas de la API (ISO 8601) en el formato que usa la interfaz: dd/mm/aaaa y hh:mm.
 */

const LOCALE = 'es-AR';

export function fecha(iso) {
    return iso ? new Date(iso).toLocaleDateString(LOCALE, { day: '2-digit', month: '2-digit', year: 'numeric' }) : '';
}

export function hora(iso) {
    return iso ? new Date(iso).toLocaleTimeString(LOCALE, { hour: '2-digit', minute: '2-digit', hour12: false }) : '';
}

export function fechaHora(iso) {
    return iso ? `${fecha(iso)} ${hora(iso)}` : '';
}

/**
 * "Apellido, Nombres", como Socio::nombre_completo.
 */
export function nombreCompleto(socio) {
    return socio ? `${socio.apellido}, ${socio.nombres}` : '';
}
