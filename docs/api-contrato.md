# Contrato de la API v1

API JSON del backend Laravel. Desde la etapa 3 la consumen dos interfaces, con el mismo
mecanismo de autenticación y la misma autorización por roles:

- la **aplicación Flutter** del socio (etapa 2);
- la **interfaz web** de la biblioteca: la administración del personal y el portal del socio.
  Sus páginas Blade conservan el diseño y la navegación, pero obtienen y modifican los datos
  sólo mediante estos endpoints.

Ninguna de las dos accede a la base de datos ni ejecuta operaciones por otra vía: no quedan
formularios que envíen datos a controladores web.

| | |
|---|---|
| Base | `{SERVIDOR}/api/v1` |
| Formato | JSON (UTF-8) en pedidos y respuestas; `multipart/form-data` sólo para subir imágenes |
| Autenticación | Token Bearer de Laravel Sanctum, para los tres roles |
| Rutas | `backend/routes/api.php` |
| Pruebas | `backend/tests/Feature/Api/`; `OpenApiTest` compara la documentación OpenAPI con la API real |
| OpenAPI | [`openapi.yaml`](openapi.yaml), navegable en `{SERVIDOR}/documentacion-api` |

Estado de cada endpoint: ✅ implementado según este contrato · 🔄 existe desde la etapa 2 y falta
adaptarlo · 🔲 falta implementarlo. El relevamiento que da origen a este contrato está en
[`etapa-3-relevamiento.md`](etapa-3-relevamiento.md).

---

## 1. Generalidades

### 1.1. Encabezados

| Encabezado | Cuándo | Valor |
|---|---|---|
| `Accept` | Siempre | `application/json` |
| `Content-Type` | Pedidos con cuerpo | `application/json`, o `multipart/form-data` en los que suben imágenes |
| `Authorization` | Endpoints protegidos | `Bearer {token}` |

Aunque el cliente omita `Accept`, cualquier ruta bajo `/api` responde JSON. Nunca devuelve una
vista Blade ni redirige a la página de ingreso.

### 1.2. Respuestas exitosas

Un recurso se devuelve dentro de `data`:

```json
{ "data": { "id_reserva": 12, "estado": "pendiente" } }
```

Un listado paginado agrega `links` y `meta`:

```json
{
  "data": [ { "id_libro": 3, "titulo": "Patrones de Diseño" } ],
  "links": { "first": "…?page=1", "last": "…?page=4", "prev": null, "next": "…?page=2" },
  "meta":  { "current_page": 1, "last_page": 4, "per_page": 20, "total": 71, "from": 1, "to": 20 }
}
```

Los parámetros de paginado son `page` (desde 1) y `por_pagina` (entre 1 y 50; por defecto 20).
Al cambiar un filtro o el orden, el cliente vuelve a pedir desde `page=1`. Un informe que se
imprime completo recorre todas las páginas siguiendo `links.next`.

| Código | Uso |
|---|---|
| `200` | Consulta, modificación o acción sobre un recurso existente; devuelve el recurso actualizado |
| `201` | Se creó un recurso; devuelve el recurso y el encabezado `Location` |
| `204` | Éxito sin cuerpo: cierre de sesión, bajas, cambio de contraseña |

Las **acciones** sobre un recurso se modelan como un recurso hijo con `POST`: la devolución de
un préstamo, la cancelación de una reserva, la aprobación de una solicitud. Responden `200` con
el recurso padre actualizado, salvo que la acción cree otro recurso: la solicitud de renovación
(`201` con la solicitud) y el retiro de una reserva (`201` con el préstamo creado).

Ninguna consulta `GET` modifica datos de negocio.

### 1.3. Convenciones de datos

- Los nombres de campo son los de las columnas del esquema (`id_libro`, `fecha_alta`), en
  `snake_case` y en español.
- Las fechas con hora se envían en ISO 8601 con zona horaria (`2026-11-17T18:00:00-03:00`).
  Las fechas sin hora, como `AAAA-MM-DD`.
- Ningún campo derivado (vencimientos, fechas de fin, disponibilidad, sanciones) se acepta del
  cliente: el servidor los calcula siempre.
- Las bajas son **lógicas**: el registro se conserva y la baja queda en la auditoría con fecha,
  usuario y motivo.

### 1.4. Sesión

- `POST /sesiones` valida las credenciales y entrega un token **propio de ese acceso**. Usar el
  mismo mecanismo no significa compartir un token: cada dispositivo y cada ingreso desde el
  navegador tienen el suyo.
- El cliente se identifica en el ingreso (`cliente`), porque la vigencia y el reemplazo del
  token dependen de él:

  | Cliente | Vigencia | Volver a ingresar | Dónde se guarda |
  |---|---|---|---|
  | `app` | 7 días | Reemplaza el token anterior de ese mismo dispositivo | Almacenamiento seguro del sistema operativo (Keystore en Android) |
  | `web` | 8 horas | Crea un token nuevo; los de otras pestañas siguen valiendo | `sessionStorage` de la pestaña |

  Las 8 horas cubren una jornada de trabajo. En el navegador el token se pierde al cerrar la
  pestaña, así que una vigencia más larga sólo dejaría tokens huérfanos en la base.
  Las vigencias se configuran en `backend/.env` (`TOKEN_APP_MINUTOS`, `TOKEN_WEB_MINUTOS`).
- Un token vencido o revocado recibe `401 no_autenticado` en cualquier endpoint protegido. El
  cliente lo descarta y vuelve a pedir el ingreso.
- El token se revoca antes de vencer:
  - al cerrar la sesión (sólo el de ese acceso);
  - al cambiar la contraseña: desde la administración, todos los del usuario; desde la propia
    cuenta, todos salvo el del acceso con que se cambió;
  - al dar de baja el usuario;
  - al cambiarle el rol o vincularlo con otra ficha de socio.
- En cada pedido se vuelve a leer el usuario de la base: si está inactivo el token deja de servir,
  y los permisos salen de su rol **actual** (sección 3). Un cambio de rol o una baja de la ficha se
  aplican en el pedido siguiente aunque el token siga vigente.
- La sesión de Laravel por cookie deja de usarse: las páginas Blade no tienen datos privados y no
  necesitan sesión. La API sólo acepta tokens (`sanctum.guard = []`).

### 1.5. Límites de intentos

