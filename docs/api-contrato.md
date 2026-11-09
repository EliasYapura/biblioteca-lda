# Contrato de la API — Aplicación móvil del socio

API JSON que el backend Laravel expone para la aplicación Flutter (Etapa 2). La aplicación
no accede a la base de datos ni a páginas Blade: todo lo que muestra y toda operación que
realiza pasa por estos endpoints. El sistema web del personal no cambia.

| | |
|---|---|
| Base | `{SERVIDOR}/api/v1` — la dirección del servidor se configura al compilar la aplicación |
| Formato | JSON (UTF-8) en pedidos y respuestas |
| Autenticación | Token Bearer de Laravel Sanctum, sólo para cuentas de socio |
| Rutas | `backend/routes/api.php` |
| Pruebas | `backend/tests/Feature/Api/` |

Estado de cada endpoint: ✅ implementado y probado. Todos los endpoints de la etapa están implementados.

---

## 1. Generalidades

### 1.1. Encabezados

| Encabezado | Cuándo | Valor |
|---|---|---|
| `Accept` | Siempre | `application/json` |
| `Content-Type` | Pedidos con cuerpo | `application/json` |
| `Authorization` | Endpoints protegidos | `Bearer {token}` |

Aunque el cliente omita `Accept`, cualquier ruta bajo `/api` responde JSON. Nunca redirige
a una página HTML.

### 1.2. Respuestas exitosas

Un recurso se devuelve dentro de `data`:

```json
{ "data": { "id_reserva": 12, "estado": "pendiente" } }
```

Un listado paginado agrega `links` y `meta` con lo necesario para navegar:

```json
{
  "data": [ { "id_libro": 3, "titulo": "Patrones de Diseño" } ],
  "links": { "first": "…?page=1", "last": "…?page=4", "prev": null, "next": "…?page=2" },
  "meta":  { "current_page": 1, "last_page": 4, "per_page": 20, "total": 71, "from": 1, "to": 20 }
}
```

Los parámetros de paginado son `page` (desde 1) y `por_pagina` (entre 1 y 50; por defecto 20).
Cuando la aplicación cambia un filtro o el orden, vuelve a pedir desde `page=1`.

`204 No Content` significa éxito sin cuerpo.

### 1.3. Convenciones de datos

- Los nombres de campo son los de las columnas del esquema (`id_libro`, `fecha_alta`), en
  `snake_case` y en español.
- Las fechas con hora se envían en ISO 8601 con zona horaria
  (`2026-11-17T18:00:00-03:00`). Las fechas sin hora, como `AAAA-MM-DD`.
- Los importes no existen: la biblioteca no cobra.
- Ningún campo derivado (vencimientos, fechas de fin, disponibilidad) se acepta del cliente:
  el servidor los calcula siempre.

### 1.4. Sesión

- `POST /sesiones` entrega un **token por dispositivo**. Volver a ingresar desde el mismo
  dispositivo reemplaza el token anterior.
- El token vence a los **7 días** (`SANCTUM_EXPIRATION`, en minutos). Vencido, cualquier
  endpoint protegido responde `401 no_autenticado`, y la aplicación vuelve a pedir el ingreso.
- El token se revoca antes de vencer al cerrar la sesión en ese dispositivo, al cambiar la
  contraseña (desde el portal o desde la administración), al dar de baja la cuenta y al
  quitarle el rol de socio o vincularla con otra ficha.
- En cada pedido se vuelve a evaluar que la cuenta y la ficha del socio sigan activas. Si
  la ficha se da de baja, un token sin vencer recibe `403 prohibido`.
- La sesión del sistema web (cookie) **no** autentica la API, y el token no sirve para el
  sistema web.
- El personal (administradores y operadores) no recibe tokens: la aplicación es para socios.
- La aplicación guarda el token en el almacenamiento seguro del sistema operativo (Keystore
  en Android), nunca en preferencias en texto plano.

### 1.5. Límites de intentos

| Endpoints | Límite | Clave |
|---|---|---|
| `POST /sesiones` | 5 por minuto | Nombre de usuario + dirección IP |
| `POST /registro/verificacion`, `POST /registro` | 5 por minuto, en conjunto | Dirección IP |
| Catálogo público (`/catalogo/…` sin token) | 120 por minuto | Dirección IP |

Al superarlo, la respuesta es `429 demasiados_intentos`, con el encabezado `Retry-After` en segundos.

### 1.6. Transporte

