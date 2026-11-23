/**
 * Marco común de las páginas con sesión (layouts/app.blade.php).
 *
 * - Sin token en la pestaña, lleva a la página de ingreso.
 * - Si la página pide un permiso (<body data-permiso="…">) que el usuario no tiene, vuelve
 *   al inicio con un aviso.
 * - Arma el menú según los permisos y muestra el usuario y su rol.
 * - Al cargar, actualiza los permisos con GET /sesiones/actual: un cambio de rol o una
 *   baja se aplican en la página siguiente.
 * - Cierra la sesión con DELETE /sesiones/actual.
 */

import { api, irAlIngreso, pedir } from '../api/cliente';
import { actualizarSesion, borrarSesion, dejarAviso, obtenerSesion, tienePermiso, tomarAviso } from '../api/sesion';
import { mostrarAviso } from '../ui/avisos';

const ROLES = {
    administrador: { nombre: 'Administrador', clase: 'bg-danger' },
    operador: { nombre: 'Operador', clase: 'bg-warning text-dark' },
    socio: { nombre: 'Socio', clase: 'bg-info' },
};

const sesion = obtenerSesion();

if (!sesion) {
    irAlIngreso();
} else if (verificarPermisoDeLaPagina()) {
    pintar();
    mostrarAvisoPendiente();
    conectarCierreDeSesion();
    refrescar();
}

/**
 * @returns {boolean} false si la página no corresponde al usuario y se lo redirigió.
 */
function verificarPermisoDeLaPagina() {
    const permiso = document.body.dataset.permiso;
    if (!permiso || tienePermiso(permiso)) {
        return true;
    }

    dejarAviso('No hay permiso para acceder a esa sección.', 'warning');
    window.location.replace('/');
    return false;
}

function pintar() {
    const { usuario } = obtenerSesion();
    const rol = ROLES[usuario.rol] ?? { nombre: usuario.rol, clase: 'bg-secondary' };

    document.querySelectorAll('[data-sesion="nombre"]').forEach((el) => {
        el.textContent = usuario.nombre_usuario;
    });
    document.querySelectorAll('[data-sesion="rol"]').forEach((el) => {
        el.textContent = rol.nombre;
        el.className = `badge ${rol.clase}`;
    });

    // Los elementos del menú vienen ocultos y se muestran según los permisos. Ocultarlos
    // es comodidad, no seguridad: lo que protege los datos es el permiso de cada endpoint.
    document.querySelectorAll('[data-permiso]:not(body)').forEach((el) => {
        el.classList.toggle('d-none', !tienePermiso(el.dataset.permiso));
    });
}

async function refrescar() {
    try {
        const { data } = await api.obtener('/sesiones/actual');
        actualizarSesion(data);

        if (!verificarPermisoDeLaPagina()) {
            return;
        }
        pintar();
        await contarSolicitudesPendientes();
    } catch {
        // Un 401 ya llevó al ingreso; con otros errores se sigue con los datos guardados.
    }
}

/**
 * Aviso del menú con las solicitudes de renovación esperando resolución.
 */
async function contarSolicitudesPendientes() {
    // El del menú y, en la bandeja de solicitudes, el de la pestaña de pendientes.
    const contadores = document.querySelectorAll('[data-contador="solicitudes"]');
    if (contadores.length === 0 || !tienePermiso('solicitudes.resolver')) {
        return;
    }

    const { meta } = await api.obtener('/solicitudes-renovacion', { estado: 'pendiente', por_pagina: 1 });
    contadores.forEach((contador) => {
        contador.textContent = meta.total;
        contador.classList.toggle('d-none', meta.total === 0);
    });
}

function mostrarAvisoPendiente() {
    const aviso = tomarAviso();
    if (aviso) {
        mostrarAviso(aviso.texto, aviso.tipo);
    }
}

function conectarCierreDeSesion() {
    document.querySelectorAll('form[data-cerrar-sesion]').forEach((formulario) => {
        formulario.addEventListener('submit', async (evento) => {
            evento.preventDefault();
            formulario.querySelector('[type="submit"]').disabled = true;

            try {
                await pedir('DELETE', '/sesiones/actual', { irAlIngresoSiVence: false });
            } catch {
                // Si el token ya no servía, la sesión ya estaba cerrada en el servidor.
            }
            borrarSesion();

            // PUENTE TRANSITORIO: el formulario cierra también la sesión de Laravel. Cuando
            // se quite, alcanza con ir a la página de ingreso.
            formulario.submit();
        });
    });
}