| Endpoints | Límite | Clave |
|---|---|---|
| `POST /sesiones` | 5 por minuto | Nombre de usuario + dirección IP |
| `POST /registro/verificacion`, `POST /registro` | 5 por minuto, en conjunto | Dirección IP |
| Catálogo público (`/catalogo/…` sin token) | 120 por minuto | Dirección IP |

Al superarlo, la respuesta es `429 demasiados_intentos`, con el encabezado `Retry-After` en segundos.

### 1.6. Transporte

En desarrollo se usa HTTP contra el servidor local. En cualquier otro entorno el servidor tiene
que publicarse por HTTPS: el token viaja en cada pedido.

Las páginas Blade y la API se sirven desde el mismo origen, así que el navegador no necesita CORS.
La aplicación nativa tampoco, porque no es un navegador.

---

## 2. Errores

Todos los errores tienen la misma forma. `codigo` es estable y es lo que evalúan los clientes.
`mensaje` está en español y se puede mostrar tal cual.

```json
{ "mensaje": "Los datos enviados no son válidos.", "codigo": "validacion", "errores": { "dni": ["El DNI debe tener 8 dígitos, sin puntos."] } }
```

| HTTP | `codigo` | Cuándo | Campos extra | Qué hacen los clientes |
|---|---|---|---|---|
| 401 | `credenciales_invalidas` | Ingreso con usuario o contraseña incorrectos, o cuenta inactiva | — | Lo muestran en el formulario de ingreso |
| 401 | `no_autenticado` | Endpoint protegido sin token, con token vencido o revocado | — | Descartan el token y vuelven al ingreso |
| 403 | `cuenta_inhabilitada` | Cuenta de socio sin ficha o con la ficha dada de baja, al ingresar | — | Lo muestran en el formulario de ingreso |
| 403 | `prohibido` | Token válido, pero el rol no tiene el permiso que pide la operación | — | Informan que el usuario no dispone de permiso |
| 404 | `no_encontrado` | El recurso no existe, está dado de baja **o es de otro socio** | — | Aviso con opción de volver |
| 405 | `metodo_no_permitido` | Método HTTP equivocado | — | Error de programación |
| 409 | `regla_negocio` | La operación viola una regla de negocio o el estado del recurso | `motivos`: lista de textos | Muestran los motivos |
| 422 | `validacion` | Formato inválido de los datos enviados | `errores`: campo → lista de textos | Marcan cada campo |
| 429 | `demasiados_intentos` | Se superó un límite de intentos | Encabezado `Retry-After` | Piden esperar |
| 500 | `error_servidor` | Error inesperado | — | Ofrecen reintentar |

Un `500` nunca incluye la traza ni el mensaje interno: eso queda en el log del servidor, sin
tokens ni contraseñas. La falta de conexión no tiene código porque no hay respuesta: el cliente
la detecta por el error de red o por el tiempo de espera.

**Validación (422) frente a regla de negocio (409).** Un 422 indica que el dato está mal escrito,
como un DNI con puntos. Un 409 indica que el dato es válido pero la operación no se puede hacer
en el estado actual: tres préstamos activos, un ejemplar que ya no está disponible, un socio con
préstamos activos que se quiere dar de baja.

**Sin permiso (403) frente a ajeno (404).** Si el rol no tiene el permiso, la respuesta es `403`:
el operador que intenta gestionar usuarios sabe que la operación existe. Si el socio pide un
préstamo o una reserva de otro socio, la respuesta es `404`, para no confirmar que existe.

El código `solo_socios` de la etapa 2 deja de existir: el ingreso acepta los tres roles y es la
aplicación la que rechaza las cuentas del personal (4.3).

---

## 3. Permisos

Los roles son los del sistema: **Administrador**, **Operador** y **Socio**. No se crean tablas de
permisos: cada rol tiene un conjunto fijo de permisos, definido en un solo lugar del backend
(`Usuario::permisos()`). De ahí salen los Gates que protegen las rutas y la lista que devuelve
`GET /sesiones/actual`.

| Permiso | Qué habilita | Admin | Operador | Socio |
|---|---|:-:|:-:|:-:|
| `circulacion.consultar` | Ejemplares disponibles y próxima devolución de un libro | ✓ | ✓ | ✓ |
| `cuenta.propia` | Su ficha, sus préstamos, reservas y solicitudes; reservar, cancelar, pedir renovación, cambiar su contraseña | | | ✓ |
| `panel.consultar` | Indicadores del panel del personal | ✓ | ✓ | |
| `socios.gestionar` | Socios, imágenes del DNI, bajas y sanciones | ✓ | ✓ | |
| `libros.gestionar` | Libros, portadas y ejemplares | ✓ | ✓ | |
| `prestamos.gestionar` | Todos los préstamos; registrar, devolver y renovar en el mostrador | ✓ | ✓ | |
| `reservas.gestionar` | Todas las reservas; registrar, cancelar y registrar el retiro | ✓ | ✓ | |
| `solicitudes.resolver` | Bandeja de solicitudes de renovación; aprobar y rechazar | ✓ | ✓ | |
| `usuarios.gestionar` | Usuarios del sistema | ✓ | | |
| `configuracion.gestionar` | Plazos de suspensión y de novedad | ✓ | | |

`cuenta.propia` exige además que la ficha del socio esté activa: un socio dado de baja conserva el
rol, pero se queda sin permisos.

**Cómo se aplica.**

1. **Ruta.** Cada endpoint protegido exige un permiso mediante middleware (`can:socios.gestionar`).
2. **Recurso.** Los recursos que comparten el personal y el socio —préstamos, reservas y
   solicitudes— tienen una política (`PrestamoPolicy`, `ReservaPolicy`, `SolicitudRenovacionPolicy`):
   el personal accede a cualquiera; el socio, sólo a los suyos. Los listados del socio se filtran
   siempre por su ficha, nunca por un parámetro del cliente.
3. **Interfaz.** Los clientes muestran u ocultan menús y botones según `permisos`, pero es sólo una
   ayuda: la decisión la toma el servidor en cada pedido, con el rol leído de la base en ese momento.

---

## 4. Acceso y cuenta

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| POST | `/registro/verificacion` | Público | Verifica DNI y correo antes de registrarse | ✅ |
| POST | `/registro` | Público | Crea la cuenta del socio | ✅ |
| POST | `/sesiones` | Público | Ingresa y obtiene un token | ✅ |
| GET | `/sesiones/actual` | Autenticado | Usuario de la sesión y sus permisos | ✅ |
| DELETE | `/sesiones/actual` | Autenticado | Cierra la sesión de este acceso | ✅ |
| GET | `/cuenta` | `cuenta.propia` | Ficha del socio y estado de su cuenta | ✅ |
| PUT | `/cuenta/password` | `cuenta.propia` | Cambia la propia contraseña | ✅ |
| GET | `/cuenta/dni/{lado}` | `cuenta.propia` | Imagen del propio DNI | ✅ |

