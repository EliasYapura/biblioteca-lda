/**
 * Ficha del socio (socios/show.blade.php): GET /api/v1/socios/{id}, con el historial de
 * sanciones y las imágenes del DNI, y el levantamiento de la sanción
 * (DELETE /api/v1/socios/{id}/sancion).
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { fecha, fechaHora, nombreCompleto } from '../../ui/formato';
import { mostrarImagenProtegida } from '../../ui/formulario';
import { clases, listar, mostrarEstado, rellenar } from '../../ui/plantillas';

const ACCIONES = {
    aplicada: { etiqueta: 'Aplicada', clase: 'bg-danger' },
    levantada: { etiqueta: 'Levantada', clase: 'bg-success' },
    suspension_aplicada: { etiqueta: 'Suspensión aplicada', clase: 'bg-danger' },
    suspension_cumplida: { etiqueta: 'Suspensión cumplida', clase: 'bg-success' },
};

const ficha = document.getElementById('ficha');

if (obtenerSesion()) {
    conectarConfirmaciones();
    cargar();
}

async function cargar() {
    try {
        const { data: socio } = await api.obtener(`/socios/${ficha.dataset.idSocio}`);

        rellenar(ficha, socio, {
            tipo_etiqueta: (s) => (s.tipo === 'alumno' ? 'Alumno' : 'Profesor'),
            etiqueta_carreras: (s) => (s.tipo === 'alumno' ? 'Carreras' : 'Materias a cargo'),
            alta: (s) => fechaHora(s.fecha_alta),
        });

        const tipo = ficha.querySelector('[data-tipo]');
        clases(tipo, socio.tipo === 'alumno' ? 'bg-primary' : 'bg-success');
        clases(tipo.querySelector('.bi'), socio.tipo === 'alumno' ? 'bi-book' : 'bi-mortarboard');

        const activo = ficha.querySelector('[data-activo]');
        activo.textContent = socio.activo ? 'ACTIVO' : 'INACTIVO';
        clases(activo, socio.activo ? 'bg-success' : 'bg-danger');

        mostrarEstadoDeSancion(socio);
        mostrarEstado(ficha, 'datos');
        mostrarHistorial(socio.historial_sanciones ?? []);
        mostrarImagenes(socio);
    } catch (error) {
        mostrarEstado(ficha, 'error');
        mostrarError(error);
    }
}

function mostrarEstadoDeSancion(socio) {
    const estado = socio.estado_cuenta;
    const caja = document.getElementById('estado-socio');
    const suspendido = estado.suspendido_hasta !== null;
    const tope = estado.sanciones_para_suspender;

    let clase = 'alert-success';
    let icono = 'bi-check-circle';
    let titulo = 'Socio activo y habilitado para realizar operaciones';
    let detalle = '';

    if (suspendido) {
        clase = 'alert-danger';
        icono = 'bi-slash-circle';
        titulo = `Cuenta SUSPENDIDA hasta el ${fecha(estado.suspendido_hasta)} (${estado.dias_de_suspension_restantes} día/s)`;
        detalle = `Acumuló ${tope} sanciones. La suspensión termina sola al cumplirse el plazo.`;
    } else if (estado.sancionado) {
        clase = 'alert-warning';
        icono = 'bi-exclamation-triangle';
        titulo = 'Socio SANCIONADO - No puede realizar préstamos ni reservas';
        detalle = `Sanciones acumuladas: ${estado.sanciones_vigentes} de ${tope}. Al llegar a ${tope} la cuenta queda suspendida.`;
    }

    clases(caja, clase);
    clases(caja.querySelector('.bi'), icono);
    caja.querySelector('[data-estado-titulo]').textContent = titulo;
    caja.querySelector('[data-estado-detalle]').textContent = detalle;

    const levantar = document.getElementById('levantar-sancion');
    levantar.dataset.nombre = nombreCompleto(socio);
    levantar.classList.toggle('d-none', !(estado.sancionado || suspendido));
}

function mostrarHistorial(registros) {
    const historial = document.getElementById('historial');

    listar(historial.querySelector('[data-lista]'), document.getElementById('fila-sancion'), registros, {
        calculados: {
            fecha_formateada: (r) => fechaHora(r.fecha),
            accion_etiqueta: (r) => ACCIONES[r.accion]?.etiqueta ?? r.accion,
        },
        ajustar: (fila, r) => clases(fila.querySelector('[data-accion]'), ACCIONES[r.accion]?.clase ?? 'bg-secondary'),
    });
    mostrarEstado(historial, registros.length > 0 ? 'datos' : 'vacio');
}

function mostrarImagenes(socio) {
    ficha.querySelectorAll('[data-lado]').forEach((contenedor) => {
        const lado = contenedor.dataset.lado;
        const cargada = socio.dni_cargado[lado];

        contenedor.querySelector('[data-sin-imagen]').classList.toggle('d-none', cargada);
        if (!cargada) {
            return;
        }

        const conImagen = contenedor.querySelector('[data-con-imagen]');
        mostrarImagenProtegida(conImagen.querySelector('img'), `/socios/${socio.id_socio}/dni/${lado}`, conImagen.querySelector('a'))
            .then(() => conImagen.classList.remove('d-none'))
            .catch(() => contenedor.querySelector('[data-sin-imagen]').classList.remove('d-none'));
    });
}
