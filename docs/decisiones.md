# Etapa 1 — Decisiones de diseño y seguimiento de la migración

## 1. Tabla de seguimiento (componente original → componente Laravel)

| Componente original (`legacy/`) | Componente Laravel (`backend/`) | Estado |
|---|---|---|
| `config/database.php` (credenciales hardcodeadas) | `.env` + `config/database.php` | ✅ Migrado |
| Esquema MySQL (7 tablas, solo en la base local) | `database/migrations/*` (7 tablas + `auditoria_sanciones`) | ✅ Migrado |
| `utils/auth.php` (login, `verificarSesion`, `verificarRol`) | `AuthController`, middleware `auth`, Gates en `AppServiceProvider` | ✅ Migrado |
| `utils/fecha_helper.php` | `App\Support\DiasHabiles` | ✅ Migrado |
| `models/socio.php` | `App\Models\Socio` | ✅ Migrado |
| `models/Libro.php` | `App\Models\Libro` | ✅ Migrado |
| `models/Ejemplar.php` | `App\Models\Ejemplar` | ✅ Migrado |
| `models/Prestamo.php` | `App\Models\Prestamo` + `App\Services\PrestamoService` | ✅ Migrado |
| `models/Reserva.php` | `App\Models\Reserva` + `App\Services\ReservaService` | ✅ Migrado |
| `models/Usuario.php` | `App\Models\Usuario` (Authenticatable) | ✅ Migrado |
| `views/index.php` (login) | `auth/login.blade.php` | ✅ Migrado |
| `views/dashboard.php` + `includes/sidebar.php` | `DashboardController`, `layouts/app`, `partials/sidebar` | ✅ Migrado |
| `views/socios/*` (listado, nuevo, editar, ver, procesar) | `SocioController` + `socios/*.blade.php` | ✅ Migrado |
| — (sanción solo editable en la BD) | `SancionController` + botón "Levantar sanción" | 🆕 Nuevo |
| `views/libros/*` (listado, nuevo, editar, ver, procesar) | `LibroController` + `libros/*.blade.php` | ✅ Migrado |
| `views/libros/ejemplares.php`, `procesar_ejemplar.php` | `EjemplarController` + `ejemplares/index.blade.php` | ✅ Migrado |
| `views/prestamos/*` (listado, nuevo, ver, devolver, procesar) | `PrestamoController` + `prestamos/*.blade.php` | ✅ Migrado |
| `views/reservas/*` (listado, nuevo, ver, procesar) | `ReservaController` + `reservas/*.blade.php` | ✅ Migrado |
| `buscar_socio.php`, `buscar_libro.php`, `obtener_ejemplar_disponible.php`, `buscar_ejemplares_disponibles.php` | `BusquedaController` (JSON) | ✅ Migrado |
| `assets/js/prestamo_nuevo.js`, `reserva_nuevo.js` | `resources/js/circulacion.js` | ✅ Migrado |
| `views/informes/*` (index, vencidos, por vencer, reservas hoy, historial) | `InformeController` + `informes/*.blade.php` | ✅ Migrado |
| `views/usuarios/*` (listado, nuevo, editar, ver, cambiar_password, procesar) | `UsuarioController` + `usuarios/*.blade.php` | ✅ Migrado |
| `views/socio/*` (mi_perfil, mis_prestamos, mis_reservas, nueva_reserva, cambiar_mi_password) | `PortalSocioController` + `portal/*.blade.php` | ✅ Migrado |
| `uploads/dni/` (carpeta pública) | `Storage` disco privado `local` (`storage/app/private/dni`) | ✅ Migrado |
| Exportación a PDF (`window.print()`) | Se mantiene `window.print()` con estilos de impresión | ⏳ PDF real en Etapa 2 |
| `test/*` (scripts manuales) | `tests/Feature`, `tests/Unit` (PHPUnit) | ✅ Reemplazado |

## 2. Esquema de datos

- Se conservan **los nombres de tablas y columnas** del esquema original (`id_socio`, `fecha_alta`,
  `password_hash`, etc.). Los modelos declaran `$primaryKey` y `$timestamps = false`.
- Tipos, `NOT NULL`, valores por defecto, `UNIQUE` y claves foráneas (con sus `ON DELETE`) se tomaron
  de `docs/legacy_schema.sql`. Las claves usan `INT UNSIGNED` (en el original eran `INT` con signo);
  no cambia el rango útil de datos.
- Los índices usan los nombres por defecto de Laravel: los del dump (`idx_activo`, etc.) se repiten entre
  tablas y SQLite (usado en los tests) exige nombres de índice únicos en toda la base.
- Se eliminó la tabla `users` que trae Laravel: la autenticación usa `usuarios`. Como la contraseña está en
  `password_hash`, `Usuario::getAuthPasswordName()` devuelve esa columna; los hashes bcrypt del legacy
  (`password_hash()` de PHP) son compatibles con `Hash::check()`.