### 4.1. `POST /registro/verificacion` ✅

Primer paso del registro desde la aplicación. No deja nada guardado.

El socio se identifica con **dos datos de su ficha**: el DNI y el correo que dejó en la
biblioteca. El DNI solo no alcanza, porque lo conoce mucha gente.

| Campo | Tipo | Reglas |
|---|---|---|
| `dni` | string | Obligatorio, 8 dígitos sin puntos |
| `correo` | string | Obligatorio, correo válido, máx. 100. Se compara sin distinguir mayúsculas |

- `200` → `{ "data": { "habilitado": true } }`
- `409 regla_negocio`: la respuesta es **la misma** si el DNI no es de un socio, si el correo no
  coincide, si el socio está dado de baja o si ya tiene cuenta.
- `422 validacion`, `429 demasiados_intentos`

### 4.2. `POST /registro` ✅

Crea la cuenta de acceso del socio verificado. No crea socios ni abre sesión.

Cuerpo: los campos de 4.1, más `nombre_usuario` (obligatorio, de 4 a 50, sólo `a-z 0-9 . _ -`,
único), `password` (obligatorio, mín. 6) y `password_confirmation`.

- `201` → `{ "data": Usuario }`
- `409 regla_negocio`: igual que en 4.1. La verificación se repite dentro de una transacción que
  bloquea la ficha.
- `422 validacion`, `429 demasiados_intentos`

### 4.3. `POST /sesiones` ✅

| Campo | Tipo | Reglas |
|---|---|---|
| `nombre_usuario` | string | Obligatorio, máx. 50 |
| `password` | string | Obligatorio |
| `cliente` | string | Obligatorio: `app` o `web` (1.4) |
| `dispositivo` | string | Obligatorio, máx. 100. Nombre del teléfono o del navegador; identifica el token en la base |

**Respuesta `201`**

```json
{
  "data": {
    "token": "7|Xb3…",
    "tipo": "Bearer",
    "vence_el": "2026-11-15T10:30:00-03:00",
    "usuario": { Usuario },
    "socio": { Socio } | null,
    "permisos": ["cuenta.propia", "circulacion.consultar"]
  }
}
```

El token se entrega **una sola vez**: el servidor sólo guarda su hash.

- `401 credenciales_invalidas`: el mismo mensaje y la misma demora si el usuario no existe, si la
  contraseña es incorrecta o si la cuenta está inactiva. Con un usuario inexistente la contraseña
  se verifica igual contra un hash señuelo.
- `403 cuenta_inhabilitada`: socio sin ficha o con la ficha dada de baja. Se informa **sólo con
  la contraseña correcta**.
- `422 validacion`, `429 demasiados_intentos`

**Cambios respecto de la etapa 2.** Acepta los tres roles, pide `cliente` y devuelve `permisos`.
La aplicación Flutter es para socios: si el usuario no tiene `cuenta.propia`, la aplicación cierra
en el acto la sesión recién abierta (`DELETE /sesiones/actual`) y explica que el personal trabaja
desde el sistema web. El servidor no necesita una regla especial para eso: aunque el token
existiera, todo lo que la aplicación consulta exige `cuenta.propia`.

### 4.4. `GET /sesiones/actual` ✅

El usuario de la sesión y sus permisos, calculados en el servidor en ese momento. Lo piden los dos
clientes al abrirse con un token guardado y la web al cargar cada página, para armar el menú. Un
`401` indica que hay que volver a ingresar.

`200` → `{ "data": { "usuario": Usuario, "socio": Socio | null, "permisos": [ … ], "vence_el": "…" } }`

### 4.5. `DELETE /sesiones/actual` ✅

Revoca el token con el que se hizo el pedido; las sesiones de otros accesos siguen abiertas.
`204`. Cambia sólo el permiso: ahora lo puede usar cualquier usuario autenticado.

### 4.6. `GET /cuenta` ✅

`200` → `{ "data": { "usuario": Usuario, "socio": Socio } }`. Lo usan la aplicación y el portal web
del socio, que también muestra con él el estado de la cuenta.

### 4.7. `PUT /cuenta/password` ✅

| Campo | Reglas |
|---|---|
| `password_actual` | Obligatorio; tiene que coincidir con la contraseña vigente |
| `password` | Obligatorio, mín. 6, distinta de la actual |
| `password_confirmation` | Igual a `password` |

`204`. Revoca los demás tokens del usuario y conserva el del acceso que hizo el cambio.
`422 validacion` si la contraseña actual no coincide (en `errores.password_actual`). Hoy lo usa el
portal web; deja disponible para la aplicación el cambio de contraseña pendiente de la etapa 2.

### 4.8. `GET /cuenta/dni/{lado}` ✅

`lado`: `frente` o `dorso`. Devuelve la imagen JPG con `Cache-Control: private, no-store`.
`404` si no está cargada. El navegador la pide con `fetch` y el token, y la muestra como blob:
una etiqueta `<img>` no puede enviar el encabezado `Authorization`.

---

## 5. Panel

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| GET | `/panel` | `panel.consultar` | Indicadores del personal | ✅ |

```json
{
  "data": {
    "socios_activos": 48,
    "libros_activos": 120,
    "prestamos_activos": 31,
    "prestamos_vencidos": 4,
    "solicitudes_pendientes": 2,
    "vencen_hoy": [ Prestamo ]
  }
}
```

`vencen_hoy` trae hasta 5 préstamos. El contador del menú, que aparece en todas las páginas, no
usa este endpoint sino `GET /solicitudes-renovacion?estado=pendiente&por_pagina=1` (`meta.total`):
es una sola consulta en vez de todos los indicadores. El panel del socio no tiene endpoint propio:
sale de `GET /cuenta`.

---

## 6. Catálogo público y circulación

