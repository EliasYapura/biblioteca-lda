# Etapa 3 — Relevamiento de funcionalidades

Proyecto integrador · Laboratorio de Desarrollo de Aplicaciones · Ingeniería en Sistemas · UNPA-UACO

Relevamiento de todas las operaciones de negocio implementadas en las etapas 1 y 2, tal como
están en la entrega final de la etapa 2 (etiqueta `etapa-2`). Para cada una se indica la ruta y el
controlador actuales, los datos de entrada y salida, el permiso requerido, la interfaz que la usa
y la adaptación necesaria para exponerla mediante la API (consigna de la etapa 3, punto 2).

Los endpoints de la columna **API** fueron la propuesta inicial. Los recursos, contratos y
permisos definitivos están en [`api-contrato.md`](api-contrato.md), que también resuelve las
cuestiones de la sección 5; donde difieren (por ejemplo, los informes pasan a ser filtros de
`/prestamos` y `/reservas`, y la baja de usuarios es un `DELETE`), vale el contrato. La columna
**Estado** muestra la situación al empezar la etapa; la migración de cada operación y su estado
final están en [`seguimiento-etapa-3.md`](seguimiento-etapa-3.md).

## 1. Situación de partida

| Interfaz | Cómo accede hoy a los datos | Autenticación |
|---|---|---|
| Administración web (Administrador y Operador) | Formularios Blade tradicionales contra controladores web | Sesión de Laravel (cookie) |
| Portal web del socio | Formularios Blade tradicionales contra `PortalSocioController` | Sesión de Laravel (cookie) |
| Aplicación Flutter del socio | API `/api/v1`, 20 endpoints (etapa 2) | Token Bearer de Sanctum |

La lógica de negocio ya está en una capa compartida: los modelos (`Socio`, `Libro`, `Ejemplar`,
`Prestamo`, `Reserva`, `Usuario`), los servicios (`PrestamoService`, `ReservaService`,
`SolicitudRenovacionService`, `CirculacionService`, `RegistroService`), los Form Requests y
`EstadoCuentaSocio`. Los controladores web y los de la API llaman a los mismos servicios. La etapa
3 consiste, sobre todo, en exponer por la API lo que hoy sólo tiene controlador web y en cambiar
la forma en que las páginas obtienen y envían los datos.

### Roles y permisos actuales

Se resuelven con Gates en `AppServiceProvider` y se aplican como middleware en las rutas.

| Gate | Quién lo cumple | Qué habilita |
|---|---|---|
| `gestionar-biblioteca` | Administrador y Operador (`esPersonal()`) | Socios, libros, ejemplares, préstamos, reservas, solicitudes, informes, búsquedas |
| `gestionar-usuarios` | Sólo Administrador | Usuarios del sistema y configuración |
| `portal-socio` | Socio con ficha vinculada | Portal web del socio |
| `usar-app-socio` | Socio activo con ficha activa (`puedeUsarLaApp()`), evaluado en cada pedido | API protegida de la aplicación |

Límites de intentos: ingreso web 5 por minuto; en la API, `api-ingreso` y `api-registro`
(5 por minuto) y `api-publico` para el catálogo.

En la tabla, **Personal** es `gestionar-biblioteca`, **Admin** es `gestionar-usuarios` y
**Socio** es `portal-socio` en la web y `usar-app-socio` en la API.

## 2. Inventario de operaciones

Abreviaturas de la columna **Interfaz**: **Adm** administración web, **Portal** portal web del
socio, **App** aplicación Flutter. En **Salida actual**, "redirige" incluye el mensaje flash de
éxito o error.

