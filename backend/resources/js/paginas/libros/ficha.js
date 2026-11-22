/**
 * Ficha del libro (libros/show.blade.php): GET /api/v1/libros/{id}, con el plazo de
 * novedad vigente, y GET /api/v1/libros/{id}/ejemplares para las estadísticas y los
 * ejemplares disponibles.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { mostrarEstadisticas } from '../../comun/ejemplares';
import { mostrarError } from '../../ui/avisos';
import { fechaHora } from '../../ui/formato';
import { clases, listar, mostrarEstado, mostrarSegun, rellenar } from '../../ui/plantillas';

const ficha = document.getElementById('ficha');
const idLibro = ficha.dataset.idLibro;

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    try {
        const [{ data: libro, criterios }, { data: ejemplares }] = await Promise.all([
            api.obtener(`/libros/${idLibro}`),
            api.obtener(`/libros/${idLibro}/ejemplares`),
        ]);

        const datos = { ...libro, novedad_dias: criterios.novedad_dias, alta: fechaHora(libro.fecha_alta) };
        rellenar(ficha, datos);
        mostrarSegun(ficha, datos);

        const activo = ficha.querySelector('[data-activo]');
        activo.textContent = libro.activo ? 'ACTIVO' : 'INACTIVO';
        clases(activo, libro.activo ? 'bg-success' : 'bg-danger');

        if (libro.portada_url) {
            const portada = document.getElementById('portada');
            portada.src = libro.portada_url;
            portada.alt = `Portada de ${libro.titulo}`;
            portada.classList.remove('d-none');
        }

        mostrarDisponibilidad(libro.ejemplares_disponibles);
        mostrarEstadisticas(ficha, libro.total_ejemplares, ejemplares);

        const disponibles = ejemplares.filter((e) => e.estado === 'disponible');
        const tarjeta = document.getElementById('disponibles');
        listar(tarjeta.querySelector('[data-lista]'), document.getElementById('fila-disponible'), disponibles);
        tarjeta.classList.toggle('d-none', disponibles.length === 0);

        mostrarEstado(ficha, 'datos');
    } catch (error) {
        mostrarEstado(ficha, 'error');
        mostrarError(error);
    }
}

function mostrarDisponibilidad(cantidad) {
    const caja = document.getElementById('disponibilidad');
    const hay = cantidad > 0;

    clases(caja, hay ? 'alert-success' : 'alert-warning');
    clases(caja.querySelector('.bi'), hay ? 'bi-check-circle' : 'bi-exclamation-triangle');
    caja.querySelector('[data-texto]').textContent = hay
        ? `Hay ${cantidad} ejemplar(es) disponible(s) para préstamo`
        : 'No hay ejemplares disponibles en este momento';
}