El catálogo es **público**. Lo que los endpoints públicos **no** devuelven es la circulación: qué
ejemplares concretos hay y cuándo se devuelven los prestados. Esa información tiene endpoints
propios, protegidos. Es el equivalente, en una biblioteca, a los precios que una tienda oculta a
los visitantes.

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| GET | `/catalogo/libros` | Público | Catálogo con búsqueda, filtros, orden y paginado | ✅ |
| GET | `/catalogo/libros/{id}` | Público | Detalle público de un libro | ✅ |
| GET | `/catalogo/libros/{id}/portada` | Público | Imagen de la portada | ✅ |
| GET | `/catalogo/disciplinas` | Público | Disciplinas para filtros y formularios | ✅ |
| GET | `/catalogo/editoriales` | Público | Editoriales para filtros y formularios | ✅ |
| GET | `/catalogo/libros/{id}/circulacion` | `circulacion.consultar` | Ejemplares disponibles y próxima devolución | ✅ |
| GET | `/catalogo/circulacion` | `circulacion.consultar` | Circulación de varios libros a la vez | ✅ |

Los dos endpoints de circulación sólo cambian de permiso: de "socio" a `circulacion.consultar`,
que también tiene el personal.

### 6.1. `GET /catalogo/libros` ✅

Sólo libros activos.

| Parámetro | Tipo | Descripción |
|---|---|---|
| `q` | string | Busca en título, autor e ISBN |
| `disciplina`, `editorial` | string | Valor exacto |
| `disponibles`, `novedades`, `destacados` | `1` | Filtros |
| `orden` | string | `titulo` (por defecto), `-titulo`, `fecha_alta`, `-fecha_alta` |
| `page`, `por_pagina` | int | Paginado (1.2) |

Un `orden` desconocido es un `422`. Respuesta: paginado de `LibroPublico`, más
`"criterios": { "novedad_dias": 30 }`, el plazo de novedad que fija la configuración.

### 6.2. `GET /catalogo/libros/{id}` ✅

`LibroPublico` con `descripcion`. `404` si no existe o está dado de baja.

### 6.3. `GET /catalogo/libros/{id}/portada` ✅

JPG, PNG o WEBP, con `Cache-Control: public, max-age=86400`. `portada_url` lleva un parámetro `v`
que cambia con cada portada nueva. `404` si no hay portada.

### 6.4. `GET /catalogo/disciplinas` y `GET /catalogo/editoriales` ✅

`{ "data": ["Informática", "Matemática"] }`, en orden alfabético.

### 6.5. `GET /catalogo/libros/{id}/circulacion` ✅

```json
{ "data": { "id_libro": 3, "total_ejemplares": 5, "ejemplares_disponibles": 2, "proxima_devolucion": null, "ejemplares": [ { "id_ejemplar": 14, "codigo_ejemplar": "INF-003-02" } ] } }
```

`ejemplares` lista sólo los disponibles. `proxima_devolucion` es el vencimiento más próximo entre
los préstamos activos, sólo si no hay disponibles, y nunca es una fecha pasada.

### 6.6. `GET /catalogo/circulacion?libros=1,2,3` ✅

La misma información sin el detalle de ejemplares, hasta 50 libros por pedido.
`{ "data": { "1": { … }, "3": { … } } }`

---

## 7. Libros y ejemplares (gestión)

Los recursos de gestión son distintos de los del catálogo público: muestran los datos que el
catálogo oculta, como los ejemplares de cada libro, y los modifican.

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| GET | `/libros` | `libros.gestionar` | Libros activos, con búsqueda | ✅ |
| POST | `/libros` | `libros.gestionar` | Registra un libro con sus ejemplares | ✅ |
| GET | `/libros/{id}` | `libros.gestionar` | Un libro | ✅ |
| PATCH | `/libros/{id}` | `libros.gestionar` | Modifica los datos de un libro | ✅ |
| DELETE | `/libros/{id}` | `libros.gestionar` | Baja lógica | ✅ |
| POST | `/libros/{id}/portada` | `libros.gestionar` | Sube o reemplaza la portada | ✅ |
| DELETE | `/libros/{id}/portada` | `libros.gestionar` | Quita la portada | ✅ |
| GET | `/libros/{id}/ejemplares` | `libros.gestionar` | Ejemplares de un libro | ✅ |
| POST | `/libros/{id}/ejemplares` | `libros.gestionar` | Agrega un ejemplar | ✅ |
| PATCH | `/ejemplares/{id}` | `libros.gestionar` | Modifica la observación de un ejemplar | ✅ |
| DELETE | `/ejemplares/{id}` | `libros.gestionar` | Baja lógica de un ejemplar | ✅ |

### 7.1. `GET /libros` ✅

`buscar` (título, autor o ISBN), `page`, `por_pagina` y `disponibles=1` (sólo los libros con algún
ejemplar disponible: la búsqueda de los formularios de préstamo y reserva). Paginado de `Libro`.

`GET /libros/{id}` → `{ "data": Libro, "criterios": { "novedad_dias": 30 } }`: el plazo vigente explica por
qué el libro es novedad o no, como en el listado del catálogo.

### 7.2. `POST /libros` (`multipart/form-data`) ✅

| Campo | Reglas |
|---|---|
| `titulo` | Obligatorio, máx. 200 |
| `isbn` | Obligatorio, máx. 20 |
| `autor` | Obligatorio, máx. 150 |
| `edicion` | Obligatorio, máx. 50 |
| `editorial` | Obligatorio, máx. 100 |
| `disciplina` | Obligatorio, una de las disciplinas del sistema (`GET /catalogo/disciplinas` devuelve sólo las que tienen libros) |
| `cantidad_ejemplares` | Obligatorio, entero entre 1 y 999. Crea los ejemplares con su código |
| `descripcion` | Opcional, máx. 2000 |
| `destacado` | Booleano |
| `portada` | Opcional; JPG, PNG o WEBP, máx. 2 MB. Se verifica que sea una imagen; SVG se rechaza |

`201` → `{ "data": Libro, "meta": { "isbn_existente": false, "ejemplares_agregados": 3 } }` · `422`

El ISBN no es único en el alta, igual que en el mostrador y en el legacy: si ya existe, no se crea
otro libro sino que se suman `cantidad_ejemplares` ejemplares al existente, sin cambiar sus datos ni
su portada. Entonces responde `200` con ese libro y `meta.isbn_existente: true`.

### 7.3. `PATCH /libros/{id}` (JSON) ✅

Los campos de 7.2 salvo `cantidad_ejemplares` y `portada`, todos opcionales: sólo cambian los que
llegan. Al editar, el ISBN no puede coincidir con el de otro libro. `200` → `Libro` · `422`.