En desarrollo se usa HTTP contra el servidor local. En cualquier otro entorno el servidor
tiene que publicarse por HTTPS: el token viaja en cada pedido. CORS no aplica, porque una
aplicación nativa no es un navegador.

---

## 2. Errores

Todos los errores tienen la misma forma. `codigo` es estable y es lo que la aplicación
evalúa. `mensaje` está en español y se puede mostrar tal cual.

```json
{ "mensaje": "Los datos enviados no son válidos.", "codigo": "validacion", "errores": { "dni": ["El DNI debe tener 8 dígitos, sin puntos."] } }
```

| HTTP | `codigo` | Cuándo | Campos extra | Qué hace la aplicación |
|---|---|---|---|---|
| 401 | `credenciales_invalidas` | Ingreso con usuario o contraseña incorrectos, o cuenta inactiva | — | Lo muestra en el formulario |
| 401 | `no_autenticado` | Endpoint protegido sin token, con token vencido o revocado | — | Borra el token y vuelve al ingreso |
| 403 | `solo_socios` | Una cuenta del personal intenta ingresar | — | Explica que la aplicación es para socios |
| 403 | `cuenta_inhabilitada` | Cuenta de socio sin ficha o con la ficha dada de baja | — | Lo muestra en el formulario |
| 403 | `prohibido` | Token válido pero la cuenta ya no está habilitada | — | Cierra la sesión |
| 404 | `no_encontrado` | El recurso no existe, está dado de baja **o es de otro socio** | — | Aviso con opción de volver |
| 405 | `metodo_no_permitido` | Método HTTP equivocado | — | Error de programación |
| 409 | `regla_negocio` | La operación viola una regla de negocio | `motivos`: lista de textos | Muestra los motivos |
| 422 | `validacion` | Formato inválido de los datos enviados | `errores`: campo → lista de textos | Marca cada campo |
| 429 | `demasiados_intentos` | Se superó un límite de intentos | Encabezado `Retry-After` | Pide esperar |
| 500 | `error_servidor` | Error inesperado | — | Ofrece reintentar |

Un `500` nunca incluye la traza ni el mensaje interno: eso queda en el log del servidor.
La falta de conexión no tiene código porque no hay respuesta. La aplicación la detecta por el
error de red o por el tiempo de espera, y ofrece reintentar.

**Validación (422) frente a regla de negocio (409).** Un 422 indica que el dato está mal
escrito, como un DNI con puntos o una contraseña corta. Un 409 indica que el dato es válido
pero la operación no se puede hacer: tres préstamos activos, una cuenta suspendida o un
ejemplar que ya no está disponible. La aplicación los muestra distinto: el primero junto al
campo y el segundo como aviso.

---

## 3. Resumen de endpoints

| Método | Ruta | Acceso | Descripción | Estado |
|---|---|---|---|---|
| POST | `/registro/verificacion` | Público | Verifica DNI y correo antes de registrarse | ✅ |
| POST | `/registro` | Público | Crea la cuenta del socio | ✅ |
| POST | `/sesiones` | Público | Ingresa y obtiene un token | ✅ |
| DELETE | `/sesiones/actual` | Socio | Cierra la sesión de este dispositivo | ✅ |
| GET | `/cuenta` | Socio | Datos del socio y estado de su cuenta | ✅ |
| GET | `/catalogo/libros` | Público | Catálogo con búsqueda, filtros, orden y paginado | ✅ |
| GET | `/catalogo/libros/{id}` | Público | Detalle de un libro | ✅ |
| GET | `/catalogo/libros/{id}/portada` | Público | Imagen de la portada | ✅ |
| GET | `/catalogo/disciplinas` | Público | Categorías para el filtro | ✅ |
| GET | `/catalogo/editoriales` | Público | Editoriales para el filtro | ✅ |
| GET | `/catalogo/libros/{id}/circulacion` | Socio | Ejemplares disponibles y próxima devolución | ✅ |
| GET | `/catalogo/circulacion` | Socio | Circulación de varios libros a la vez | ✅ |
| GET | `/prestamos` | Socio | Préstamos propios, activos o historial | ✅ |
| GET | `/prestamos/{id}` | Socio | Un préstamo propio | ✅ |
| POST | `/prestamos/{id}/solicitudes-renovacion` | Socio | Pide la renovación | ✅ |
| GET | `/solicitudes-renovacion` | Socio | Solicitudes propias y su resolución | ✅ |
| GET | `/reservas` | Socio | Reservas propias, pendientes o historial | ✅ |
| GET | `/reservas/{id}` | Socio | Una reserva propia | ✅ |
| POST | `/reservas` | Socio | Reserva un ejemplar | ✅ |
| POST | `/reservas/{id}/cancelacion` | Socio | Cancela una reserva propia pendiente | ✅ |