### 2.1. Acceso

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Iniciar sesión (web) | `POST /login` → `AuthController@store` · `LoginRequest` | `nombre_usuario`, `password` | Redirige al panel; sesión de Laravel | Público, 5/min | Adm, Portal | La web pasa a usar el mismo ingreso que la app: `POST /api/v1/sesiones`. Hoy ese endpoint rechaza al personal; debe aceptar los tres roles | Pendiente |
| Iniciar sesión (app) | `POST /api/v1/sesiones` → `Api\SesionController@store` · `IngresoRequest` | `nombre_usuario`, `password`, `dispositivo` | 201: token, vencimiento, usuario y socio | Público, `api-ingreso` | App | Se conserva. La app rechaza en el cliente las cuentas que no son de socio; el servidor sigue autorizando cada operación | Existe (etapa 2) |
| Consultar el usuario autenticado y sus permisos | No existe como operación: cada vista lee `auth()->user()` | — | — | Autenticado | Adm, Portal, App | Nuevo: `GET /api/v1/sesiones/actual` con usuario, rol y permisos calculados en el servidor. Lo usan las dos interfaces para armar el menú | Pendiente |
| Consultar la cuenta del socio | `GET /api/v1/cuenta` → `Api\CuentaController@show` | — | Usuario, ficha y estado de la cuenta | Socio | App | Se conserva; también lo usa el portal web | Existe (etapa 2) |
| Cerrar sesión (web) | `POST /logout` → `AuthController@destroy` | — | Redirige al ingreso | Autenticado | Adm, Portal | La web usa `DELETE /api/v1/sesiones/actual`, que revoca sólo el token de ese acceso. Se retira la ruta web | Pendiente |
| Cerrar sesión (app) | `DELETE /api/v1/sesiones/actual` → `Api\SesionController@destroy` | — | 204 | Socio | App | Debe aceptar cualquier rol | Existe (etapa 2) |
| Verificar identidad para el registro | `POST /api/v1/registro/verificacion` → `Api\RegistroController@verificar` · `VerificarRegistroRequest` | `dni`, `correo` | 200 o mensaje único de rechazo | Público, `api-registro` | App | Se conserva | Existe (etapa 2) |
| Crear la cuenta de acceso del socio | `POST /api/v1/registro` → `Api\RegistroController@store` · `RegistroRequest` | `dni`, `correo`, `nombre_usuario`, `password` | 201 | Público, `api-registro` | App | Se conserva | Existe (etapa 2) |

### 2.2. Panel de inicio

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Indicadores del personal | `GET /` → `DashboardController` | — | Vista `dashboard.personal`: socios y libros activos, préstamos activos y vencidos, vencimientos del día | Personal | Adm | Nuevo: `GET /api/v1/panel`. La página Blade queda sin datos y los pide al cargar | Pendiente |
| Estado de la cuenta del socio | `GET /` → `DashboardController` | — | Vista `dashboard.socio` con `EstadoCuentaSocio` | Socio | Portal | Sale de `GET /api/v1/cuenta`, que ya trae el estado | Pendiente |

### 2.3. Socios y sanciones

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Listar y buscar socios | `GET /socios` → `SocioController@index` | `buscar`, `page` | Vista `socios.index`, 15 por página | Personal | Adm | `GET /api/v1/socios?buscar=&page=` | Pendiente |
| Ver la ficha de un socio | `GET /socios/{socio}` → `SocioController@show` | id | Vista `socios.show`: datos, préstamos, reservas y sanción | Personal | Adm | `GET /api/v1/socios/{id}` | Pendiente |
| Registrar un socio | `POST /socios` → `SocioController@store` · `StoreSocioRequest` | Datos personales, `tipo`, `carreras_o_materias`, `dni_frente`, `dni_dorso` (jpg) | Redirige al listado | Personal | Adm | `POST /api/v1/socios` (multipart) → 201 | Pendiente |
| Modificar un socio | `PUT /socios/{socio}` → `SocioController@update` · `UpdateSocioRequest` | Los mismos campos; imágenes opcionales | Redirige al listado | Personal | Adm | `PATCH /api/v1/socios/{id}`. A definir cómo se envían las imágenes (ver punto 5) | Pendiente |
| Dar de baja un socio | `DELETE /socios/{socio}` → `SocioController@destroy` · `DarDeBajaRequest` | `motivo` | Redirige; baja lógica con auditoría | Personal | Adm | `DELETE /api/v1/socios/{id}` con `motivo` → 204; 409 si tiene préstamos activos | Pendiente |
| Ver las imágenes del DNI | `GET /socios/{socio}/dni/{lado}` → `SocioController@imagenDni` | id, `frente`/`dorso` | Archivo del disco privado | Personal | Adm | `GET /api/v1/socios/{id}/dni/{lado}`. La página la pide con el token y la muestra como blob | Pendiente |
| Levantar una sanción | `DELETE /socios/{socio}/sancion` → `SancionController@destroy` · `LevantarSancionRequest` | `motivo` | Redirige a la ficha; auditoría de sanciones | Personal | Adm | `DELETE /api/v1/socios/{id}/sancion` con `motivo` → 204 | Pendiente |