### 7.4. `DELETE /libros/{id}` ✅

Cuerpo: `{ "motivo": "…" }` (obligatorio, máx. 1000). `204`. `409 regla_negocio` si tiene
ejemplares prestados o reservados, o si ya estaba dado de baja.

### 7.5. `POST /libros/{id}/portada` y `DELETE /libros/{id}/portada` ✅

`POST` con el campo `portada` (mismas reglas que 7.2) → `200` con el `Libro`. `DELETE` → `204`.

### 7.6. Ejemplares ✅

- `GET /libros/{id}/ejemplares?estado=disponible`: ejemplares activos del libro; `estado` filtra
  por `disponible`, `prestado`, `reservado` o `en_sala`. Lista de `Ejemplar`, sin paginar.
- `POST /libros/{id}/ejemplares` → `{ "codigo_ejemplar": "…", "observacion": "…" }`. Los dos son
  obligatorios; el código, máx. 50 y único, y la observación, máx. 1000. `201` → `Ejemplar`.
- `PATCH /ejemplares/{id}` → `{ "observacion": "…" }`. `200` → `Ejemplar`.
- `DELETE /ejemplares/{id}` → `{ "motivo": "…" }`. `204`. `409` si está prestado o reservado, o si ya
  estaba dado de baja. El alta y la baja actualizan `total_ejemplares` del libro.

---

## 8. Socios y sanciones

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| GET | `/socios` | `socios.gestionar` | Socios activos, con búsqueda | ✅ |
| POST | `/socios` | `socios.gestionar` | Registra un socio con las imágenes del DNI | ✅ |
| GET | `/socios/{id}` | `socios.gestionar` | Ficha de un socio | ✅ |
| PATCH | `/socios/{id}` | `socios.gestionar` | Modifica los datos de un socio | ✅ |
| DELETE | `/socios/{id}` | `socios.gestionar` | Baja lógica | ✅ |
| POST | `/socios/{id}/dni` | `socios.gestionar` | Reemplaza una o las dos imágenes del DNI | ✅ |
| GET | `/socios/{id}/dni/{lado}` | `socios.gestionar` | Imagen del DNI | ✅ |
| DELETE | `/socios/{id}/sancion` | `socios.gestionar` | Levanta la sanción | ✅ |

### 8.1. `GET /socios` ✅

`buscar` (apellido, nombres o DNI), `page`, `por_pagina`. Paginado de `Socio`. Con `buscar` y
`por_pagina` chico es también la búsqueda de los formularios de préstamo y reserva: por eso cada
socio del listado trae `prestamos_activos`. Con `sin_usuario=1` lista sólo los socios que todavía no
tienen una cuenta de acceso: los que se pueden vincular al crear o editar un usuario (11.1).

### 8.2. `POST /socios` (`multipart/form-data`) ✅

| Campo | Reglas |
|---|---|
| `apellido`, `nombres` | Obligatorios, máx. 100 |
| `dni` | Obligatorio, 8 dígitos, único |
| `domicilio` | Obligatorio, máx. 200 |
| `localidad` | Obligatorio, máx. 100 |
| `provincia` | Obligatorio, máx. 100 |
| `telefono` | Obligatorio, máx. 20 |
| `correo` | Obligatorio, correo válido, máx. 100 |
| `tipo` | Obligatorio: `alumno` o `profesor` |
| `carreras_o_materias` | Obligatorio |
| `dni_frente`, `dni_dorso` | Obligatorios, JPG, máx. 5 MB |

`201` → `Socio` · `422`

### 8.3. `PATCH /socios/{id}` (JSON) y `POST /socios/{id}/dni` ✅

`PATCH` recibe los campos de 8.2 salvo las imágenes, todos opcionales. `200` → `Socio`.

Las imágenes van aparte porque PHP no interpreta `multipart/form-data` en `PATCH` ni en `PUT`.
`POST /socios/{id}/dni` recibe `dni_frente`, `dni_dorso` o los dos, con las reglas de 8.2, y
reemplaza los que llegan. `200` → `Socio`.

### 8.4. `DELETE /socios/{id}` ✅

`{ "motivo": "…" }` (obligatorio, máx. 1000). `204`. `409` si tiene préstamos activos o si ya
estaba dado de baja: una segunda baja duplicaría el registro de auditoría.

### 8.5. `GET /socios/{id}/dni/{lado}` ✅

La imagen JPG con `Cache-Control: private, no-store`, para cualquier socio. `404` si no está
cargada. La página la pide con `fetch` y el token, y la muestra como blob.

### 8.6. `DELETE /socios/{id}/sancion` ✅

`{ "motivo": "…" }` (obligatorio, de 5 a 1000). Levanta la sanción y la registra en la auditoría de
sanciones.
`200` → `Socio` con el estado de la cuenta actualizado. `409` si no está sancionado.

---

## 9. Préstamos y solicitudes de renovación

El personal y el socio usan **los mismos recursos**. El servidor resuelve qué ve cada uno: el
personal, todos; el socio, sólo los suyos. Un préstamo ajeno responde `404` para el socio.

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| GET | `/prestamos` | `prestamos.gestionar` o `cuenta.propia` | Préstamos, con filtros | ✅ |
| POST | `/prestamos` | `prestamos.gestionar` | Registra un préstamo en el mostrador | ✅ |
| GET | `/prestamos/{id}` | `prestamos.gestionar` o el socio dueño | Un préstamo | ✅ |
| POST | `/prestamos/{id}/devolucion` | `prestamos.gestionar` | Registra la devolución | ✅ |
| POST | `/prestamos/{id}/renovacion` | `prestamos.gestionar` | Renueva en el mostrador | ✅ |
| POST | `/prestamos/{id}/solicitudes-renovacion` | El socio dueño | Pide la renovación | ✅ |
| GET | `/solicitudes-renovacion` | `solicitudes.resolver` o `cuenta.propia` | Solicitudes, con filtros | ✅ |
| POST | `/solicitudes-renovacion/{id}/aprobacion` | `solicitudes.resolver` | Aprueba y renueva | ✅ |
| POST | `/solicitudes-renovacion/{id}/rechazo` | `solicitudes.resolver` | Rechaza con motivo | ✅ |

### 9.1. `GET /prestamos` ✅