"Socio" significa con token válido de una cuenta de socio activa, vinculada a una ficha activa.

---

## 4. Acceso

### 4.1. `POST /registro/verificacion` ✅

Primer paso del registro (RF-01). La aplicación lo usa para avisar antes de pedir usuario y
contraseña. No deja nada guardado.

El socio se identifica con **dos datos de su ficha**: el DNI y el correo que dejó en la
biblioteca. El DNI solo no alcanza, porque lo conoce mucha gente: con él, cualquiera podría
crear la cuenta de un socio que todavía no la tiene y ver sus datos.

**Cuerpo**

| Campo | Tipo | Reglas |
|---|---|---|
| `dni` | string | Obligatorio, 8 dígitos sin puntos |
| `correo` | string | Obligatorio, correo válido, máx. 100. Se compara sin distinguir mayúsculas |

**Respuestas**

- `200` → `{ "data": { "habilitado": true } }`
- `409 regla_negocio`: la respuesta es **la misma** si el DNI no es de un socio, si el correo
  no coincide, si el socio está dado de baja o si ya tiene cuenta. Así el formulario no sirve
  para averiguar quién es socio.
- `422 validacion`, `429 demasiados_intentos`

### 4.2. `POST /registro` ✅

Crea la cuenta de acceso del socio verificado. No crea socios: el socio ya se asoció en el
mostrador. **No abre sesión**: a continuación el socio ingresa con la cuenta nueva.

**Cuerpo**: los campos de 4.1, más

| Campo | Tipo | Reglas |
|---|---|---|
| `nombre_usuario` | string | Obligatorio, máx. 50, sólo `a-z 0-9 . _ -`, único |
| `password` | string | Obligatorio, mín. 6 |
| `password_confirmation` | string | Igual a `password` |

**Respuestas**

- `201` → `{ "data": Usuario }`
- `409 regla_negocio`: igual que en 4.1. La verificación se repite dentro de una transacción
  que bloquea la ficha, para que dos registros simultáneos no creen dos cuentas.
- `422 validacion`: por ejemplo, `errores.nombre_usuario` si el nombre ya está en uso.
- `429 demasiados_intentos`

### 4.3. `POST /sesiones` ✅

**Cuerpo**

| Campo | Tipo | Reglas |
|---|---|---|
| `nombre_usuario` | string | Obligatorio, máx. 50 |
| `password` | string | Obligatorio |
| `dispositivo` | string | Obligatorio, máx. 100. Nombre del teléfono; identifica el token |

**Respuesta `201`**

```json
{
  "data": {
    "token": "7|Xb3…",
    "tipo": "Bearer",
    "vence_el": "2026-11-15T10:30:00-03:00",
    "usuario": { Usuario },
    "socio": { Socio }
  }
}
```

El token se entrega **una sola vez**: el servidor sólo guarda su hash.

**Errores**

- `401 credenciales_invalidas`: el mismo mensaje y la misma demora si el usuario no existe,
  si la contraseña es incorrecta o si la cuenta está inactiva. Cuando el usuario no existe,
  la contraseña se verifica igual contra un hash señuelo, para que el tiempo de respuesta no
  delate qué cuentas existen.
- `403 solo_socios` y `403 cuenta_inhabilitada`: se informan **sólo con la contraseña
  correcta**.
- `422 validacion`, `429 demasiados_intentos`

### 4.4. `DELETE /sesiones/actual` ✅

Revoca el token con el que se hizo el pedido. Las sesiones de otros dispositivos siguen
abiertas. Respuesta: `204`.

### 4.5. `GET /cuenta` ✅

Datos del socio autenticado. La aplicación lo pide al abrirse con un token guardado: un
`401` indica que hay que volver a ingresar.

**Respuesta `200`** → `{ "data": { "usuario": { Usuario }, "socio": { Socio } } }`

---

## 5. Catálogo

El catálogo es **público**: se consulta sin cuenta. Lo que los endpoints públicos **no**
devuelven es la información de circulación: qué ejemplares concretos hay, cuándo se
devuelven los prestados y la acción de reservar. Esa información sale de los préstamos
de otros socios, y es el equivalente, en una biblioteca, a los precios que una tienda oculta
a los visitantes.