### 2.4. Libros y ejemplares

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Listar y buscar libros (gestión) | `GET /libros` → `LibroController@index` | `buscar`, `page` | Vista `libros.index`, 15 por página | Personal | Adm | `GET /api/v1/libros?buscar=&page=`, con los datos de gestión que el catálogo público no muestra | Pendiente |
| Ver un libro (gestión) | `GET /libros/{libro}` → `LibroController@show` | id | Vista `libros.show` con ejemplares | Personal | Adm | `GET /api/v1/libros/{id}` | Pendiente |
| Registrar un libro con sus ejemplares | `POST /libros` → `LibroController@store` · `StoreLibroRequest` | `titulo`, `isbn`, `autor`, `edicion`, `editorial`, `disciplina`, `cantidad_ejemplares`, `descripcion`, `destacado`, `portada` | Redirige al listado | Personal | Adm | `POST /api/v1/libros` (multipart) → 201 | Pendiente |
| Modificar un libro | `PUT /libros/{libro}` → `LibroController@update` · `UpdateLibroRequest` | Los mismos datos, `quitar_portada` | Redirige al listado | Personal | Adm | `PATCH /api/v1/libros/{id}`; la portada, igual que el DNI (punto 5) | Pendiente |
| Dar de baja un libro | `DELETE /libros/{libro}` → `LibroController@destroy` · `DarDeBajaRequest` | `motivo` | Redirige; baja lógica | Personal | Adm | `DELETE /api/v1/libros/{id}` con `motivo` → 204; 409 con ejemplares prestados o reservados | Pendiente |
| Listar los ejemplares de un libro | `GET /libros/{libro}/ejemplares` → `EjemplarController@index` | id del libro | Vista `ejemplares.index` | Personal | Adm | `GET /api/v1/libros/{id}/ejemplares` | Pendiente |
| Agregar un ejemplar | `POST /libros/{libro}/ejemplares` → `EjemplarController@store` · `StoreEjemplarRequest` | `codigo_ejemplar`, `observacion` | Redirige a los ejemplares | Personal | Adm | `POST /api/v1/libros/{id}/ejemplares` → 201 | Pendiente |
| Modificar un ejemplar | `PUT /ejemplares/{ejemplar}` → `EjemplarController@update` · `UpdateEjemplarRequest` | `observacion` | Redirige a los ejemplares | Personal | Adm | `PATCH /api/v1/ejemplares/{id}` | Pendiente |
| Dar de baja un ejemplar | `DELETE /ejemplares/{ejemplar}` → `EjemplarController@destroy` · `DarDeBajaRequest` | `motivo` | Redirige; baja lógica | Personal | Adm | `DELETE /api/v1/ejemplares/{id}` con `motivo` → 204; 409 si está prestado o reservado | Pendiente |

