/**
 * Estados de los ejemplares, con los mismos nombres y colores que usaba el mostrador
 * (Ejemplar::badge_estado), y las tarjetas de ejemplares por estado
 * (ejemplares/_estadisticas.blade.php).
 */

export const ESTADOS_EJEMPLAR = {
    disponible: { etiqueta: 'Disponible', clase: 'bg-success' },
    prestado: { etiqueta: 'Prestado', clase: 'bg-warning text-dark' },
    reservado: { etiqueta: 'Reservado', clase: 'bg-info' },
    en_sala: { etiqueta: 'En sala', clase: 'bg-secondary' },
};

export function estadoDelEjemplar(estado) {
    return ESTADOS_EJEMPLAR[estado] ?? { etiqueta: estado, clase: 'bg-danger' };
}

/**
 * Completa las tarjetas [data-estadistica] con el total y la cantidad por estado.
 *
 * @param {ParentNode} raiz
 * @param {number} total  Ejemplares activos del libro (total_ejemplares).
 * @param {{estado: string}[]} ejemplares  Ejemplares activos (GET /libros/{id}/ejemplares).
 */
export function mostrarEstadisticas(raiz, total, ejemplares) {
    const porEstado = ejemplares.reduce((cuenta, { estado }) => ({ ...cuenta, [estado]: (cuenta[estado] ?? 0) + 1 }), {});

    raiz.querySelectorAll('[data-estadistica]').forEach((el) => {
        const clave = el.dataset.estadistica;
        el.textContent = clave === 'total' ? total : (porEstado[clave] ?? 0);
    });
}
