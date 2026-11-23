# Etapa 3 — Tabla de seguimiento

Relaciona cada operación de negocio con su migración a la API RESTful, con las columnas que
recomienda el enunciado de la etapa. Las operaciones son las del
[relevamiento](etapa-3-relevamiento.md), que muestra el punto de partida; los endpoints
definitivos están en el [contrato](api-contrato.md) y en la documentación
[OpenAPI](openapi.yaml), que en el servidor se navega en `/documentacion-api`.

Las rutas de la API llevan el prefijo `/api/v1`. En **Interfaz**: **Adm** es la administración
web, **Portal** el portal web del socio y **App** la aplicación Flutter. Los scripts de cada
página están en `backend/resources/js/paginas/`; todos usan el cliente común
`resources/js/api/cliente.js`, que agrega el token y trata los errores.

## 1. Hitos

| Hito | Estado | Dónde |
|---|---|---|
| Conservar la entrega de la etapa 02 y crear la nueva rama | ✅ Finalizado | Etiqueta `etapa-2` en `main`; rama `etapa-3` |
| Relevar las operaciones de tienda y administración | ✅ Finalizado | [etapa-3-relevamiento.md](etapa-3-relevamiento.md) |
| Definir los recursos, contratos y permisos | ✅ Finalizado | [api-contrato.md](api-contrato.md), [openapi.yaml](openapi.yaml) |
| Implementar la autenticación y autorización comunes | ✅ Finalizado | `SesionController`, `App\Support\Permiso`, Policies |
| Adaptar las operaciones del backend a la API | ✅ Finalizado | `routes/api.php`, `app/Http/Controllers/Api/` |
| Actualizar Flutter y la administración web | ✅ Finalizado | `backend/resources/js/`, `mobile/lib/datos/api/` |
| Completar pruebas, documentación y demostración | ✅ Finalizado | Sección 4 de este documento |

## 2. Operaciones

### 2.1. Acceso y cuenta

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Iniciar sesión | Web: `POST /login` → `AuthController@store`, sesión con cookie. App: `POST /api/v1/sesiones` sólo para socios | `POST /sesiones` con `cliente` (`app` o `web`) | Público, 5 intentos por minuto | Adm y Portal: `ingreso.js` guarda el token en `sessionStorage`. App: envía `cliente: app` y rechaza las cuentas sin `cuenta.propia` | ✅ Finalizado |
| Consultar el usuario autenticado y sus permisos | Cada vista leía `auth()->user()` | `GET /sesiones/actual` | Autenticado | Adm y Portal: `marco.js` arma el menú con los permisos y vuelve al inicio si falta el de la página | ✅ Finalizado |
| Cerrar sesión | Web: `POST /logout` → `AuthController@destroy`. App: `DELETE /api/v1/sesiones/actual` sólo para socios | `DELETE /sesiones/actual` | Autenticado | Adm y Portal: `marco.js` revoca el token y vuelve al ingreso | ✅ Finalizado |
| Verificar la identidad para el registro | `POST /api/v1/registro/verificacion` (etapa 2) | `POST /registro/verificacion` | Público, 5 por minuto | Sin cambios | ✅ Finalizado |
| Crear la cuenta del socio | `POST /api/v1/registro` (etapa 2) | `POST /registro` | Público, 5 por minuto | Sin cambios | ✅ Finalizado |
| Consultar la propia cuenta | App: `GET /api/v1/cuenta`. Portal: `PortalSocioController@perfil` | `GET /cuenta` | `cuenta.propia` | Portal: `portal/perfil.js` | ✅ Finalizado |
| Ver el propio DNI | `GET /mi-cuenta/perfil/dni/{lado}` → `PortalSocioController@imagenDni` | `GET /cuenta/dni/{lado}` | `cuenta.propia` | Portal: la imagen se pide con el token y se muestra como blob | ✅ Finalizado |
| Cambiar la propia contraseña | `PUT /mi-cuenta/password` → `PortalSocioController@updatePassword` | `PUT /cuenta/password` | `cuenta.propia` | Portal: `portal/password.js` | ✅ Finalizado |