La separación no depende de que el token esté presente: los endpoints públicos responden
igual con token o sin él, y la circulación tiene **endpoints propios**, protegidos.

### 5.1. `GET /catalogo/libros` ✅

Sólo libros activos.

**Parámetros (query)**

| Parámetro | Tipo | Descripción |
|---|---|---|
| `q` | string | Busca en título, autor e ISBN |
| `disciplina` | string | Categoría exacta |
| `editorial` | string | Editorial exacta |
| `disponibles` | `1` | Sólo libros con al menos un ejemplar disponible |
| `novedades` | `1` | Sólo novedades (ver criterio) |
| `destacados` | `1` | Sólo destacados |
| `orden` | string | `titulo` (por defecto), `-titulo`, `fecha_alta`, `-fecha_alta`. El `-` invierte el orden |
| `page`, `por_pagina` | int | Paginado (1.2) |

Un valor de `orden` desconocido es un `422`, no se ignora en silencio. A igual criterio se
desempata por `id_libro`, para que el paginado no repita ni saltee libros.

**Respuesta `200`**: paginado de `LibroPublico`, más:

```json
"criterios": { "novedad_dias": 30 }
```

**Criterio de novedad.** Un libro es novedad si su `fecha_alta` está dentro de los últimos
`novedad_dias` días. El valor lo define la administración en la pantalla de configuración
del sistema web (30 por defecto). Se devuelve en la respuesta para que la aplicación pueda
explicarlo.

**Destacados.** Los marca el personal desde el formulario de libro del sistema web
(columna `libros.destacado`).

### 5.2. `GET /catalogo/libros/{id}` ✅

`LibroPublico` con la descripción completa (`descripcion`).

`404 no_encontrado` si el libro no existe **o está dado de baja**: para el público, un libro
dado de baja no forma parte del catálogo.

### 5.3. `GET /catalogo/disciplinas` y `GET /catalogo/editoriales` ✅

`{ "data": ["Informática", "Matemática"] }`: valores distintos de los libros activos, en orden
alfabético.

### 5.3 bis. `GET /catalogo/libros/{id}/portada` ✅

La imagen de la portada (JPG, PNG o WEBP), con `Cache-Control: public, max-age=86400`. Es la
dirección que trae `portada_url`, que lleva un parámetro `v` que cambia con cada portada nueva:
así la aplicación puede guardarla en caché sin mostrar nunca una versión vieja.

`404` si el libro no existe, está dado de baja o no tiene portada; en ese caso la aplicación
muestra un ícono en su lugar.

Las portadas se guardan en el disco privado del servidor y sólo se sirven por este endpoint:
no hay una carpeta pública desde la que se pueda pedir cualquier archivo. El personal las sube
desde el formulario de libro, que verifica que el archivo sea realmente una imagen y rechaza SVG,
porque es un formato de texto que puede contener código.

### 5.4. `GET /catalogo/libros/{id}/circulacion` 🔒 ✅

```json
{
  "data": {
    "id_libro": 3,
    "total_ejemplares": 5,
    "ejemplares_disponibles": 2,
    "proxima_devolucion": null,
    "ejemplares": [ { "id_ejemplar": 14, "codigo_ejemplar": "INF-003-02" } ]
  }
}
```

- `ejemplares` lista sólo los disponibles: son los que se pueden reservar.
- `proxima_devolucion` es el vencimiento más próximo entre los préstamos activos, y sólo se
  informa si no hay ejemplares disponibles. **Nunca es una fecha pasada**: un préstamo
  vencido no promete una devolución.

### 5.5. `GET /catalogo/circulacion?libros=1,2,3` 🔒 ✅

La misma información sin el detalle de ejemplares, para una página entera del catálogo en un
solo pedido. Admite hasta 50 identificadores. Los que no existen se omiten.

`{ "data": { "1": { …circulación… }, "3": { … } } }`

---

## 6. Préstamos y solicitudes de renovación 🔒

Cada socio accede **sólo a lo suyo**. Las consultas se hacen siempre sobre los préstamos del
socio autenticado, nunca buscando por identificador en la tabla completa. Pedir el
identificador de un préstamo ajeno responde `404`, igual que uno inexistente, y no `403`,
para no confirmar que existe.

### 6.1. `GET /prestamos?estado=activos|historial` ✅

- `activos` (por defecto): préstamos sin devolver, vencidos incluidos.
- `historial`: devueltos, del más reciente al más antiguo.