### 2.5. Catálogo público y circulación

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Consultar el catálogo | `GET /api/v1/catalogo/libros` → `Api\CatalogoController@index` · `CatalogoRequest` | Búsqueda, disciplina, editorial, disponibles, novedades, destacados, orden, página | Colección paginada, sin circulación | Público | App | Se conserva; también lo usa el portal web para reservar | Existe (etapa 2) |
| Ver el detalle público de un libro | `GET /api/v1/catalogo/libros/{libro}` → `Api\CatalogoController@show` | id | Libro con descripción | Público | App | Se conserva | Existe (etapa 2) |
| Ver la portada | `GET /api/v1/catalogo/libros/{libro}/portada` → `Api\CatalogoController@portada` | id | Imagen | Público | App, Adm | Se conserva | Existe (etapa 2) |
| Listar disciplinas y editoriales | `GET /api/v1/catalogo/disciplinas`, `/editoriales` → `Api\CatalogoController` | — | Listas para los filtros | Público | App, Adm | Se conservan; la web las usa en sus filtros y formularios | Existe (etapa 2) |
| Consultar la circulación de un libro | `GET /api/v1/catalogo/libros/{libro}/circulacion` → `Api\CirculacionController@show` | id | Ejemplares disponibles y próxima devolución | Socio | App | Se conserva; reemplaza en el portal a `GET /mi-cuenta/libros/{libro}/ejemplares` | Existe (etapa 2) |
| Consultar la circulación de varios libros | `GET /api/v1/catalogo/circulacion` → `Api\CirculacionController@index` · `CirculacionRequest` | `libros` (ids) | Circulación por libro | Socio | App | Se conserva | Existe (etapa 2) |

### 2.6. Préstamos

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Listar préstamos (personal) | `GET /prestamos` → `PrestamoController@index` | `filtro` (activos, vencidos, devueltos, todos), `page` | Vista `prestamos.index`, 20 por página | Personal | Adm | `GET /api/v1/prestamos`. El mismo recurso que usa el socio: el servidor devuelve todos al personal y sólo los propios al socio | Pendiente |
| Listar los préstamos propios | `GET /api/v1/prestamos` → `Api\PrestamoController@index` · `ListadoPrestamosRequest`; `GET /mi-cuenta/prestamos` → `PortalSocioController@prestamos` | `estado` (activos, historial) | Colección paginada / vista `portal.prestamos` | Socio | App, Portal | El portal pasa a usar el endpoint de la API | Existe en la API; Pendiente en el portal |
| Ver un préstamo | `GET /prestamos/{prestamo}` → `PrestamoController@show`; `GET /api/v1/prestamos/{prestamo}` | id | Vista `prestamos.show` / recurso | Personal / Socio (sólo el propio) | Adm, App | `GET /api/v1/prestamos/{id}`, autorizado por política: personal cualquiera, socio sólo el suyo | Pendiente (personal) |
| Registrar un préstamo | `POST /prestamos` → `PrestamoController@store` · `StorePrestamoRequest` → `PrestamoService` | `id_socio`, `id_ejemplar`, `tipo` | Redirige al préstamo | Personal | Adm | `POST /api/v1/prestamos` → 201; 409 con los motivos de la regla (límite de 3, vencidos, sanción) | Pendiente |
| Registrar una devolución | `POST /prestamos/{prestamo}/devolucion` → `PrestamoController@devolver` · `DevolverPrestamoRequest` | `observacion` | Redirige; sanciona si está fuera de término | Personal | Adm | `POST /api/v1/prestamos/{id}/devolucion` → 200 con el préstamo y la sanción aplicada | Pendiente |
| Renovar en el mostrador | `POST /prestamos/{prestamo}/renovacion` → `PrestamoController@renovar` | — | Redirige al préstamo | Personal | Adm | `POST /api/v1/prestamos/{id}/renovacion` → 200; 409 si no se puede renovar | Pendiente |
| Pedir la renovación | `POST /api/v1/prestamos/{prestamo}/solicitudes-renovacion` → `Api\PrestamoController@solicitarRenovacion`; `POST /mi-cuenta/prestamos/{prestamo}/renovacion` → `PortalSocioController@solicitarRenovacion` | id | 201 / redirige | Socio | App, Portal | El portal pasa a usar el endpoint de la API | Existe en la API; Pendiente en el portal |