### 2.2. Panel

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Indicadores del personal | `GET /` → `DashboardController`, vista con los datos | `GET /panel` | `panel.consultar` | Adm: `inicio.js` | ✅ Finalizado |
| Estado de la cuenta del socio | `GET /` → `DashboardController`, vista `dashboard.socio` | `GET /cuenta` (`estado_cuenta.resumen`) | `cuenta.propia` | Portal: `inicio.js` | ✅ Finalizado |
| Contador de solicitudes pendientes del menú | Compartido con todas las vistas | `GET /solicitudes-renovacion?estado=pendiente&por_pagina=1` (`meta.total`) | `solicitudes.resolver` | Adm: `marco.js` | ✅ Finalizado |

### 2.3. Catálogo y circulación

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Consultar el catálogo | `GET /api/v1/catalogo/libros` (etapa 2) | `GET /catalogo/libros` | Público | App sin cambios. Portal: `portal/nueva-reserva.js` | ✅ Finalizado |
| Ver el detalle público de un libro | `GET /api/v1/catalogo/libros/{id}` (etapa 2) | `GET /catalogo/libros/{libro}` | Público | Sin cambios | ✅ Finalizado |
| Ver la portada | `GET /api/v1/catalogo/libros/{id}/portada` (etapa 2) | `GET /catalogo/libros/{libro}/portada` | Público | Adm: la ficha del libro muestra la portada | ✅ Finalizado |
| Listar disciplinas y editoriales | `GET /api/v1/catalogo/disciplinas` y `/editoriales` (etapa 2) | `GET /catalogo/disciplinas`, `GET /catalogo/editoriales` | Público | Sin cambios | ✅ Finalizado |
| Consultar la circulación de un libro | `GET /api/v1/catalogo/libros/{id}/circulacion`, sólo socios; portal: `mi-cuenta/libros/{libro}/ejemplares` | `GET /catalogo/libros/{libro}/circulacion` | `circulacion.consultar` | Portal: `portal/nueva-reserva.js` | ✅ Finalizado |
| Consultar la circulación de varios libros | `GET /api/v1/catalogo/circulacion`, sólo socios | `GET /catalogo/circulacion?libros=` | `circulacion.consultar` | Sin cambios | ✅ Finalizado |

### 2.4. Libros y ejemplares

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Listar y buscar libros | `GET /libros` → `LibroController@index` | `GET /libros?buscar=` | `libros.gestionar` | Adm: `libros/listado.js` | ✅ Finalizado |
| Ver un libro | `GET /libros/{libro}` → `LibroController@show` | `GET /libros/{libro}` | `libros.gestionar` | Adm: `libros/ficha.js` | ✅ Finalizado |
| Registrar un libro con sus ejemplares | `POST /libros` → `LibroController@store` | `POST /libros` (multipart) | `libros.gestionar` | Adm: `libros/formulario.js` | ✅ Finalizado |
| Modificar un libro | `PUT /libros/{libro}` → `LibroController@update` | `PATCH /libros/{libro}`; portada: `POST` y `DELETE /libros/{libro}/portada` | `libros.gestionar` | Adm: `libros/formulario.js` | ✅ Finalizado |
| Dar de baja un libro | `DELETE /libros/{libro}` → `LibroController@destroy` | `DELETE /libros/{libro}` con `motivo` | `libros.gestionar` | Adm: modal de baja (`ui/confirmacion.js`) | ✅ Finalizado |
| Listar los ejemplares | `GET /libros/{libro}/ejemplares` → `EjemplarController@index` | `GET /libros/{libro}/ejemplares` | `libros.gestionar` | Adm: `libros/ejemplares.js` | ✅ Finalizado |
| Agregar un ejemplar | `POST /libros/{libro}/ejemplares` → `EjemplarController@store` | `POST /libros/{libro}/ejemplares` | `libros.gestionar` | Adm: `libros/ejemplares.js` | ✅ Finalizado |
| Modificar un ejemplar | `PUT /ejemplares/{ejemplar}` → `EjemplarController@update` | `PATCH /ejemplares/{ejemplar}` | `libros.gestionar` | Adm: `libros/ejemplares.js` | ✅ Finalizado |
| Dar de baja un ejemplar | `DELETE /ejemplares/{ejemplar}` → `EjemplarController@destroy` | `DELETE /ejemplares/{ejemplar}` con `motivo` | `libros.gestionar` | Adm: modal de baja | ✅ Finalizado |
| Buscar libros y ejemplares en los formularios | `GET /buscar/libros` y `/buscar/libros/{libro}/ejemplares` → `BusquedaController` | `GET /libros?buscar=&disponibles=1`, `GET /libros/{libro}/ejemplares?estado=disponible` | `libros.gestionar` | Adm: `comun/seleccion.js` | ✅ Finalizado |