| Parámetro | Descripción | Quién |
|---|---|---|
| `estado` | `activos` (por defecto: sin devolver, vencidos incluidos), `vencidos`, `devueltos` o `todos` | Todos |
| `vence` | `AAAA-MM-DD`: activos que vencen ese día | Todos |
| `retiro_desde`, `retiro_hasta` | `AAAA-MM-DD`: por fecha de retiro | Todos |
| `id_socio` | Préstamos de un socio | Personal |
| `socio` | Texto: apellido, nombres o DNI | Personal |
| `libro` | Texto: título, autor o ISBN | Personal |
| `page`, `por_pagina` | Paginado | Todos |

Para el socio, `id_socio` y `socio` se ignoran: el listado se filtra siempre por su ficha.

Orden: los activos y los vencidos, del vencimiento más próximo al más lejano; los devueltos, de la
devolución más reciente a la más antigua; `todos`, del retiro más reciente al más antiguo. Paginado
de `Prestamo`.

Los informes del personal son consultas a este endpoint: préstamos vencidos (`estado=vencidos`),
por vencer en una fecha (`vence=…`) e historial con filtros (`estado=todos` con fechas, socio y
libro). No hacen falta endpoints de informes aparte.

**Cambio para la aplicación.** El valor `historial` de la etapa 2 pasa a llamarse `devueltos`.

### 9.2. `POST /prestamos` ✅

`{ "id_socio": 5, "id_ejemplar": 14, "tipo": "normal" }`. `tipo`: `normal` o `sala`. El
vencimiento lo calcula el servidor: 7 días hábiles hasta las 18:00. Se registra dentro de una
transacción que bloquea el ejemplar (`lockForUpdate`).

`201` → `Prestamo` · `409 regla_negocio` con los `motivos` (límite de 3, préstamos vencidos,
sanción, suspensión, ejemplar no disponible, ejemplar que el socio ya tiene) · `422`

### 9.3. `GET /prestamos/{id}` ✅

`200` → `Prestamo`. `404` si no existe o, para el socio, si es de otro.

### 9.4. `POST /prestamos/{id}/devolucion` ✅

`{ "observacion": "…" }` (opcional, máx. 1000). Si se devuelve fuera de término, registra la
sanción y, al llegar al tope, la suspensión.

`200` → `{ "data": Prestamo, "meta": { "sancion_registrada": true } }` · `409` si ya fue devuelto.

### 9.5. `POST /prestamos/{id}/renovacion` ✅

Renovación en el mostrador, sin solicitud. Conserva la regla del sistema original: una sola
renovación y antes del vencimiento. `200` → `Prestamo` · `409` con el motivo.

### 9.6. `POST /prestamos/{id}/solicitudes-renovacion` ✅

Sin cuerpo. **No renueva**: deja una solicitud pendiente que resuelve el personal.

- `201` → `SolicitudRenovacion`
- `409 regla_negocio` si ya hay una pendiente, si el préstamo ya fue renovado o venció, si el
  socio está suspendido o sancionado, si tiene otros préstamos vencidos o si la biblioteca ya
  rechazó una solicitud de ese préstamo: se pide **una sola vez**.
- `404`

### 9.7. `GET /solicitudes-renovacion` ✅

`estado`: `pendiente`, `aprobada`, `rechazada`, `resueltas` (aprobadas y rechazadas) o `todas` (por
defecto). Las pendientes, por orden de llegada, como una bandeja; las resueltas, de la última
resolución a la primera; las demás, de la más reciente a la más antigua. Paginado de
`SolicitudRenovacion`. El socio ve sólo las suyas; la bandeja del personal pide `estado=pendiente`
y `estado=resueltas`.

### 9.8. Aprobación y rechazo ✅

- `POST /solicitudes-renovacion/{id}/aprobacion` → `{ "motivo": "…" }` (opcional). Vuelve a
  verificar las reglas, porque mientras tanto el socio pudo quedar sancionado, y ejecuta la
  renovación con la misma operación que el mostrador. El plazo nuevo corre desde la aprobación.
- `POST /solicitudes-renovacion/{id}/rechazo` → `{ "motivo": "…" }` (obligatorio, de 5 a 1000).

Las dos responden `200` → `SolicitudRenovacion` y `409` si la solicitud ya no está pendiente o la
renovación ya no se puede hacer.

---

## 10. Reservas

Igual que los préstamos: un solo recurso para el personal y el socio.

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| GET | `/reservas` | `reservas.gestionar` o `cuenta.propia` | Reservas, con filtros | ✅ |
| POST | `/reservas` | `reservas.gestionar` o `cuenta.propia` | Registra una reserva | ✅ |
| GET | `/reservas/{id}` | `reservas.gestionar` o el socio dueño | Una reserva | ✅ |
| POST | `/reservas/{id}/cancelacion` | `reservas.gestionar` o el socio dueño | Cancela una reserva pendiente | ✅ |
| POST | `/reservas/{id}/ejecucion` | `reservas.gestionar` | Registra el retiro: la reserva pasa a préstamo | ✅ |

### 10.1. `GET /reservas` ✅

| Parámetro | Descripción | Quién |
|---|---|---|
| `estado` | `pendientes` (por defecto, vencidas incluidas), `vencidas`, `ejecutadas`, `canceladas`, `finalizadas` (ejecutadas y canceladas) o `todas` | Todos |
| `retiro` | `AAAA-MM-DD`: pendientes con ese día de retiro | Todos |
| `id_socio` | Reservas de un socio | Personal |
| `page`, `por_pagina` | Paginado | Todos |

El informe de reservas del día es `estado=pendientes&retiro={hoy}`.

**Cambio para la aplicación.** El valor `historial` de la etapa 2 pasa a llamarse `finalizadas`.

### 10.2. `POST /reservas` ✅

El mismo endpoint para los dos roles; los campos dependen de quién reserva.

| Campo | Socio | Personal |
|---|---|---|
| `id_ejemplar` | Obligatorio | Obligatorio |
| `fecha_inicio` | Obligatorio, a partir de mañana: el día en que retira | Obligatorio, desde hoy |
| `id_socio` | **No se acepta** (`422`): la reserva es siempre suya | Obligatorio |
| `fecha_fin` | No se acepta: la calcula el servidor | Obligatorio, posterior a `fecha_inicio` |

Dentro de una transacción que bloquea al socio y al ejemplar se verifica todo de nuevo: que el
ejemplar siga disponible, el límite de 3 libros, un ejemplar por libro y que el socio no tenga
préstamos vencidos, sanciones ni suspensión.

`201` → `Reserva` · `409 regla_negocio` con los `motivos` · `422`

