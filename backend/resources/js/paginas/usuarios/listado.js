/**
 * Listado de usuarios (usuarios/index.blade.php), sólo para el administrador:
 * GET /api/v1/usuarios con búsqueda y paginado (incluye los dados de baja), la baja
 * (DELETE /api/v1/usuarios/{id}) y la reactivación (POST …/reactivacion).
 */

import { api } from '../../api/cliente';
import { obtenerSesion } from '../../api/sesion';
import { estadoDeLaCuenta, rolDe } from '../../comun/usuarios';
import { mostrarError } from '../../ui/avisos';
import { conectarConfirmaciones } from '../../ui/confirmacion';
import { fecha, nombreCompleto } from '../../ui/formato';
import { paginaActual, paginar } from '../../ui/paginacion';
import { clases, listar, mostrarEstado, mostrarSegun } from '../../ui/plantillas';

const POR_PAGINA = 20;

const sesion = obtenerSesion();

if (sesion) {
    conectarConfirmaciones();
    cargar();
}

async function cargar() {
    const listado = document.getElementById('listado');
    const buscar = (new URLSearchParams(window.location.search).get('buscar') ?? '').trim();
    document.querySelector('#form-busqueda [name="buscar"]').value = buscar;

    try {
        const { data, meta } = await api.obtener('/usuarios', { buscar, page: paginaActual(), por_pagina: POR_PAGINA });

        listar(listado.querySelector('[data-lista]'), document.getElementById('fila-usuario'), data, {
            calculados: {
                socio_nombre: (u) => nombreCompleto(u.socio),
                creacion: (u) => fecha(u.fecha_creacion),
            },
            ajustar: (fila, usuario) => {
                // El administrador no se da de baja a sí mismo (la API respondería 409).
                const propio = usuario.id_usuario === sesion.usuario.id_usuario;
                mostrarSegun(fila, usuario);
                fila.querySelector('[data-propio]').classList.toggle('d-none', !propio);

                const rol = rolDe(usuario);
                const badgeRol = fila.querySelector('[data-rol]');
                badgeRol.textContent = rol.etiqueta;
                clases(badgeRol, rol.clase);

                const estado = estadoDeLaCuenta(usuario);
                const badgeEstado = fila.querySelector('[data-estado-cuenta]');
                badgeEstado.textContent = estado.etiqueta;
                clases(badgeEstado, estado.clase);

                const baja = fila.querySelector('[data-baja]');
                baja.classList.toggle('d-none', propio || !usuario.activo);
                baja.dataset.ruta = `/usuarios/${usuario.id_usuario}`;
                baja.dataset.pregunta = `¿Dar de baja a "${usuario.nombre_usuario}"? No podrá iniciar sesión, y se cierran las sesiones que tenga abiertas.`;
                baja.dataset.exito = `Usuario "${usuario.nombre_usuario}" dado de baja.`;

                const reactivar = fila.querySelector('[data-reactivar]');
                reactivar.classList.toggle('d-none', propio || usuario.activo);
                reactivar.dataset.ruta = `/usuarios/${usuario.id_usuario}/reactivacion`;
                reactivar.dataset.pregunta = `¿Reactivar a "${usuario.nombre_usuario}"?`;
                reactivar.dataset.exito = `Usuario "${usuario.nombre_usuario}" reactivado.`;
            },
        });

        listado.querySelector('[data-mensaje-vacio]').textContent = buscar === ''
            ? 'No hay usuarios registrados'
            : `No se encontraron usuarios con "${buscar}"`;
        mostrarEstado(listado, data.length > 0 ? 'datos' : 'vacio');
        paginar(listado.querySelector('[data-paginacion]'), meta);
    } catch (error) {
        mostrarEstado(listado, 'error');
        mostrarError(error);
    }
}