### 2.7. Reservas

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Listar reservas (personal) | `GET /reservas` → `ReservaController@index` | `filtro` (pendientes, vencidas, ejecutadas, canceladas, todos), `page` | Vista `reservas.index` | Personal | Adm | `GET /api/v1/reservas`, con el mismo criterio que los préstamos: todas para el personal, las propias para el socio | Pendiente |
| Listar las reservas propias | `GET /api/v1/reservas` → `Api\ReservaController@index` · `ListadoReservasRequest`; `GET /mi-cuenta/reservas` → `PortalSocioController@reservas` | `estado` (pendientes, historial) | Colección / vista `portal.reservas` | Socio | App, Portal | El portal pasa a usar la API | Existe en la API; Pendiente en el portal |
| Ver una reserva | `GET /reservas/{reserva}` → `ReservaController@show`; `GET /api/v1/reservas/{reserva}` | id | Vista / recurso | Personal / Socio (sólo la propia) | Adm, App | `GET /api/v1/reservas/{id}` autorizado por política | Pendiente (personal) |
| Registrar una reserva (personal) | `POST /reservas` → `ReservaController@store` · `StoreReservaRequest` → `ReservaService` | `id_socio`, `id_ejemplar`, `fecha_inicio`, `fecha_fin` | Redirige al listado | Personal | Adm | `POST /api/v1/reservas`. A definir cómo conviven con el alta del socio, que no indica `id_socio` (punto 5) | Pendiente |
| Reservar un ejemplar (socio) | `POST /api/v1/reservas` → `Api\ReservaController@store` · `StoreReservaSocioRequest`; `POST /mi-cuenta/reservas` → `PortalSocioController@storeReserva` | `id_ejemplar`, `fecha_inicio` | 201 / redirige | Socio | App, Portal | El portal pasa a usar la API | Existe en la API; Pendiente en el portal |
| Cancelar una reserva | `POST /reservas/{reserva}/cancelacion` → `ReservaController@cancelar` · `CancelarReservaRequest`; `POST /api/v1/reservas/{reserva}/cancelacion`; `POST /mi-cuenta/reservas/{reserva}/cancelacion` | `motivo` (opcional para el socio) | Redirige / 200 | Personal / Socio (sólo la propia) | Adm, App, Portal | `POST /api/v1/reservas/{id}/cancelacion` para todos, autorizado por política | Existe para el socio; Pendiente para el personal y el portal |
| Registrar el retiro (la reserva pasa a préstamo) | `POST /reservas/{reserva}/ejecucion` → `ReservaController@ejecutar` → `ReservaService` | id | Redirige al préstamo creado | Personal | Adm | `POST /api/v1/reservas/{id}/ejecucion` → 201 con el préstamo | Pendiente |

### 2.8. Solicitudes de renovación

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Bandeja de solicitudes | `GET /solicitudes-renovacion` → `SolicitudRenovacionController@index` | `estado` (pendiente por defecto), `page` | Vista `solicitudes.index`, 15 por página | Personal | Adm | `GET /api/v1/solicitudes-renovacion?estado=`: todas para el personal | Pendiente |
| Listar las solicitudes propias | `GET /api/v1/solicitudes-renovacion` → `Api\SolicitudRenovacionController@index` | `page` | Colección | Socio | App | Se conserva, con el mismo recurso que el personal | Existe (etapa 2) |
| Aprobar una solicitud | `POST /solicitudes-renovacion/{solicitud}/aprobacion` → `SolicitudRenovacionController@aprobar` · `ResolverSolicitudRenovacionRequest` | `motivo` (opcional) | Redirige; ejecuta la renovación | Personal | Adm | `POST /api/v1/solicitudes-renovacion/{id}/aprobacion` → 200; 409 si ya no se puede renovar | Pendiente |
| Rechazar una solicitud | `POST /solicitudes-renovacion/{solicitud}/rechazo` → `SolicitudRenovacionController@rechazar` · `ResolverSolicitudRenovacionRequest` | `motivo` | Redirige | Personal | Adm | `POST /api/v1/solicitudes-renovacion/{id}/rechazo` → 200 | Pendiente |
| Contador de pendientes en el menú | Compartido con las vistas del layout | — | Número en el menú lateral | Personal | Adm | Sale de la bandeja o de `GET /api/v1/panel` | Pendiente |