### 2.5. Socios y sanciones

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Listar y buscar socios | `GET /socios` → `SocioController@index` | `GET /socios?buscar=` | `socios.gestionar` | Adm: `socios/listado.js` | ✅ Finalizado |
| Ver la ficha de un socio | `GET /socios/{socio}` → `SocioController@show` | `GET /socios/{socio}` | `socios.gestionar` | Adm: `socios/ficha.js`, con el estado de la cuenta y el historial de sanciones | ✅ Finalizado |
| Registrar un socio | `POST /socios` → `SocioController@store` | `POST /socios` (multipart) | `socios.gestionar` | Adm: `socios/formulario.js` | ✅ Finalizado |
| Modificar un socio | `PUT /socios/{socio}` → `SocioController@update` | `PATCH /socios/{socio}`; DNI: `POST /socios/{socio}/dni` | `socios.gestionar` | Adm: `socios/formulario.js` | ✅ Finalizado |
| Dar de baja un socio | `DELETE /socios/{socio}` → `SocioController@destroy` | `DELETE /socios/{socio}` con `motivo` | `socios.gestionar` | Adm: modal de baja | ✅ Finalizado |
| Ver las imágenes del DNI | `GET /socios/{socio}/dni/{lado}` → `SocioController@imagenDni` | `GET /socios/{socio}/dni/{lado}` | `socios.gestionar` | Adm: blob con el token (`ui/formulario.js`) | ✅ Finalizado |
| Levantar una sanción | `DELETE /socios/{socio}/sancion` → `SancionController@destroy` | `DELETE /socios/{socio}/sancion` con `motivo` | `socios.gestionar` | Adm: modal con motivo en `socios/ficha.js` | ✅ Finalizado |
| Buscar socios en los formularios | `GET /buscar/socios` → `BusquedaController@socios` | `GET /socios?buscar=&por_pagina=` | `socios.gestionar` | Adm: `comun/seleccion.js` | ✅ Finalizado |

### 2.6. Préstamos y solicitudes de renovación

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Listar préstamos | Personal: `GET /prestamos` → `PrestamoController@index`. Socio: `GET /api/v1/prestamos` y `GET /mi-cuenta/prestamos` | `GET /prestamos?estado=` | `prestamos.gestionar` (todos) o `cuenta.propia` (los propios) | Adm: `prestamos/listado.js`. Portal: `portal/prestamos.js`. App: `estado=devueltos` en lugar de `historial` | ✅ Finalizado |
| Ver un préstamo | `GET /prestamos/{prestamo}` → `PrestamoController@show` | `GET /prestamos/{prestamo}` | `prestamos.gestionar` o el socio dueño | Adm: `prestamos/ficha.js` | ✅ Finalizado |
| Registrar un préstamo | `POST /prestamos` → `PrestamoController@store` | `POST /prestamos` | `prestamos.gestionar` | Adm: `prestamos/nuevo.js` | ✅ Finalizado |
| Registrar una devolución | `POST /prestamos/{prestamo}/devolucion` → `PrestamoController@devolver` | `POST /prestamos/{prestamo}/devolucion` | `prestamos.gestionar` | Adm: `prestamos/devolucion.js` | ✅ Finalizado |
| Renovar en el mostrador | `POST /prestamos/{prestamo}/renovacion` → `PrestamoController@renovar` | `POST /prestamos/{prestamo}/renovacion` | `prestamos.gestionar` | Adm: modal de renovación en el listado y en la ficha del préstamo | ✅ Finalizado |
| Pedir la renovación | App: `POST /api/v1/prestamos/{id}/solicitudes-renovacion`. Portal: `POST /mi-cuenta/prestamos/{prestamo}/renovacion` | `POST /prestamos/{prestamo}/solicitudes-renovacion` | `cuenta.propia`, sólo el propio | Portal: `portal/prestamos.js` | ✅ Finalizado |
| Bandeja de solicitudes | `GET /solicitudes-renovacion` → `SolicitudRenovacionController@index` | `GET /solicitudes-renovacion?estado=pendiente` y `estado=resueltas` | `solicitudes.resolver` | Adm: `solicitudes/bandeja.js` | ✅ Finalizado |
| Listar las solicitudes propias | `GET /api/v1/solicitudes-renovacion` (etapa 2) | `GET /solicitudes-renovacion` | `cuenta.propia` | Sin cambios | ✅ Finalizado |
| Aprobar una solicitud | `POST /solicitudes-renovacion/{solicitud}/aprobacion` → `SolicitudRenovacionController@aprobar` | `POST /solicitudes-renovacion/{solicitud}/aprobacion` | `solicitudes.resolver` | Adm: `solicitudes/bandeja.js` | ✅ Finalizado |
| Rechazar una solicitud | `POST /solicitudes-renovacion/{solicitud}/rechazo` → `SolicitudRenovacionController@rechazar` | `POST /solicitudes-renovacion/{solicitud}/rechazo` con `motivo` | `solicitudes.resolver` | Adm: modal con motivo | ✅ Finalizado |