Un segundo envío de la misma reserva no crea otra: la regla de un ejemplar por libro lo rechaza.
Los clientes, además, bloquean el botón mientras el pedido está en curso.

### 10.3. `GET /reservas/{id}` ✅

`200` → `Reserva`. `404` si no existe o, para el socio, si es de otra persona.

### 10.4. `POST /reservas/{id}/cancelacion` ✅

`{ "motivo": "…" }`: obligatorio para el personal (máx. 1000), opcional para el socio (máx. 500).
Si el socio no lo indica, se registra "Cancelada por el socio desde el portal web." o "…desde la
aplicación." según el cliente del token. El ejemplar vuelve a quedar disponible. `200` → `Reserva` · `409` si ya no está pendiente.

### 10.5. `POST /reservas/{id}/ejecucion` ✅

Sin cuerpo. El socio retira el libro: la reserva pasa a `ejecutada` y se crea el préstamo. Si el
socio tiene préstamos vencidos en ese momento, la reserva se cancela y se informa el motivo.

`201` → `Prestamo`, con `Location: /api/v1/prestamos/{id}` · `409` con los `motivos`.

---

## 11. Usuarios y configuración

| Método | Ruta | Permiso | Descripción | Estado |
|---|---|---|---|---|
| GET | `/usuarios` | `usuarios.gestionar` | Usuarios, con búsqueda | ✅ |
| POST | `/usuarios` | `usuarios.gestionar` | Crea un usuario | ✅ |
| GET | `/usuarios/{id}` | `usuarios.gestionar` | Un usuario | ✅ |
| PATCH | `/usuarios/{id}` | `usuarios.gestionar` | Modifica nombre, rol o socio vinculado | ✅ |
| DELETE | `/usuarios/{id}` | `usuarios.gestionar` | Baja lógica | ✅ |
| POST | `/usuarios/{id}/reactivacion` | `usuarios.gestionar` | Reactiva un usuario dado de baja | ✅ |
| PUT | `/usuarios/{id}/password` | `usuarios.gestionar` | Asigna una contraseña nueva | ✅ |
| GET | `/configuracion` | `configuracion.gestionar` | Plazos configurables | ✅ |
| PATCH | `/configuracion` | `configuracion.gestionar` | Modifica los plazos | ✅ |

### 11.1. Usuarios ✅

- `GET /usuarios`: `buscar` (nombre de usuario), `page`, `por_pagina`. Incluye los dados de baja.
- `POST /usuarios` → `nombre_usuario` (obligatorio, máx. 50, único), `password` (mín. 6) y su
  confirmación, `rol` (`administrador`, `operador` o `socio`) e `id_socio` (obligatorio si el rol
  es `socio`, un socio activo sin otro usuario). `201` → `Usuario`.
- `PATCH /usuarios/{id}` → `nombre_usuario`, `rol`, `id_socio`. `200` → `Usuario`. Todos opcionales:
  sólo cambian los que llegan. Si pasa a `socio` sin `id_socio`, conserva el socio que ya tenía
  vinculado; si no tenía ninguno, `422`. Al personal no le queda socio vinculado. `409` si un
  administrador intenta quitarse a sí mismo ese rol. Si cambia el rol o el socio vinculado, se
  revocan los tokens del usuario.
- `DELETE /usuarios/{id}`: sin cuerpo. `204` y revoca sus tokens. `409` sobre el propio usuario o
  sobre uno ya dado de baja.
- `POST /usuarios/{id}/reactivacion` → `200` con el `Usuario`. `409` si ya está activo.
- `PUT /usuarios/{id}/password` → `password` y `password_confirmation`. `204` y revoca todos sus
  tokens.

### 11.2. Configuración ✅

`GET /configuracion` → `{ "data": { "suspension_dias": 15, "novedad_dias": 30 } }`.
`PATCH /configuracion` con uno o los dos valores (sin ninguno, `422`): `suspension_dias` entre 1 y 365,
`novedad_dias` entre 1 y 365. `200` con la configuración. Las suspensiones en curso conservan su
fecha de fin.

---

## 12. Recursos

### Usuario ✅

`id_usuario`, `nombre_usuario`, `rol` (`administrador` | `operador` | `socio`), `id_socio` (null
para el personal), `activo` (bool) y `fecha_creacion`. Nunca incluye el hash de la contraseña. En la gestión de
usuarios (11.1) agrega `socio` (SocioResumen o null), para mostrar a quién pertenece la cuenta.

### Socio ✅

| Campo | Tipo | |
|---|---|---|
| `id_socio`, `apellido`, `nombres`, `dni` | | |
| `domicilio`, `localidad`, `provincia`, `telefono`, `correo` | string | |
| `tipo` | string | `alumno` o `profesor` |
| `carreras_o_materias` | string \| null | |
| `fecha_alta` | datetime | |
| `activo` | bool | `false` si la ficha se dio de baja |
| `prestamos_activos` | int | Sólo en el listado (8.1): préstamos sin devolver |
| `dni_cargado` | `{ "frente": bool, "dorso": bool }` | Sólo indica si están; las imágenes se piden aparte |
| `estado_cuenta.sancionado` | bool | Sanción vigente |
| `estado_cuenta.sanciones_acumuladas` | int | Contador guardado |
| `estado_cuenta.sanciones_vigentes` | int | Las que cuentan hoy |
| `estado_cuenta.sanciones_para_suspender` | int | Tope que dispara la suspensión (3) |
| `estado_cuenta.suspendido_hasta` | datetime \| null | Sólo si la suspensión está vigente |
| `estado_cuenta.dias_de_suspension_restantes` | int | |
| `estado_cuenta.resumen` | objeto | `nivel` (`danger`, `warning` o `success`), `icono` (de Bootstrap Icons, sin `bi-`), `titulo`, `detalle` y `puede_operar`: el mismo aviso que muestran la aplicación y el portal. No viene en el listado de socios: costaría una consulta por socio |
| `historial_sanciones` | lista | Sólo en la ficha que pide el personal (`GET /socios/{id}` y las respuestas de 8.3 y 8.6): `fecha`, `accion` (`aplicada`, `levantada`, `suspension_aplicada`, `suspension_cumplida`), `motivo` y `usuario` |

### SocioResumen ✅

`id_socio`, `apellido`, `nombres`, `dni`, `telefono` y `correo`: el socio dentro de un préstamo, una
reserva o una solicitud. El contacto lo usan los informes (sección 9.1), que sirven para avisarle al
socio; el socio sólo recibe sus propios datos.