Paginado de `Prestamo`.

### 6.2. `GET /prestamos/{id}` ✅

`{ "data": Prestamo }` · `404`

### 6.3. `POST /prestamos/{id}/solicitudes-renovacion` ✅

Sin cuerpo. **No renueva**: deja una solicitud pendiente que resuelve el personal desde el
sistema web (corrección de cátedra sobre RF-12).

- `201` → `{ "data": SolicitudRenovacion }`
- `409 regla_negocio` si:
  - ya hay una solicitud pendiente para el préstamo;
  - el préstamo ya fue renovado o venció;
  - el socio está suspendido o sancionado;
  - el socio tiene otros préstamos vencidos;
  - la biblioteca ya rechazó una solicitud de ese préstamo.
- `404`

Las reglas del socio (suspensión, sanción, otros vencidos) son las de RF-12. Las aplica el
servidor, no sólo la aplicación: un pedido directo a la API no las puede saltear. Se vuelven a
verificar al aprobar, porque mientras tanto el socio pudo quedar sancionado. La renovación
directa desde el mostrador conserva la regla del sistema original, que sólo mira el préstamo.

La renovación se pide **una sola vez por préstamo**: un rechazo es definitivo para el socio.
Sin ese límite podría volver a pedirla hasta el vencimiento, y el personal tendría que rechazar
cada pedido. Si las circunstancias cambian, el personal puede renovar el préstamo desde el
mostrador.

### 6.4. `GET /solicitudes-renovacion` ✅

Solicitudes propias con su resolución, de la más reciente a la más antigua. Paginado de
`SolicitudRenovacion`.

---

## 7. Reservas 🔒

### 7.1. `GET /reservas?estado=pendientes|historial` ✅

- `pendientes` (por defecto): reservas en estado `pendiente`, vencidas incluidas.
- `historial`: ejecutadas y canceladas.

Paginado de `Reserva`.

### 7.2. `GET /reservas/{id}` ✅

`{ "data": Reserva }` · `404` si no existe o es de otro socio.

### 7.3. `POST /reservas` ✅

| Campo | Tipo | Reglas |
|---|---|---|
| `id_ejemplar` | int | Obligatorio, existente |
| `fecha_inicio` | date | Obligatorio, `AAAA-MM-DD`, a partir de mañana. Fecha en que se retira |

`fecha_fin` la calcula el servidor. Dentro de una transacción que bloquea al socio y al
ejemplar, se vuelve a verificar todo:

- que el ejemplar siga disponible,
- el límite de 3 libros,
- la regla de un ejemplar por libro,
- que el socio no tenga préstamos vencidos, sanciones ni suspensión.

- `201` → `{ "data": Reserva }`
- `409 regla_negocio` con los `motivos`. En particular, si el ejemplar se ocupó entre que el
  socio lo vio y confirmó, la aplicación vuelve a cargar la circulación del libro.
- `422 validacion`

**Pulsaciones repetidas.** Un segundo envío de la misma reserva no crea otra: la regla de un
ejemplar por libro lo rechaza con `409`. La aplicación, además, bloquea el botón mientras el
pedido está en curso.

**Disponibilidad del ejemplar.** Al confirmar la reserva el ejemplar pasa a `reservado` y
deja de ofrecerse en el catálogo. Vuelve a `disponible` si se cancela. Al retirarlo en el
mostrador, la reserva se convierte en préstamo y el ejemplar pasa a `prestado`.

### 7.4. `POST /reservas/{id}/cancelacion` ✅

| Campo | Tipo | Reglas |
|---|---|---|
| `motivo` | string | Opcional, máx. 500 |

Sólo reservas propias en estado `pendiente`.

`200` → `{ "data": Reserva }` · `409 regla_negocio` si ya no está pendiente · `404`

---

## 8. Recursos

### Usuario ✅

| Campo | Tipo | |
|---|---|---|
| `id_usuario` | int | |
| `nombre_usuario` | string | |
| `rol` | string | Siempre `socio` en esta API |
| `id_socio` | int | |
| `fecha_creacion` | datetime | |

Nunca incluye el hash de la contraseña.

### Socio ✅