### 2.7. Reservas

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Listar reservas | Personal: `GET /reservas` → `ReservaController@index`. Socio: `GET /api/v1/reservas` y `GET /mi-cuenta/reservas` | `GET /reservas?estado=` | `reservas.gestionar` (todas) o `cuenta.propia` (las propias) | Adm: `reservas/listado.js`. Portal: `portal/reservas.js`. App: `estado=finalizadas` en lugar de `historial` | ✅ Finalizado |
| Ver una reserva | `GET /reservas/{reserva}` → `ReservaController@show` | `GET /reservas/{reserva}` | `reservas.gestionar` o el socio dueño | Adm: `reservas/ficha.js` | ✅ Finalizado |
| Registrar una reserva (personal) | `POST /reservas` → `ReservaController@store` | `POST /reservas` con `id_socio` y `fecha_fin` | `reservas.gestionar` | Adm: `reservas/nueva.js` | ✅ Finalizado |
| Reservar un ejemplar (socio) | App: `POST /api/v1/reservas`. Portal: `POST /mi-cuenta/reservas` | `POST /reservas`, sin `id_socio` ni `fecha_fin` | `cuenta.propia` | Portal: `portal/nueva-reserva.js` | ✅ Finalizado |
| Cancelar una reserva | Personal: `POST /reservas/{reserva}/cancelacion`. Socio: API y `POST /mi-cuenta/reservas/{reserva}/cancelacion` | `POST /reservas/{reserva}/cancelacion` | `reservas.gestionar` o el socio dueño | Adm: modal con motivo. Portal: `portal/reservas.js` | ✅ Finalizado |
| Registrar el retiro | `POST /reservas/{reserva}/ejecucion` → `ReservaController@ejecutar` | `POST /reservas/{reserva}/ejecucion` → 201 con el préstamo | `reservas.gestionar` | Adm: modal de retiro (`comun/reservas.js`) en el listado y en la ficha | ✅ Finalizado |

### 2.8. Informes

Los informes pasaron a ser consultas a los mismos recursos, en lugar de endpoints propios.

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Préstamos vencidos | `GET /informes/prestamos-vencidos` → `InformeController` | `GET /prestamos?estado=vencidos` | `prestamos.gestionar` | Adm: `informes/vencidos.js` recorre todas las páginas para imprimir | ✅ Finalizado |
| Préstamos por vencer | `GET /informes/prestamos-por-vencer` → `InformeController` | `GET /prestamos?vence=AAAA-MM-DD` | `prestamos.gestionar` | Adm: `informes/por-vencer.js` | ✅ Finalizado |
| Reservas del día | `GET /informes/reservas-del-dia` → `InformeController` | `GET /reservas?estado=pendientes&retiro=AAAA-MM-DD` | `reservas.gestionar` | Adm: `informes/reservas-dia.js` | ✅ Finalizado |
| Historial de préstamos | `GET /informes/historial` → `InformeController` | `GET /prestamos?estado=todos&retiro_desde=&retiro_hasta=&socio=&libro=` | `prestamos.gestionar` | Adm: `informes/historial.js` | ✅ Finalizado |