### 2.9. Informes

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Préstamos vencidos | `GET /informes/prestamos-vencidos` → `InformeController@prestamosVencidos` | — | Vista `informes.vencidos` | Personal | Adm | `GET /api/v1/informes/prestamos-vencidos` | Pendiente |
| Préstamos por vencer | `GET /informes/prestamos-por-vencer` → `InformeController@prestamosPorVencer` | `fecha` | Vista `informes.por-vencer` | Personal | Adm | `GET /api/v1/informes/prestamos-por-vencer?fecha=` | Pendiente |
| Reservas del día | `GET /informes/reservas-del-dia` → `InformeController@reservasDelDia` | — | Vista `informes.reservas-dia` | Personal | Adm | `GET /api/v1/informes/reservas-del-dia` | Pendiente |
| Historial de préstamos | `GET /informes/historial` → `InformeController@historial` · `FiltroHistorialRequest` | `fecha_desde`, `fecha_hasta`, `socio`, `libro`, `estado`, `page` | Vista `informes.historial`, 25 por página | Personal | Adm | `GET /api/v1/informes/historial` con los mismos filtros | Pendiente |

La impresión de los informes sigue siendo la del navegador; la página arma la tabla con los datos
que recibe de la API.

### 2.10. Usuarios y configuración

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Listar y buscar usuarios | `GET /usuarios` → `UsuarioController@index` | `buscar`, `page` | Vista `usuarios.index`, 20 por página | Admin | Adm | `GET /api/v1/usuarios?buscar=&page=` | Pendiente |
| Ver un usuario | `GET /usuarios/{usuario}` → `UsuarioController@show` | id | Vista `usuarios.show` | Admin | Adm | `GET /api/v1/usuarios/{id}` | Pendiente |
| Crear un usuario | `POST /usuarios` → `UsuarioController@store` · `StoreUsuarioRequest` | `nombre_usuario`, `password`, `rol`, `id_socio` | Redirige al listado | Admin | Adm | `POST /api/v1/usuarios` → 201 | Pendiente |
| Modificar un usuario | `PUT /usuarios/{usuario}` → `UsuarioController@update` · `UpdateUsuarioRequest` | `nombre_usuario`, `rol`, `id_socio` | Redirige; impide quitarse el propio rol de administrador | Admin | Adm | `PATCH /api/v1/usuarios/{id}`; 409 al quitarse el propio rol | Pendiente |
| Cambiar la contraseña de un usuario | `PUT /usuarios/{usuario}/password` → `UsuarioController@updatePassword` · `CambiarPasswordRequest` | `password`, confirmación | Redirige; revoca los tokens del usuario | Admin | Adm | `PUT /api/v1/usuarios/{id}/password` → 204 | Pendiente |
| Dar de baja un usuario | `POST /usuarios/{usuario}/baja` → `UsuarioController@darDeBaja` | — | Redirige; revoca sus tokens; impide la propia baja | Admin | Adm | `POST /api/v1/usuarios/{id}/baja` → 200; 409 sobre el propio usuario | Pendiente |
| Reactivar un usuario | `POST /usuarios/{usuario}/reactivacion` → `UsuarioController@reactivar` | — | Redirige | Admin | Adm | `POST /api/v1/usuarios/{id}/reactivacion` → 200 | Pendiente |
| Consultar la configuración | `GET /configuracion` → `ConfiguracionController@edit` | — | Vista con días de suspensión y de novedad | Admin | Adm | `GET /api/v1/configuracion` | Pendiente |
| Modificar la configuración | `PUT /configuracion` → `ConfiguracionController@update` · `UpdateConfiguracionRequest` | `suspension_dias`, `novedad_dias` | Redirige | Admin | Adm | `PATCH /api/v1/configuracion` | Pendiente |

### 2.11. Búsquedas de los formularios