### LibroPublico ✅

`id_libro`, `titulo`, `autor`, `isbn`, `edicion`, `editorial`, `disciplina`, `fecha_alta`,
`descripcion_breve`, `portada_url`, `es_novedad`, `destacado` y `disponible`. En el detalle se
agrega `descripcion`.

### Libro ✅

El libro para la gestión: los campos de `LibroPublico` y `descripcion`, más
`total_ejemplares`, `ejemplares_disponibles` y `activo` (`false` si se dio de baja).

### Ejemplar ✅

`id_ejemplar`, `id_libro`, `codigo_ejemplar`, `estado` (`disponible` | `prestado` | `reservado` |
`en_sala`), `observacion` y `fecha_alta`.

### LibroResumen y EjemplarResumen ✅

El libro y el ejemplar dentro de un préstamo o una reserva. LibroResumen: `id_libro`, `titulo`,
`autor`, `isbn`, `edicion`, `editorial`, `disciplina` y `fecha_alta`. EjemplarResumen:
`id_ejemplar`, `id_libro`, `codigo_ejemplar` y `estado`.

### Prestamo ✅

`id_prestamo`, `id_socio`, `id_ejemplar`, `id_reserva`, `tipo` (`normal` | `sala`),
`fecha_retiro`, `fecha_vencimiento`, `fecha_devolucion`, `observacion_devolucion`, `renovado`,
`estado`, `vencido` y `dias_retraso` (calculados en el servidor), `libro` (LibroResumen),
`ejemplar` (EjemplarResumen), `socio` (SocioResumen, nuevo) y `solicitud_renovacion` (la última,
o null).

### SolicitudRenovacion ✅

`id_solicitud`, `id_prestamo`, `id_socio`, `fecha_solicitud`, `estado` (`pendiente` | `aprobada`
| `rechazada`), `fecha_resolucion`, `motivo_resolucion` y, nuevo, `prestamo`: el préstamo con su
libro, su ejemplar y su socio, que la bandeja del personal necesita para resolver. Al personal le agrega
`resuelta_por` (el nombre de usuario de quien la resolvió); al socio no se lo informa.

### Reserva ✅

`id_reserva`, `id_socio`, `id_ejemplar`, `fecha_inicio` y `fecha_fin` (`AAAA-MM-DD`), `estado`
(`pendiente` | `ejecutada` | `cancelada`), `vencida`, `fecha_retiro`, `fecha_cancelacion`,
`motivo_cancelacion`, `fecha_creacion`, `libro` (LibroResumen), `ejemplar` (EjemplarResumen) y
`socio` (SocioResumen, nuevo). En el detalle (`GET /reservas/{id}`) agrega `id_prestamo`: el préstamo
en que se convirtió al retirar el libro, o null.

---

## 13. Decisiones

| Decisión | Alternativa descartada | Motivo |
|---|---|---|
| Tokens Bearer de Sanctum para los dos clientes | Sesión con cookie para la web | La consigna pide un único mecanismo. Además, un token no viaja solo en cada pedido como una cookie, y así no hay pedidos falsificados desde otro sitio (CSRF) |
| Un token por acceso, con vigencia según el cliente (7 días en la app, 8 horas en la web) | Un único token por usuario, o la misma vigencia para todos | Cerrar sesión en un lugar no cierra los demás. En la web el token se pierde al cerrar la pestaña: una vigencia larga sólo dejaría tokens sin usar |
| Token de la web en `sessionStorage` | Sólo en memoria, o convertir la administración en una sola página | Las páginas Blade se recargan al navegar y la memoria se pierde. `sessionStorage` dura lo que la pestaña, no se comparte entre pestañas y no se envía solo. El riesgo de XSS se mitiga con el escape de Blade y la vigencia corta |
| El ingreso acepta los tres roles; la aplicación rechaza al personal | `403 solo_socios` en el servidor | Los dos clientes usan los mismos endpoints. Lo que protege los datos no es el ingreso sino el permiso de cada operación |
| Permisos fijos por rol, definidos en el código | Tablas de roles y permisos | Los roles del sistema son fijos y no se administran. Un solo lugar define qué puede cada rol, y de ahí salen los Gates y la lista que ven los clientes |
| Rol leído de la base en cada pedido | Permisos guardados en el token | Un cambio de rol o una baja se aplica en el pedido siguiente, sin esperar a que el token venza |
| Mismos recursos para el personal y el socio, filtrados por el servidor | Rutas separadas, como `/admin/prestamos` | Una sola implementación y una sola regla; el socio no puede ampliar lo que ve con un parámetro, porque el filtro por su ficha lo pone el servidor |
| Informes como filtros de `/prestamos` y `/reservas` | Endpoints `/informes/…` | Los informes son consultas sobre los mismos recursos: no se duplica lógica ni formato |
| Imágenes en recursos propios (`/libros/{id}/portada`, `/socios/{id}/dni`) | `POST` con `_method=PATCH` | PHP no interpreta `multipart/form-data` en `PATCH` ni en `PUT`. Separarlas deja los datos en JSON y la subida de archivos en un solo tipo de pedido |
| Bajas con `DELETE` y el motivo en el cuerpo | `POST /…/baja` | La consigna reserva `DELETE` para las eliminaciones permitidas, y la baja lógica lo es. El cuerpo en `DELETE` es válido en HTTP y lo envían `fetch` y el cliente de Flutter |
| Acciones como recursos hijos con `POST` (`/devolucion`, `/cancelacion`, `/aprobacion`) | `PATCH` del campo `estado` | Cada acción tiene reglas propias y efectos sobre otros recursos; un `PATCH` genérico de `estado` las escondería |
| 403 sin permiso, 404 para lo ajeno | 403 para ambos | El personal sabe que la operación existe; el socio no puede averiguar si existe un préstamo ajeno |
| 409 para reglas de negocio, 422 para formato | 422 para ambos | Los clientes los muestran distinto: como aviso o junto al campo |
| Circulación en endpoints protegidos propios | Campos que aparecen u ocultan según el token | Lo público y lo protegido quedan separados en la ruta |
| Seguir en `/api/v1` | Pasar a `/api/v2` | Los cambios para la aplicación son pocos (4.3, 9.1, 10.1) y la aplicación se actualiza en esta misma etapa. Las versiones compatibles quedan identificadas en la entrega |