- No se usa el cast `hashed` en `Usuario`: rechaza hashes con otro costo de bcrypt (los del legacy).
  El hash se genera explícitamente con `Hash::make()`.

## 3. Auditoría de sanciones: tabla nueva `auditoria_sanciones`

Se evaluó extender `auditoria_bajas`, pero se descartó:

- Su columna `tabla_afectada` es un `ENUM('socios','libros','ejemplares')` que describe **qué registro se dio
  de baja**; una sanción no es una baja, y habría que alterar el enum y la semántica de una tabla heredada.
- Una sanción tiene dos sentidos (aplicar / levantar) que `auditoria_bajas` no puede representar.

`auditoria_sanciones (id_auditoria_sancion, id_socio, id_usuario, accion, motivo, fecha_hora)` registra:

- `aplicada`: la sanción automática por devolución fuera de término, con el usuario que registró la
  devolución y los días de retraso.
- `levantada`: el levantamiento manual (funcionalidad nueva, `Socio::quitarSancion()`), con el motivo
  que ingresa el Administrador u Operador.
- `suspension_aplicada`: la cuenta quedó suspendida por acumular el tope de sanciones, con la fecha
  hasta la que rige.
- `suspension_cumplida`: terminó el plazo y el contador volvió a cero.

> **Actualización (Etapa 2).** Las dos últimas acciones se agregaron con la corrección de cátedra que
> convirtió la sanción indefinida en un esquema acumulativo: al llegar a
> `Socio::SANCIONES_PARA_SUSPENDER` sanciones vigentes la cuenta queda suspendida por el plazo que
> configura la administración, y la suspensión termina sola. El detalle está en
> [etapa-2-requerimientos.md](etapa-2-requerimientos.md), en RF-17.

## 4. Concurrencia en préstamos y reservas

`PrestamoService` y `ReservaService` ejecutan cada operación dentro de `DB::transaction()` y bloquean con
`lockForUpdate()` el **socio** y el **ejemplar** antes de validar y modificar. El legacy usaba transacciones
sin bloqueo de fila, por lo que dos préstamos casi simultáneos podían:

- prestar el mismo ejemplar dos veces, o
- dejar a un socio con 4 préstamos (ambas solicitudes veían "2 activos").

Las validaciones de negocio se hacen dentro de la transacción, sobre las filas ya bloqueadas.

## 5. Diferencias intencionales respecto del legacy

Cambios que corrigen defectos o endurecen la seguridad sin alterar las reglas del enunciado:

| Tema | Legacy | Laravel | Motivo |
|---|---|---|---|
| Validaciones de reserva | Dos implementaciones distintas (personal vs. portal del socio) | Una sola (`ReservaService::motivosImpedimento`) con la variante más estricta de cada regla | Consistencia |
| Límite de 3 libros al reservar | Personal: préstamos activos + 1. Portal: + reservas vigentes al retiro | Siempre préstamos activos + reservas pendientes vigentes al retiro + 1 | La regla de 3 libros se cumple igual para todos |
| Disponibilidad al reservar (personal) | Solo miraba solapamiento de fechas; podía reservar un ejemplar prestado y pisar su estado `prestado` | Además exige estado `disponible` (como el portal) | Evitaba estados inconsistentes |
| Cancelar reserva | No verificaba el estado; cancelar una ejecutada liberaba un ejemplar prestado | Solo reservas pendientes | Integridad |
| Devolver préstamo | El modelo no verificaba que estuviera activo | Solo préstamos activos | Integridad |
| Baja de libro | Bloqueada si había ejemplares `prestado`/`reservado` | También `en_sala` (préstamo en sala activo) | Un préstamo en sala también es un préstamo |
| Imágenes del DNI | Carpeta pública `uploads/dni/` | Disco privado; se sirven solo a personal autorizado (y al propio socio) | Datos personales sensibles |
| Login | Mensajes distintos para usuario inexistente / contraseña incorrecta; logout por GET | Mensaje genérico, límite de 5 intentos por minuto, logout por POST con CSRF | Evita enumeración de usuarios y CSRF |
| Contraseñas | Mínimo 6 caracteres solo al cambiarla | Mínimo 6 también en el alta; el socio debe ingresar la actual | Coherencia |
| Usuarios | El administrador podía darse de baja a sí mismo | No puede darse de baja ni quitarse el rol | Evita quedar sin administradores |
| Fecha de fin (portal) | Calculada en el navegador | Calculada en el servidor (`DiasHabiles`) | No confiar en datos del cliente |
| XSS | `innerHTML` con nombres de socios/libros en el JS | Resultados construidos con `textContent` | Seguridad |
| Edición de libro | Campo "cantidad" de solo lectura que luego se resincronizaba | Se muestra la cantidad derivada de los ejemplares activos | Mismo resultado, sin campo engañoso |

## 6. Fuera de alcance (Etapa 2)

No se implementaron, por consigna: generación real de PDF (se mantiene `window.print()`), notificaciones,
alertas de disponibilidad, escaneo de códigos ni la app Flutter.