Los formularios de préstamo y reserva del personal buscan socios, libros y ejemplares mientras se
escribe. Ya responden JSON, pero con la sesión web.

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Buscar socios | `GET /buscar/socios` → `BusquedaController@socios` | `q` | JSON | Personal | Adm | Se reemplaza por `GET /api/v1/socios?buscar=` | Pendiente |
| Buscar libros | `GET /buscar/libros` → `BusquedaController@libros` | `q` | JSON | Personal | Adm | Se reemplaza por `GET /api/v1/libros?buscar=` | Pendiente |
| Ejemplares disponibles de un libro | `GET /buscar/libros/{libro}/ejemplares` → `BusquedaController@ejemplares` | id | JSON | Personal | Adm | Se reemplaza por `GET /api/v1/libros/{id}/ejemplares?disponibles=1` | Pendiente |

### 2.12. Portal web del socio

Todo lo que hace el portal ya tiene endpoint en la API de la etapa 2, salvo dos operaciones.

| Operación | Ruta y controlador actuales | Entrada | Salida actual | Permiso | Interfaz | Adaptación y API propuesta | Estado |
|---|---|---|---|---|---|---|---|
| Ver el perfil | `GET /mi-cuenta/perfil` → `PortalSocioController@perfil` | — | Vista `portal.perfil` | Socio | Portal | `GET /api/v1/cuenta` | Pendiente |
| Ver las imágenes del propio DNI | `GET /mi-cuenta/perfil/dni/{lado}` → `PortalSocioController@imagenDni` | `frente`/`dorso` | Archivo | Socio | Portal | Nuevo: `GET /api/v1/cuenta/dni/{lado}` | Pendiente |
| Cambiar la propia contraseña | `PUT /mi-cuenta/password` → `PortalSocioController@updatePassword` · `CambiarMiPasswordRequest` | `password_actual`, `password`, confirmación | Redirige al perfil; revoca los tokens de la app | Socio | Portal | Nuevo: `PUT /api/v1/cuenta/password` → 204. Deja disponible para la app el cambio de contraseña, pendiente desde la etapa 2 | Pendiente |
| Préstamos, renovación, reservas y cancelación | Ver 2.6 y 2.7 | | | | | | |

## 3. Rutas web que se retiran

La consigna pide retirar las rutas web que ejecutan operaciones de negocio para que no queden como
vía alternativa. Son las 30 rutas web que no son de consulta:

| Módulo | Rutas |
|---|---|
| Acceso | `POST login`, `POST logout` |
| Socios | `POST socios`, `PUT/PATCH socios/{socio}`, `DELETE socios/{socio}`, `DELETE socios/{socio}/sancion` |
| Libros y ejemplares | `POST libros`, `PUT/PATCH libros/{libro}`, `DELETE libros/{libro}`, `POST libros/{libro}/ejemplares`, `PUT/PATCH ejemplares/{ejemplar}`, `DELETE ejemplares/{ejemplar}` |
| Préstamos | `POST prestamos`, `POST prestamos/{prestamo}/devolucion`, `POST prestamos/{prestamo}/renovacion` |
| Reservas | `POST reservas`, `POST reservas/{reserva}/cancelacion`, `POST reservas/{reserva}/ejecucion` |
| Solicitudes | `POST solicitudes-renovacion/{solicitud}/aprobacion`, `POST solicitudes-renovacion/{solicitud}/rechazo` |
| Usuarios y configuración | `POST usuarios`, `PUT/PATCH usuarios/{usuario}`, `POST usuarios/{usuario}/baja`, `PUT usuarios/{usuario}/password`, `POST usuarios/{usuario}/reactivacion`, `PUT configuracion` |
| Portal del socio | `PUT mi-cuenta/password`, `POST mi-cuenta/prestamos/{prestamo}/renovacion`, `POST mi-cuenta/reservas`, `POST mi-cuenta/reservas/{reserva}/cancelacion` |

También dejan de usarse las rutas web que hoy devuelven datos (las búsquedas de 2.11, las imágenes
del DNI y `mi-cuenta/libros/{libro}/ejemplares`): sus datos pasan a salir de la API.

## 4. Páginas que se conservan

