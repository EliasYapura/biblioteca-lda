# Etapa 2 — Tabla de seguimiento

Relaciona cada funcionalidad de la aplicación móvil con su pantalla Flutter, los endpoints de
Laravel que consume y quién puede usarla, como recomienda el enunciado de la etapa. Las rutas de
la API llevan el prefijo `/api/v1`; el contrato completo está en [api-contrato.md](api-contrato.md)
y los requerimientos (RF) en [etapa-2-requerimientos.md](etapa-2-requerimientos.md).

## 1. Aplicación móvil

| Funcionalidad | Pantalla Flutter | Endpoint Laravel | Acceso | Estado |
|---|---|---|---|---|
| Catálogo: listado con portada y descripción breve, búsqueda, filtros por disciplina y editorial, novedades, destacados, orden y paginado (RF-03, RF-04, RF-06) | `PantallaCatalogo` | `GET /catalogo/libros`, `GET /catalogo/disciplinas`, `GET /catalogo/editoriales`, `GET /catalogo/libros/{id}/portada` | Público, sin circulación | ✅ Finalizado |
| Disponibilidad de cada libro en el listado | `PantallaCatalogo` | `GET /catalogo/circulacion` | Socio autenticado | ✅ Finalizado |
| Detalle del libro | `PantallaDetalleLibro` | `GET /catalogo/libros/{id}` | Público, sin circulación | ✅ Finalizado |
| Disponibilidad detallada: ejemplares libres y próxima devolución (RF-05) | `PantallaDetalleLibro` | `GET /catalogo/libros/{id}/circulacion` | Socio autenticado | ✅ Finalizado |
| Registro de la cuenta con DNI y correo (RF-01) | `PantallaRegistro` | `POST /registro/verificacion`, `POST /registro` | Público, con límite de intentos | ✅ Finalizado |
| Ingreso (RF-02) | `PantallaIngreso` | `POST /sesiones` | Público, con límite de intentos; sólo socios | ✅ Finalizado |
| Datos del socio y estado de la cuenta (RF-17) | `PantallaPerfil` | `GET /cuenta` | Socio autenticado | ✅ Finalizado |
| Cierre de sesión | `PantallaPerfil` | `DELETE /sesiones/actual` | Socio autenticado | ✅ Finalizado |
| Panel de inicio con el estado consolidado (RF-14) | `PantallaInicio` | `GET /cuenta`, `GET /prestamos`, `GET /reservas`, `GET /catalogo/libros` | Socio autenticado | ✅ Finalizado |
| Reservar un ejemplar (RF-07) | `PantallaDetalleLibro` (diálogo de reserva) | `POST /reservas` | Socio autenticado | ✅ Finalizado |
| Mis reservas y plazo de retiro (RF-08, RF-10) | `PantallaReservas` | `GET /reservas` | Socio autenticado, sólo las propias | ✅ Finalizado |
| Cancelar la propia reserva (RF-09) | `PantallaReservas` | `POST /reservas/{id}/cancelacion` | Socio autenticado, sólo las propias | ✅ Finalizado |
| Mis préstamos e historial (RF-11) | `PantallaPrestamos` | `GET /prestamos` | Socio autenticado, sólo los propios | ✅ Finalizado |
| Solicitar la renovación, una por préstamo (RF-12) | `PantallaPrestamos` | `POST /prestamos/{id}/solicitudes-renovacion` | Socio autenticado, sólo los propios | ✅ Finalizado |
| Aviso de préstamo por vencer (RF-13) | `PantallaPerfil` (activación) | — se programa en el dispositivo | Socio autenticado | ✅ Finalizado |
| Carnet digital con código QR (RF-15) | `PantallaCarnet` | — usa los datos de `GET /cuenta` | Socio autenticado | ✅ Finalizado |
| Tema claro y oscuro (RF-16) | `PantallaInicio` (botón del encabezado) y `PantallaPerfil` | — preferencia guardada en el dispositivo | Socio autenticado | ✅ Finalizado |
| Sin conexión, sesión vencida y reintento | Todas | Formato de error uniforme de la API | Todos | ✅ Finalizado |