### 2.9. Usuarios y configuración

| Operación | Implementación anterior | Endpoint RESTful | Permiso requerido | Cambio en la interfaz | Estado |
|---|---|---|---|---|---|
| Listar y buscar usuarios | `GET /usuarios` → `UsuarioController@index` | `GET /usuarios?buscar=` | `usuarios.gestionar` | Adm: `usuarios/listado.js` | ✅ Finalizado |
| Ver un usuario | `GET /usuarios/{usuario}` → `UsuarioController@show` | `GET /usuarios/{usuario}` | `usuarios.gestionar` | Adm: `usuarios/ficha.js` | ✅ Finalizado |
| Crear un usuario | `POST /usuarios` → `UsuarioController@store` | `POST /usuarios` | `usuarios.gestionar` | Adm: `usuarios/formulario.js`, con los socios sin cuenta de `GET /socios?sin_usuario=1` | ✅ Finalizado |
| Modificar un usuario (rol, socio) | `PUT /usuarios/{usuario}` → `UsuarioController@update` | `PATCH /usuarios/{usuario}` | `usuarios.gestionar` | Adm: `usuarios/formulario.js` | ✅ Finalizado |
| Asignar una contraseña | `PUT /usuarios/{usuario}/password` → `UsuarioController@updatePassword` | `PUT /usuarios/{usuario}/password` | `usuarios.gestionar` | Adm: `usuarios/password.js` | ✅ Finalizado |
| Dar de baja un usuario | `POST /usuarios/{usuario}/baja` → `UsuarioController@darDeBaja` | `DELETE /usuarios/{usuario}` | `usuarios.gestionar` | Adm: modal de confirmación | ✅ Finalizado |
| Reactivar un usuario | `POST /usuarios/{usuario}/reactivacion` → `UsuarioController@reactivar` | `POST /usuarios/{usuario}/reactivacion` | `usuarios.gestionar` | Adm: modal de confirmación | ✅ Finalizado |
| Consultar y modificar la configuración | `GET` y `PUT /configuracion` → `ConfiguracionController` | `GET /configuracion`, `PATCH /configuracion` | `configuracion.gestionar` | Adm: `configuracion.js` | ✅ Finalizado |

Los roles son fijos y no se administran desde el sistema: cada uno tiene un conjunto de permisos
definido en `App\Support\Permiso`. La gestión de usuarios asigna el rol.

## 3. Rutas web retiradas

Las 30 rutas web que ejecutaban operaciones (sección 3 del relevamiento) se retiraron, junto con
las búsquedas, las imágenes del DNI y la circulación del portal, que devolvían datos con la sesión.
`routes/web.php` sólo conserva rutas `GET` que entregan páginas sin datos, y el grupo `web` ya no
abre sesión ni pone cookies. `tests/Feature/AutenticacionTest.php` verifica que no queden rutas de
ingreso, puente ni cierre de sesión en el servidor web y que las páginas no dejen cookies.

## 4. Pruebas, documentación y demostración

| Qué | Dónde |
|---|---|
| Pruebas de la API: autenticación, vencimiento y revocación de tokens, permisos por rol (403) y recursos ajenos (404), reglas de negocio (409), validación (422), formato de errores | `backend/tests/Feature/Api/` |
| La documentación OpenAPI frente a la API real: rutas, permisos, errores y la forma de cada respuesta | `backend/tests/Feature/Api/OpenApiTest.php` |
| Páginas web sin datos ni sesión, cada una con su permiso | `backend/tests/Feature/AutenticacionTest.php` |
| Reglas de negocio de las etapas anteriores, ahora probadas por la API | `backend/tests/Feature/` |
| Aplicación: modelos, repositorios, errores y pantallas | `mobile/test/` |
| Aplicación contra el backend real | `mobile/test_integracion/api_real_test.dart` |
| Contrato explicado y decisiones | [api-contrato.md](api-contrato.md) |
| Documentación OpenAPI | [openapi.yaml](openapi.yaml), navegable en `/documentacion-api` |