Las rutas `GET` que entregan páginas se pueden conservar para mantener el diseño y la navegación,
pero la página ya no trae datos privados: los pide a la API con el token al cargar. Son las de
listado, detalle y formulario de cada módulo (por ejemplo `socios`, `socios/create`,
`socios/{socio}/edit`, `prestamos/{prestamo}/devolucion`), el panel, los informes, la
configuración, el ingreso y las del portal del socio.

Como estas páginas ya no tienen datos privados, dejan de necesitar la sesión de Laravel: quién
puede ver y hacer qué lo decide la API en cada pedido.

## 5. Cuestiones a definir en el hito siguiente

1. **Un mismo recurso para el personal y el socio.** Préstamos, reservas y solicitudes ya existen en
   la API para el socio. La propuesta es reutilizar las mismas rutas y que el servidor filtre según
   el rol: todo para el personal, lo propio para el socio. Es lo que sugiere la consigna con
   "consultar pedidos autorizados". Hay que unificar los filtros (`estado` de la app y `filtro` de
   la web) y resolver el alta de reservas, donde el personal indica el socio y el fin de la reserva
   y el socio no.
2. **El ingreso del personal por la API.** Hoy `POST /api/v1/sesiones` rechaza al personal y todos
   los endpoints protegidos exigen `usar-app-socio`. Hay que abrir el ingreso a los tres roles y
   pasar de un único Gate a la autorización por operación, con Policies o Gates por recurso.
3. **El token en la administración web — decidido: `sessionStorage`.** La consigna pide guardarlo
   en memoria y admite pedir el ingreso al recargar. Pero la administración son páginas Blade
   separadas: cada vez que se cambia de página, el navegador carga una página nueva y lo que estaba
   en memoria se pierde, así que habría que ingresar de nuevo en cada página. Las alternativas eran
   convertir la administración en una sola página que cambia de sección sin recargar, lo que
   contradice el pedido de conservar el diseño y la navegación con el menor cambio posible, o
   guardar el token en `sessionStorage`. Se eligió `sessionStorage`:
   - dura sólo mientras la pestaña está abierta: al cerrarla, el token desaparece del navegador;
   - no se comparte entre pestañas ni se envía solo en cada pedido, como una cookie, así que no
     abre la puerta a falsificar pedidos desde otro sitio (CSRF);
   - la consigna no exige persistir el token, pero tampoco lo prohíbe.

   El riesgo que queda es que un script inyectado en la página lo lea (XSS). Se mitiga con el
   escape automático de Blade, sin `{!! !!}` para datos del usuario, y con un token que vence y se
   revoca al cerrar sesión.
4. **Archivos en las modificaciones.** PHP no interpreta los formularios `multipart` en `PATCH` y
   `PUT`. Para modificar la portada o las imágenes del DNI hay que enviar `POST` con
   `_method=PATCH` o separar las imágenes en un recurso propio.
5. **Bajas con motivo.** Las bajas lógicas piden un motivo. Se puede mandar en el cuerpo del
   `DELETE`, que HTTP permite pero algunos clientes no envían, o modelar la baja como un recurso
   (`POST /socios/{id}/baja`), como ya se hace con la cancelación de reservas.
6. **Imágenes protegidas.** Una etiqueta `<img>` no puede enviar el encabezado `Authorization`. Las
   imágenes del DNI se piden con `fetch` y se muestran como blob.
7. **Documentación OpenAPI** (requisito de promoción): conviene escribir el contrato en OpenAPI a
   medida que se definen los recursos, en lugar de al final.

## 6. Resumen

| | Cantidad |
|---|---|
| Operaciones de negocio relevadas | 70 |
| Ya disponibles en la API desde la etapa 2 (algunas con ajustes, como abrir el ingreso a todos los roles) | 12 |
| Disponibles en la API para el socio; falta el personal o el portal web | 7 |
| Pendientes: sin endpoint, o con endpoint pero la interfaz todavía no lo usa | 51 |
| Rutas web de escritura a retirar | 30 |
| Endpoints de la API hoy | 20 |