Endpoints disponibles que la aplicación no consume desde una pantalla, porque los datos ya llegan
dentro de los listados: `GET /prestamos/{id}`, `GET /reservas/{id}` y `GET /solicitudes-renovacion`
(la última solicitud de cada préstamo viaja en `GET /prestamos`). Respetan las mismas reglas de
acceso: el recurso de otro socio responde como inexistente.

## 2. Sistema web (Laravel)

Lo que la etapa agregó o cambió en el sistema web, que sigue siendo la herramienta del personal y
el portal del socio.

| Funcionalidad | Vista Blade | Ruta Laravel | Acceso | Estado |
|---|---|---|---|---|
| Bandeja de solicitudes de renovación: aprobar o rechazar con motivo (RF-12) | `solicitudes/index` | `GET /solicitudes-renovacion`, `POST /solicitudes-renovacion/{id}/aprobacion`, `POST /solicitudes-renovacion/{id}/rechazo` | Administrador y operador | ✅ Finalizado |
| Duración de la suspensión por sanciones (RF-17) | `configuracion/edit` | `GET /configuracion`, `PUT /configuracion` | Administrador | ✅ Finalizado |
| Portada, descripción y destacado del libro | `libros/*` | `libros.*` (recurso existente) | Administrador y operador | ✅ Finalizado |
| Estado de la cuenta del socio, igual al de la aplicación | `dashboard/socio`, `portal/*` | `GET /`, `GET /mi-cuenta/*` | Socio | ✅ Finalizado |
| Pedir la renovación desde el portal (RF-12) | `portal/prestamos` | `POST /mi-cuenta/prestamos/{id}/renovacion` | Socio, sólo los propios | ✅ Finalizado |
| Cancelar la propia reserva desde el portal (RF-09) | `portal/reservas` | `POST /mi-cuenta/reservas/{id}/cancelacion` | Socio, sólo las propias | ✅ Finalizado |

## 3. Requisitos del enunciado que no aplican o se adaptaron

El enunciado está planteado para una tienda. Estos son sus componentes sin equivalente directo en
una biblioteca y lo que se hizo con cada uno.

| Componente del enunciado | En esta biblioteca | Estado |
|---|---|---|
| Precios ocultos para visitantes | La circulación —ejemplares disponibles y próxima devolución— sólo para socios, tanto en la interfaz como en las respuestas públicas de la API | 🔁 Adaptado |
| Ordenamiento por precio para usuarios autenticados | Sin precio no hay orden por precio. El catálogo ordena por título y por fecha de incorporación | ➖ No aplica |
| Carrito de compras | Se reserva un ejemplar por vez y por libro, sin cantidades: no hay un carrito que mantener | ➖ No aplica |
| Confirmación del pedido | Diálogo de reserva: el socio elige el día de retiro y ve cuándo vencería el préstamo antes de confirmar | 🔁 Adaptado |
| Gestión del stock | Disponibilidad de cada ejemplar físico. El servidor la vuelve a verificar con bloqueo de filas al reservar | 🔁 Adaptado |
| Pagos y pasarela de pagos | La biblioteca no cobra por sus préstamos | ➖ No aplica |
| Consulta de compras | Préstamos y reservas del socio, con su historial | 🔁 Adaptado |

## 4. Hitos

- [x] Revisar el backend de la Etapa 1 y definir el alcance y el contrato de comunicación.
- [x] Crear la estructura Flutter e implementar el catálogo y el detalle.
- [x] Integrar la autenticación y el acceso a la circulación (equivalente al acceso a precios).
- [x] Implementar las reservas, los préstamos y las solicitudes de renovación (en lugar del
  carrito y la confirmación del pedido).
- [x] Gestionar la falta de conexión, la sesión vencida y los errores del servidor.
- [x] Completar pruebas, documentación y preparación de la demostración.

El hito de pagos y consulta de compras no aplica: la consulta de compras quedó cubierta por la de
préstamos y reservas.
