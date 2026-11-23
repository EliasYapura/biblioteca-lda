/**
 * Detalle de un usuario (usuarios/show.blade.php): GET /api/v1/usuarios/{id}, con el socio
 * vinculado y lo que permite su rol.
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { estadoDeLaCuenta, PERMISOS_DEL_ROL, rolDe } from '../../comun/usuarios';
import { mostrarError } from '../../ui/avisos';
import { fechaHora, nombreCompleto } from '../../ui/formato';
import { clases, mostrarEstado, mostrarSegun, rellenar } from '../../ui/plantillas';

const ficha = document.getElementById('ficha');

if (obtenerSesion()) {
    cargar();
}

async function cargar() {
    try {
        const { data: usuario } = await api.obtener(`/usuarios/${ficha.dataset.idUsuario}`);
        const rol = rolDe(usuario);
        const estado = estadoDeLaCuenta(usuario);

        rellenar(ficha, usuario, {
            creacion: (u) => fechaHora(u.fecha_creacion),
            socio_nombre: (u) => nombreCompleto(u.socio),
            rol_etiqueta: () => rol.etiqueta,
            permisos_del_rol: (u) => PERMISOS_DEL_ROL[u.rol] ?? '',
        });
        mostrarSegun(ficha, usuario);

        const badgeRol = ficha.querySelector('[data-rol]');
        badgeRol.textContent = rol.etiqueta;
        clases(badgeRol, rol.clase);
        const badgeEstado = ficha.querySelector('[data-estado-cuenta]');
        badgeEstado.textContent = estado.etiqueta;
        clases(badgeEstado, estado.clase);

        mostrarEstado(ficha, 'datos');
    } catch (error) {
        mostrarEstado(ficha, 'error');
        mostrarError(error);
    }
}