| Campo | Tipo | |
|---|---|---|
| `id_socio`, `apellido`, `nombres`, `dni` | | |
| `domicilio`, `localidad`, `provincia`, `telefono`, `correo` | string | |
| `tipo` | string | `alumno` o `profesor` |
| `carreras_o_materias` | string \| null | |
| `fecha_alta` | datetime | |
| `estado_cuenta.sancionado` | bool | Sanción vigente |
| `estado_cuenta.sanciones_acumuladas` | int | Contador guardado |
| `estado_cuenta.sanciones_vigentes` | int | Las que cuentan hoy: 0 si una suspensión ya se cumplió |
| `estado_cuenta.sanciones_para_suspender` | int | Tope que dispara la suspensión (3) |
| `estado_cuenta.suspendido_hasta` | datetime \| null | Sólo si la suspensión está vigente |
| `estado_cuenta.dias_de_suspension_restantes` | int | |

No incluye las imágenes del DNI: la aplicación no las usa y son el dato más sensible de la ficha.

### LibroPublico ✅

`id_libro`, `titulo`, `autor`, `isbn`, `edicion`, `editorial`, `disciplina`, `fecha_alta`,
`descripcion_breve` (string | null), `portada_url` (string | null), `es_novedad` (bool),
`destacado` (bool) y `disponible` (bool: al menos un ejemplar disponible). En el detalle se
agrega `descripcion`.

### Prestamo ✅

`id_prestamo`, `id_socio`, `id_ejemplar`, `id_reserva` (null si no vino de una reserva),
`tipo` (`normal` | `sala`), `fecha_retiro`, `fecha_vencimiento`, `fecha_devolucion` (null si
no se devolvió), `observacion_devolucion`, `renovado` (bool), `estado`, `vencido` (bool) y
`dias_retraso` (int, en días hábiles), los dos calculados en el servidor, `libro`
(LibroResumen), `ejemplar` (EjemplarResumen) y `solicitud_renovacion`, la última
solicitud, resuelta o no, o null.

### LibroResumen y EjemplarResumen ✅

El libro y el ejemplar dentro de un préstamo o una reserva. LibroResumen: `id_libro`,
`titulo`, `autor`, `isbn`, `edicion`, `editorial`, `disciplina` y `fecha_alta`, sin
descripción, portada ni disponibilidad. EjemplarResumen: `id_ejemplar`, `id_libro`,
`codigo_ejemplar` y `estado`.

### SolicitudRenovacion ✅

`id_solicitud`, `id_prestamo`, `id_socio`, `fecha_solicitud`, `estado` (`pendiente` |
`aprobada` | `rechazada`), `fecha_resolucion` y `motivo_resolucion` (null mientras está
pendiente). No informa quién del personal la resolvió.

### Reserva ✅

`id_reserva`, `id_socio`, `id_ejemplar`, `fecha_inicio` y `fecha_fin` (`AAAA-MM-DD`, sin
hora), `estado` (`pendiente` | `ejecutada` | `cancelada`), `vencida` (bool: pendiente y con
el día de retiro, `fecha_inicio`, ya pasado), `fecha_retiro`, `fecha_cancelacion`,
`motivo_cancelacion`, `fecha_creacion`, `libro` (LibroResumen) y `ejemplar`
(EjemplarResumen).

---

## 9. Decisiones

| Decisión | Alternativa descartada | Motivo |
|---|---|---|
| Tokens de Sanctum | Sesión con cookies | Una aplicación nativa no maneja cookies de sesión ni CSRF como un navegador; el token se guarda en el almacenamiento seguro del dispositivo |
| La API sólo acepta tokens (`sanctum.guard = []`) | Aceptar también la sesión web | Las dos superficies quedan aisladas: una cookie robada no opera la API |
| Un token por dispositivo, con vencimiento | Tokens sin vencimiento | Un token perdido deja de servir solo, y reingresar no acumula tokens |
| Registro con DNI + correo | Sólo DNI | El DNI no es secreto: permitiría tomar la cuenta de otro socio |
| Mismo mensaje para todo rechazo de registro o ingreso | Mensajes específicos | No permite averiguar qué DNI son socios ni qué usuarios existen |
| 404 para recursos ajenos | 403 | No confirma que el recurso existe |
| 409 para reglas de negocio, 422 para formato | 422 para ambos | La aplicación los muestra distinto: junto al campo o como aviso |
| Circulación en endpoints protegidos propios | Campos que aparecen u ocultan según el token | Lo público y lo protegido quedan diferenciados en la ruta; es imposible filtrar un dato por olvidar una condición |
| Prefijo `/api/v1` | `/api` | Permite cambiar el contrato en la Etapa 3 sin romper versiones instaladas de la aplicación |
