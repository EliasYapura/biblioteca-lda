/**
 * Alta y edición de usuarios (usuarios/create.blade.php y usuarios/edit.blade.php):
 * POST /api/v1/usuarios o PATCH /api/v1/usuarios/{id}.
 *
 * El socio vinculado se elige entre los socios activos sin usuario
 * (GET /api/v1/socios?sin_usuario=1); al editar, también el que ya tiene vinculado.
 */

import { api, obtenerTodos } from '../../api/cliente';
import { dejarAviso, obtenerSesion } from '../../api/sesion';
import { limpiarErrores, mientrasEspera, mostrarError } from '../../ui/avisos';
import { nombreCompleto } from '../../ui/formato';
import { cargarEnFormulario, datosDelFormulario } from '../../ui/formulario';
import { rellenar } from '../../ui/plantillas';

const formulario = document.getElementById('form-usuario');
const idUsuario = formulario.dataset.idUsuario;

if (obtenerSesion()) {
    formulario.rol.addEventListener('change', mostrarSocio);
    formulario.addEventListener('submit', guardar);
    cargar();
}

async function cargar() {
    try {
        const [socios, usuario] = await Promise.all([
            obtenerTodos('/socios', { sin_usuario: 1 }),
            idUsuario ? api.obtener(`/usuarios/${idUsuario}`).then(({ data }) => data) : null,
        ]);

        // Al editar, el socio que ya tiene vinculado también se puede elegir.
        const opciones = usuario?.socio ? [usuario.socio, ...socios] : socios;
        formulario.id_socio.append(...opciones.map((socio) => new Option(`${nombreCompleto(socio)} - DNI ${socio.dni}`, socio.id_socio)));

        if (usuario) {
            cargarEnFormulario(formulario, usuario);
            rellenar(document.querySelector('.card-header'), usuario);
        }
        mostrarSocio();
    } catch (error) {
        mostrarError(error);
    }
}

function mostrarSocio() {
    document.getElementById('contenedor_socio').classList.toggle('d-none', formulario.rol.value !== 'socio');
}

function guardar(evento) {
    evento.preventDefault();
    limpiarErrores(formulario);

    const datos = datosDelFormulario(formulario);
    // Al personal no le queda socio vinculado: no se envía el que haya quedado elegido.
    datos.id_socio = datos.rol === 'socio' && datos.id_socio ? Number(datos.id_socio) : null;

    mientrasEspera(formulario.querySelector('[type="submit"]'), async () => {
        try {
            if (idUsuario) {
                await api.modificar(`/usuarios/${idUsuario}`, datos);
                dejarAviso('Usuario actualizado exitosamente.', 'success');
            } else {
                await api.enviar('/usuarios', datos);
                dejarAviso('Usuario creado exitosamente.', 'success');
            }
            window.location.assign('/usuarios');
        } catch (error) {
            mostrarError(error, formulario);
        }
    });
}
