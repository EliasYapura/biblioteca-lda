/**
 * Formulario de nueva reserva del personal (reservas/create.blade.php), hasta que pase a
 * la API: la búsqueda ya usa la API (comun/seleccion.js), pero el formulario todavía se
 * envía al servidor web.
 */

import { obtenerSesion } from './api/sesion';
import { conectarSeleccion } from './comun/seleccion';

const formulario = document.querySelector('form[data-modo="reserva"]');

if (formulario && obtenerSesion()) {
    const seleccion = conectarSeleccion(formulario, 'reserva');

    formulario.addEventListener('submit', (evento) => {
        if (!seleccion.completa()) {
            evento.preventDefault();
        }
    });
}
