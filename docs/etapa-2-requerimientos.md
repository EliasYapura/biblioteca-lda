# Etapa 2 — Aplicación móvil con Flutter

Documento de requerimientos, arquitectura y casos de uso.

Proyecto integrador · Laboratorio de Desarrollo de Aplicaciones · Ingeniería en Sistemas
UNPA — Unidad Académica Caleta Olivia

---

## 1. Propósito y alcance

### 1.1. Propósito

Desarrollar una aplicación móvil en Flutter orientada al **socio** de la biblioteca, que le permita
consultar el catálogo, gestionar sus reservas y préstamos, y conocer el estado de su cuenta desde su
teléfono, sin tener que acercarse al mostrador ni usar el portal web.

### 1.2. Alcance de esta etapa

Entra en el alcance:

- Diseño e implementación de la aplicación móvil completa, con todas sus pantallas y su navegación.
- Las 16 funcionalidades detalladas en la sección 3, de las cuales 9 no existen en el sistema actual.
- Definición de la arquitectura de la aplicación y de su capa de datos.
- Datos ficticios locales que replican el esquema del backend.

Queda fuera del alcance, por corresponder a la Etapa 3:

- Refactorización del backend como API REST.
- Autenticación real contra el servidor (tokens, Sanctum).
- Integración efectiva de la aplicación con el backend Laravel.

> **Actualización — consigna de cátedra de la Etapa 2.** El enunciado oficial de la etapa
> exige la integración con Laravel **en esta etapa**: la aplicación tiene que operar sobre el
> backend mediante peticiones HTTP asincrónicas y JSON, y los datos locales de prueba no
> reemplazan esa integración en la entrega final. Los tres puntos anteriores pasan, por lo
> tanto, al alcance de la Etapa 2. El contrato de la API está en
> [api-contrato.md](api-contrato.md). La implementación local de los repositorios se conserva
> para las pruebas automatizadas, que no dependen de un servidor.
>
> El enunciado está escrito para una tienda. Se descartan el carrito, los precios, los pagos y
> la consulta de compras, que no tienen equivalente en una biblioteca, y se adaptan sus reglas
> de seguridad y consistencia a las reservas (ver el contrato, secciones 5 y 7).

Queda fuera del alcance por depender de un servidor que avise a la aplicación:

- Notificaciones push.
- Alertas de disponibilidad de ejemplar.

### 1.3. Usuario de la aplicación

La aplicación es **exclusivamente para el rol Socio**. La gestión de la biblioteca —altas de socios y
libros, registro de préstamos y devoluciones, informes, administración de usuarios— permanece en la
aplicación web Laravel, que es la herramienta del personal.

Esta decisión sigue lo que hace el mercado: los proveedores de software bibliotecario separan la
aplicación del usuario (BiblioApps, BLUEcloud Mobile2) de la herramienta del personal (MobileStaff).

La restricción está implementada, no sólo enunciada: una cuenta de operador o administrador que
ingrese con credenciales válidas igual queda afuera, y la aplicación le indica que la gestión se hace
desde el sistema web. Los datos de demostración incluyen una cuenta de personal para poder mostrarlo.

---

## 2. Reglas comunes de cátedra aplicables

Estas reglas rigen todas las etapas del proyecto y se mantienen vigentes en esta:

- Repositorio de control de versiones, con commits descriptivos.
- Versión inalterada del sistema original disponible (carpeta `legacy/`, que no se modifica).
- Sin contraseñas, tokens ni credenciales en el repositorio.
- Instalación, configuración y ejecución documentadas en el README.
- Prácticas de desarrollo seguro de forma transversal.
- Datos ficticios para las demostraciones.
- Cada etapa debe presentarse, demostrarse y justificarse: no basta con entregar una aplicación
  funcional, hay que explicar las decisiones de arquitectura, implementación, prueba y seguridad.

---

## 3. Requerimientos funcionales

### 3.1. Acceso

| ID | Requerimiento | Estado |
|---|---|---|
| RF-01 | El visitante puede **registrarse** para obtener una cuenta de acceso | Nuevo |
| RF-02 | El socio puede **ingresar** a la aplicación con sus credenciales | Existe en web |

**RF-01 — Registro.** Hoy las cuentas las crea el Administrador desde el módulo Usuarios, vinculando
un socio activo que todavía no tenga acceso. El registro desde la aplicación **verifica contra un
socio ya existente**: la persona ingresa su DNI, la aplicación comprueba que corresponda a un socio
activo sin cuenta asociada, y recién entonces le permite definir su usuario y contraseña.

Que el registro cree el socio completo, con las imágenes del DNI cargadas desde el teléfono, es
técnicamente posible, pero implica un circuito entero: la carga de las fotos en la aplicación, un
endpoint que reciba y valide los archivos, su guardado en almacenamiento privado, un estado de "socio
pendiente de aprobación" en el modelo de datos, una bandeja en el sistema web para que el personal
revise y apruebe o rechace, y el aviso del resultado al socio. Además, una foto del DNI no prueba la
identidad por sí sola: validarla de forma automática requiere un servicio externo de validación de
identidad, y sin él alguien del personal tiene que revisarla y confirmar que la persona es alumno o
profesor. Por el tiempo disponible se priorizó la integración con Laravel que exige la consigna, y el
registro se resolvió con una verificación contra la ficha de un socio ya dado de alta en la
biblioteca. La preinscripción desde la aplicación queda como mejora futura.

Reglas del registro:

- El socio se identifica con **dos datos de su ficha: el DNI y el correo** que dejó en la biblioteca.
  El DNI solo no alcanza porque no es secreto: con él, cualquiera podría crear la cuenta de un socio
  que todavía no la tiene y ver sus préstamos y su ficha. El correo se compara sin distinguir
  mayúsculas.
- Todo rechazo usa el mismo mensaje genérico —DNI inexistente, correo que no coincide, socio dado de
  baja o con cuenta—, para no revelar quién es socio ni quién ya tiene cuenta.
- El servidor repite la verificación al crear la cuenta: el primer paso no deja nada guardado.
- La contraseña exige mínimo 6 caracteres y el usuario sólo minúsculas, números, punto y guiones,
  igual que el alta de usuarios del sistema web.
- Nunca se informa el nombre del socio antes de completar el registro.

### 3.2. Catálogo

| ID | Requerimiento | Estado |
|---|---|---|
| RF-03 | El socio puede **ver el catálogo** de libros de la biblioteca | Existe parcial |
| RF-04 | El socio puede **buscar y filtrar** el catálogo | Nuevo |
| RF-05 | El socio puede ver el **detalle de un libro con su disponibilidad** | Existe parcial |
| RF-06 | El socio puede ver las **novedades** o últimos libros ingresados | Nuevo |

**RF-04 — Búsqueda y filtros.** Búsqueda por título, autor e ISBN. Filtros por disciplina, por
editorial y por disponibilidad (solo libros con al menos un ejemplar libre). Hoy el socio solo puede
buscar libros dentro del formulario de alta de reserva, no como función propia.

**RF-05 — Disponibilidad detallada.** El detalle muestra cuántos ejemplares tiene el libro, cuántos
están disponibles, y si no hay ninguno libre, la fecha en que se devuelve el próximo. Los datos ya
existen en el sistema (ejemplares y sus préstamos activos); hoy no se le muestran al socio.

Tomado de la Universidad de Oviedo, cuyo catálogo informa cuántos ejemplares hay, si están disponibles
y cuándo deben devolverse.

> **Actualización — consigna de cátedra, punto 1.** El enunciado oficial pide que el catálogo se
> pueda explorar **sin iniciar sesión**. Con eso, el catálogo queda así:
>
> - **Público:** listado y detalle, búsqueda, filtros por disciplina, editorial y disponibilidad,
>   **novedades**, **destacados**, **orden** por título o por fecha de ingreso en los dos sentidos,
>   y **paginado**. Cambiar un filtro o el orden vuelve a la primera página.
> - **Sólo para socios:** la circulación, que el visitante no ve y la API no le devuelve. Son los
>   ejemplares concretos, cuántos están libres y la fecha de la próxima devolución. Es el
>   equivalente a los precios que una tienda oculta a los visitantes: se calcula a partir de los
>   préstamos de otros socios. El visitante ve sólo si hay algún ejemplar disponible y la
>   invitación a ingresar para reservar.
> - **Novedad (RF-06):** un libro es novedad durante los días posteriores a su alta que fija la
>   administración (30 por defecto, en la pantalla de configuración del sistema web). Antes eran
>   "los cinco últimos", que no es un criterio: con cinco libros por año, una novedad podía tener
>   meses.
> - **Destacados:** los marca el personal desde el formulario de libro.
> - **Portada y descripción:** campos nuevos y opcionales del libro, que se cargan desde el
>   sistema web. Sin portada, la aplicación muestra un ícono.
>
> La división entre lo público y lo protegido se repite en la aplicación con dos contratos,
> `CatalogoRepositorio` y `CirculacionRepositorio`. Los endpoints están en
> [api-contrato.md](api-contrato.md), sección 5.

### 3.3. Reservas

| ID | Requerimiento | Estado |
|---|---|---|
| RF-07 | El socio puede **reservar un ejemplar** de un libro | Existe |
| RF-08 | El socio puede **ver el estado de sus reservas** | Existe |
| RF-09 | El socio puede **cancelar su propia reserva** | Nuevo |
| RF-10 | El socio ve el **plazo restante para retirar** una reserva pendiente | Nuevo |

**RF-09 — Cancelación por el socio.** Hoy el socio ve sus reservas canceladas pero no puede
cancelarlas: la operación es exclusiva de Operador y Administrador. La aplicación lo habilita,
registrando el motivo, como ya lo hace la cancelación desde el mostrador. El portal web del socio
ofrece la misma cancelación: es un derecho del socio, no de un canal, y ambos usan el mismo servicio
del servidor. El motivo es opcional para el socio; si no lo indica, queda registrado desde dónde
canceló.

> El portal web muestra además el mismo estado de cuenta que la aplicación —sanciones acumuladas,
> suspensión con su fecha de fin y préstamos vencidos—, calculado en un único lugar del servidor
> (`App\Support\EstadoCuentaSocio`), para que los dos canales digan lo mismo sobre la misma cuenta.

**RF-10 — Plazo de retiro.** Al revisar el backend se confirmó cómo funcionan las dos fechas de la
tabla `reservas`: `fecha_inicio` es el día en que el socio se compromete a pasar a retirar el
ejemplar, y `fecha_fin` es la fecha en que vencería el préstamo si lo retira, calculada como 7 días
hábiles desde el retiro. La cuenta regresiva se lleva entonces contra `fecha_inicio`, y la aplicación
informa además qué vencimiento tendría el préstamo.

Tomado de la ULPGC, que avisa una sola vez y concede dos días para retirar el ejemplar reservado.

### 3.4. Préstamos

| ID | Requerimiento | Estado |
|---|---|---|
| RF-11 | El socio puede ver sus **préstamos activos y su historial** | Existe |
| RF-12 | El socio puede **renovar un préstamo** desde la aplicación | Nuevo |
| RF-13 | El socio recibe un **aviso de préstamo por vencer** en su dispositivo | Nuevo |

**RF-12 — Renovación por el socio, sujeta a aprobación.** Hoy la renovación es exclusiva de Operador
y Administrador; la vista del portal web le indica al socio expresamente que se acerque a la
biblioteca. La aplicación le permite **pedirla**, respetando las reglas vigentes sin modificarlas:

- Un préstamo se renueva **una sola vez**.
- La fecha de renovación debe ser menor o igual a la fecha de fin del préstamo.
- El socio no puede renovar si tiene préstamos vencidos, está sancionado o suspendido.
- La nueva fecha de vencimiento se calcula en **7 días hábiles**, de lunes a viernes, hasta las 18:00.

> **Corrección de cátedra.** En la primera versión el socio renovaba y el préstamo se extendía al
> instante. El docente indicó que la renovación pedida desde la aplicación no debe aplicarse sola,
> sino avisarle al operador o administrador y quedar a la espera de su aprobación.
>
> El pedido queda registrado como una **solicitud de renovación** en estado pendiente. El personal la
> ve en una bandeja del sistema web, con un contador en el menú lateral que indica cuántas esperan
> respuesta, y la aprueba o la rechaza indicando el motivo. Recién al aprobarla se ejecuta la
> renovación real, con la misma operación que usa el mostrador.
>
> Cuatro decisiones que conviene poder justificar:
>
> - **El plazo se cuenta desde la aprobación**, no desde la solicitud: los 7 días hábiles empiezan a
>   correr cuando la biblioteca efectivamente concede la renovación.
> - **Las reglas se revalidan al aprobar.** Entre el pedido y la respuesta el préstamo pudo vencer,
>   devolverse o renovarse desde el mostrador, así que la verificación que decide es la última.
> - **El operador conserva la renovación directa** desde la pantalla del préstamo. La aprobación es
>   el camino del socio, no un trámite que se le agrega al personal.
> - **Se pide una sola vez por préstamo.** Si la biblioteca la rechaza, el socio no puede volver a
>   pedirla: de lo contrario podría insistir hasta el vencimiento y el personal tendría que rechazar
>   cada pedido. El socio ve el motivo del rechazo y la indicación de consultar en la biblioteca; si
>   algo cambia, el personal puede renovar desde el mostrador.
>
> El aviso al personal es la bandeja con su contador, no una notificación empujada al dispositivo:
> para eso haría falta que el servidor avise a la aplicación, infraestructura que el sistema no
> tiene.

**RF-13 — Aviso de vencimiento.** Notificación **local**, programada en el dispositivo a partir de las
fechas de vencimiento que la aplicación ya conoce. No requiere servidor ni notificaciones push, que
quedan fuera de alcance.

Se programan dos avisos por préstamo, dos días antes del vencimiento y el mismo día, siempre a las
9 de la mañana. Están apagados por omisión: la aplicación no pide el permiso de notificaciones hasta
que el socio los activa desde su perfil, y si lo rechaza se le explica que tiene que habilitarlo
desde los ajustes del sistema. Cada vez que cambian los préstamos —por una renovación, una
devolución o un cierre de sesión— los avisos se recalculan por completo, de modo que nunca quede
programado uno que ya no corresponde.

La decisión de qué avisar y cuándo está separada del envío al dispositivo, lo que permite probarla
sin un teléfono.

Tomado de la app Library Mobile de las Bibliotecas UNED, que notifica los préstamos a punto de vencer,
y de los avisos de vencimiento de Koha.

### 3.5. Cuenta del socio

| ID | Requerimiento | Estado |
|---|---|---|
| RF-14 | El socio ve un **panel de inicio con el estado consolidado** de su cuenta | Nuevo |
| RF-15 | El socio puede ver su **carnet digital** como código escaneable | Nuevo |
| RF-16 | El socio puede alternar entre **tema claro y oscuro** | Nuevo |

**RF-14 — Panel de inicio.** Una sola pantalla que reúne: cupo de préstamos usado (por ejemplo 2 de
3), estado de sanción, próximo vencimiento, reservas pendientes de retiro y novedades del catálogo.
Hoy esa información está repartida entre perfil, préstamos y reservas.

Tomado de la "Shelf" de Libby, que concentra préstamos, reservas, plazos y avisos en un solo lugar.

**RF-15 — Carnet digital.** Un código QR en pantalla con el número de socio, para identificarse en el
mostrador. No usa la cámara ni requiere permisos, y funciona sin conexión.

Tomado de BiblioApps y BLUEcloud Mobile2, que ofrecen el carnet de la biblioteca como código
escaneable. Se evaluó la funcionalidad inversa —que la aplicación escanee códigos de libros— y se
descartó: en el mercado esa función pertenece a las herramientas del personal, no a la aplicación del
socio; el catálogo de demostración no tiene ISBN reales; no existen etiquetas físicas de código de
ejemplar; y su costo real está en la configuración de permisos de cámara por plataforma y en la
necesidad de un dispositivo físico para demostrarla.

### 3.6. Perfil

| ID | Requerimiento | Estado |
|---|---|---|
| RF-17 | El socio puede ver su **perfil y su estado de sanción** | Existe |

> El perfil muestra nombre, DNI, tipo de socio, estado y, si está sancionado, la indicación de que no
> puede pedir ni reservar hasta que la biblioteca levante la sanción.

> **Corrección de cátedra: sanciones acumulativas con suspensión temporal.**
>
> En la primera versión una sanción era un booleano que duraba indefinidamente hasta que un operador
> la levantaba. El docente indicó que las sanciones deben **acumularse** y que al llegar a tres la
> cuenta quede **anulada por un tiempo determinado, no permanente**, definido por la administración.
>
> El modelo pasó a tener un contador de sanciones vigentes y una fecha de fin de suspensión. Al
> aplicarse la tercera sanción, la cuenta queda suspendida por la cantidad de días que la
> administración configura desde el sistema web. Cumplido el plazo la suspensión termina sola y el
> contador vuelve a cero: el socio arranca de nuevo y necesita volver a acumular tres.
>
> Cuatro decisiones de diseño:
>
> - **Durante la suspensión el socio puede entrar pero no operar.** No puede pedir, reservar ni
>   renovar, y la aplicación le muestra hasta cuándo. Se descartó bloquearle el acceso porque sigue
>   teniendo libros que devolver: si no puede entrar, no ve sus vencimientos ni entiende qué pasó.
> - **La duración la define la administración**, en una pantalla de configuración propia del rol
>   Administrador, entre 1 y 365 días. El tope existe para que la suspensión siga siendo temporal:
>   para apartar a alguien de forma definitiva está la baja.
> - **Levantar una sanción la descuenta del contador** y, si con eso el socio baja del tope, libera
>   la suspensión. Es la salida para una sanción aplicada por error. La alternativa —que levantarla
>   desbloquee al socio pero la falta siga contando— dejaría sin remedio una suspensión mal
>   disparada.
> - **La suspensión queda auditada**, con la fecha hasta la que rige y el momento en que se cumplió,
>   en la misma tabla que las sanciones.
>
> El cambio de duración se aplica a las suspensiones que se generen después: las que están en curso
> conservan su fecha de fin, porque ya le fueron comunicadas al socio.

---

## 4. Requerimientos no funcionales

| ID | Requerimiento |
|---|---|
| RNF-01 | Plataforma objetivo: Android. El código no debe tener dependencias que impidan compilar para iOS |
| RNF-02 | Interfaz íntegramente en español, con fechas en formato `dd/mm/aaaa` y locale `es_AR` |
| RNF-03 | Sin conexión la aplicación no se rompe: avisa que no puede llegar al servidor y ofrece reintentar, y conserva la sesión para recuperarla con red. *(Actualizado: la versión inicial operaba sobre datos locales y funcionaba sin conexión; con la integración adelantada a esta etapa, los datos vienen del servidor.)* |
| RNF-04 | Toda validación mostrada al usuario es **informativa**: la autoridad sobre las reglas de negocio es el servidor. La aplicación nunca es la única barrera |
| RNF-05 | Las contraseñas no se registran en logs, no se almacenan en texto plano ni se muestran en pantalla |
| RNF-06 | Los datos de demostración son ficticios, igual que en la Etapa 1 |
| RNF-07 | Sin credenciales, tokens ni claves en el repositorio |
| RNF-08 | Áreas táctiles de 48 dp como mínimo y contraste suficiente en ambos temas |
| RNF-09 | Los listados se paginan o cargan por tramos; no se traen colecciones completas de una vez |
| RNF-10 | Las versiones de las dependencias se fijan en `pubspec.yaml` y se versiona `pubspec.lock` |

---

## 5. Arquitectura

### 5.1. Enfoque

Arquitectura en capas con organización **por funcionalidad** (*feature-first*). Cada funcionalidad
agrupa sus pantallas, su estado y su acceso a datos, y las capas transversales quedan en `core/`.

```
mobile/lib/
├── main.dart
├── core/
│   ├── router/              Rutas y guardas de navegación
│   ├── theme/               Tema claro y oscuro, tipografía, colores
│   ├── reglas/              Reglas de negocio replicadas (días hábiles, cupo, renovación)
│   └── widgets/             Componentes compartidos
├── datos/
│   ├── modelos/             Modelos espejo del esquema del backend
│   └── repositorios/        Interfaces + implementación local
└── funcionalidades/
    ├── acceso/              Registro, ingreso
    ├── catalogo/            Listado, búsqueda, detalle, novedades
    ├── reservas/            Alta, listado, cancelación
    ├── prestamos/           Listado, renovación, avisos
    └── cuenta/              Panel de inicio, perfil, carnet
```

### 5.2. Capas

| Capa | Responsabilidad | Qué no hace |
|---|---|---|
| **Presentación** | Pantallas y widgets. Muestra estado y despacha acciones | No contiene reglas de negocio ni accede a datos |
| **Estado** | Providers de Riverpod. Orquesta casos de uso y expone estado a la interfaz | No construye interfaz |
| **Dominio** | Modelos y reglas de negocio | No conoce de dónde vienen los datos |
| **Datos** | Repositorios. Obtiene y persiste información | No decide reglas de negocio |

### 5.3. La capa de datos y la Etapa 3

Esta es la decisión arquitectónica central de la etapa, porque el backend todavía no expone una API.

Cada repositorio se define como una **interfaz abstracta** en la capa de dominio, con una
implementación local en esta etapa:

```
LibroRepositorio          (interfaz)
├── LibroRepositorioLocal     ← Etapa 2: datos ficticios en el dispositivo
└── LibroRepositorioApi       ← Etapa 3: consume la API REST
```

La interfaz es el contrato. Las pantallas y los providers dependen de la interfaz, nunca de la
implementación, y la implementación concreta se inyecta en un único punto de la aplicación. En la
Etapa 3 se agrega la implementación que consume la API y se cambia esa inyección: no se reescribe
ninguna pantalla.

Los **modelos de la aplicación se diseñan como espejo de las tablas del backend** —mismos campos,
mismos nombres, mismos tipos— para que el paso a la API sea un cambio de origen de datos y no un
cambio de modelo.

### 5.4. Qué se va a consumir

En esta etapa, la aplicación consume **datos ficticios locales** que replican el esquema del backend
Laravel: socios, libros, ejemplares, préstamos y reservas, con las mismas relaciones y restricciones.

| Entidad | Origen en Etapa 2 | Origen en Etapa 3 |
|---|---|---|
| Socio | Datos locales | `GET /api/mi-cuenta/perfil` |
| Libro y Ejemplar | Datos locales | `GET /api/libros`, `GET /api/libros/{id}` |
| Préstamo | Datos locales | `GET /api/mi-cuenta/prestamos` |
| Reserva | Datos locales | `GET`/`POST`/`DELETE` sobre reservas |
| Sesión | Simulada en el dispositivo | Autenticación por token |

El detalle de los endpoints se define en la Etapa 3. Lo que esta etapa fija es el **contrato de los
repositorios**, que es lo que la aplicación necesita para funcionar y lo que la API tendrá que
satisfacer.

> **Actualización.** Con la integración adelantada a esta etapa (ver 1.2), la columna "Etapa 3"
> de la tabla anterior pasa a ser la de esta etapa, con las rutas definitivas bajo `/api/v1`:
>
> | Entidad | Endpoint |
> |---|---|
> | Sesión | `POST /sesiones`, `DELETE /sesiones/actual`, `POST /registro` |
> | Socio | `GET /cuenta` |
> | Libro y Ejemplar | `GET /catalogo/libros`, `GET /catalogo/libros/{id}`, `GET /catalogo/libros/{id}/circulacion` |
> | Préstamo | `GET /prestamos`, `POST /prestamos/{id}/solicitudes-renovacion` |
> | Reserva | `GET /reservas`, `POST /reservas`, `POST /reservas/{id}/cancelacion` |
>
> El detalle de cada uno está en [api-contrato.md](api-contrato.md).

### 5.5. Reglas de negocio replicadas

La aplicación necesita conocer algunas reglas para habilitar o deshabilitar acciones y para mostrar
estado coherente: el cupo de 3 préstamos simultáneos, el cálculo de 7 días hábiles, la renovación
única, y el impedimento por sanción o por préstamos vencidos.

Esas reglas se concentran en `core/reglas/`, aisladas del resto, por dos motivos:

1. **Son validación de conveniencia, no de seguridad.** Sirven para no ofrecerle al socio una acción
   que va a fallar. La validación que decide es la del servidor (RNF-04).
2. **Quedan identificadas como duplicación deliberada.** En la Etapa 3, cuando el backend valide cada
   operación, está explícito qué lógica de la aplicación pasa a ser solo presentación.

### 5.6. Navegación

Rutas declarativas con `go_router`, y una **guarda de sesión**: sin sesión activa, cualquier ruta
redirige al ingreso. Las rutas públicas son únicamente el ingreso y el registro.

### 5.7. Diagrama de capas

```
┌─────────────────────────────────────────────┐
│  Pantallas y widgets        (presentación)  │
└───────────────────┬─────────────────────────┘
                    │ observa estado / despacha acciones
┌───────────────────▼─────────────────────────┐
│  Providers Riverpod               (estado)  │
└───────────────────┬─────────────────────────┘
                    │ usa
┌───────────────────▼─────────────────────────┐
│  Modelos + reglas de negocio    (dominio)   │
│  Interfaces de repositorio                  │
└───────────────────┬─────────────────────────┘
                    │ implementada por
┌───────────────────▼─────────────────────────┐
│  Repositorio local (Etapa 2)      (datos)   │
│  Repositorio API   (Etapa 3)                │
└─────────────────────────────────────────────┘
```

---

## 6. Librerías

Entorno verificado: **Flutter 3.47.2 stable · Dart 3.13.2**. Versiones consultadas en pub.dev al
2026-11-05.

### 6.1. Interfaz y componentes

| Librería | Versión | Uso |
|---|---|---|
| Material 3 | integrada | Base del tema. Flutter 3.47 incluye Material 3 Expressive |
| `shadcn_ui` | 0.57.4 | Componentes del sistema de diseño shadcn. Requiere Flutter ≥ 3.41 |
| `animations` | 3.0.0 | Paquete oficial. Transiciones de eje compartido y *container transform* |
| `skeletonizer` | 3.0.0 | Esqueletos de carga en los listados |
| `lucide_icons_flutter` | 3.1.25 | Iconografía |

Tres ajustes respecto de la selección inicial, surgidos al implementar:

- **`lucide_icons_flutter` queda en la rama 3.x, no en la 4.0.2.** `shadcn_ui` 0.57.4 la declara
  como `^3.0.0`, así que fijar la 4 hace fallar la resolución de dependencias. Se usa la versión que
  trae la librería de componentes.
- **Se descartó `google_fonts`.** Descarga la tipografía en tiempo de ejecución, lo que contradice
  el RNF-03: la aplicación tiene que verse igual sin conexión. Se usa la tipografía que `shadcn_ui`
  trae por defecto, que ya es distintiva.
- **Se descartó `cached_network_image`.** Estaba prevista para las portadas, pero el catálogo no
  tiene imágenes y agregarlas habría significado inventar datos que el sistema no administra. Una
  dependencia que no se usa es ruido en la entrega, así que se quitó.

Se eligió `shadcn_ui` sobre `forui` y `getwidget` por ser la más activamente mantenida de las tres y
por ofrecer un aspecto que no se confunde con el de una aplicación Flutter sin personalizar, que es lo
que pide la consigna respecto de usar componentes novedosos. Se usa **una sola** librería de
componentes para no mezclar estilos.

### 6.2. Estructura de la aplicación

| Librería | Versión | Uso |
|---|---|---|
| `go_router` | 18.1.3 | Rutas declarativas y guardas de navegación |
| `flutter_riverpod` | 3.4.3 | Gestión de estado |
| `intl` | 0.20.3 | Fechas con locale `es_AR` |
| `shared_preferences` | 2.5.6 | Preferencias locales: tema y sesión |

Se eligió `flutter_riverpod` sobre `flutter_bloc` por mantenimiento: Bloc no publica versión desde
mayo de 2025.

También se descartó `flutter_form_builder`: `shadcn_ui` trae su propio sistema de formularios
(`ShadForm` con campos que llevan `id` y `validator`), y usar dos sistemas en paralelo habría dejado
formularios con distinto aspecto dentro de la misma aplicación. Los validadores y sus mensajes en
español se escriben a mano, que es además lo que permite reproducir exactamente los mensajes del
backend.

### 6.3. Funcionalidades específicas

| Librería | Versión | Requerimiento |
|---|---|---|
| `pretty_qr_code` | 3.6.0 | RF-15, carnet digital |
| `flutter_local_notifications` | 22.3.3 | RF-13, aviso de vencimiento |
| `timezone` | 0.11.2 | RF-13, programar los avisos en la hora correcta |
| `flutter_timezone` | 5.1.1 | RF-13, zona horaria real del dispositivo |

Se descartaron `qr_flutter` y `barcode_widget`, que son las más recomendadas en los listados pero no
tienen publicación desde 2023.

`flutter_local_notifications` obligó a habilitar *core library desugaring* en Gradle, porque usa
`java.time` y el proyecto admite versiones de Android anteriores a la 26. Los avisos se programan en
modo **inexacto**: para un vencimiento alcanza, y evita pedir el permiso de alarmas exactas, que
Android restringe cada vez más.

### 6.4. Herramientas de desarrollo

| Librería | Versión | Uso |
|---|---|---|
| `flutter_native_splash` | 2.4.8 | Pantalla de carga propia, en reemplazo de la de Flutter |
| `flutter_launcher_icons` | 0.14.4 | Ícono de la aplicación |

Las dos trabajan sobre los PNG de `mobile/assets/`, que se generan con un script propio a partir del
mismo glifo que usa la interfaz. No se usaron imágenes de terceros.

---

## 7. Casos de uso

Formato breve, a modo de guía de implementación.

### CU-01 · Registrarse

**Actor:** Visitante (socio sin cuenta)
**Precondición:** Existe un socio activo con ese DNI y ese correo, sin cuenta asociada

1. El visitante abre la aplicación y elige registrarse.
2. Ingresa su DNI y el correo que registró en la biblioteca.
3. El servidor verifica que correspondan a un socio activo sin cuenta.
4. El visitante define nombre de usuario y contraseña, y la confirma.
5. La aplicación crea la cuenta y lo deja en la pantalla de ingreso.

**Alternativas:** si el DNI no corresponde a un socio activo, el correo no coincide o el socio ya tiene
cuenta, se muestra un mensaje genérico que invita a consultar en la biblioteca, sin revelar cuál de
los casos ocurrió.

### CU-02 · Ingresar

**Actor:** Socio
**Precondición:** Tiene cuenta activa

1. Ingresa usuario y contraseña.
2. La aplicación valida las credenciales y abre el panel de inicio.

**Alternativas:** credenciales inválidas muestran un mensaje genérico, sin distinguir si el error está
en el usuario o en la contraseña. Un socio dado de baja no puede ingresar.

### CU-03 · Buscar un libro en el catálogo

**Actor:** Socio

1. Abre el catálogo.
2. Escribe un término de búsqueda, o aplica filtros por disciplina, editorial o disponibilidad.
3. La aplicación muestra los resultados con su disponibilidad.
4. Selecciona un libro y ve su detalle: datos bibliográficos, cantidad de ejemplares, cuántos están
   disponibles y, si no hay ninguno, cuándo se devuelve el próximo.

### CU-04 · Reservar un ejemplar

**Actor:** Socio
**Precondición:** No está sancionado, no tiene préstamos vencidos, y el libro tiene al menos un
ejemplar disponible

1. Desde el detalle del libro, elige reservar.
2. La aplicación muestra los ejemplares disponibles.
3. El socio selecciona uno y confirma.
4. La aplicación registra la reserva y muestra el plazo de retiro.

**Reglas:** solo se puede reservar un ejemplar por libro. No se puede reservar un ejemplar que el socio
ya tiene prestado.
**Alternativas:** si el socio está sancionado o tiene préstamos vencidos, la acción aparece
deshabilitada con el motivo explicado.

### CU-05 · Cancelar una reserva

**Actor:** Socio
**Precondición:** Tiene una reserva en estado pendiente

1. Abre sus reservas y elige la que quiere cancelar.
2. Indica el motivo.
3. Confirma y la aplicación marca la reserva como cancelada, liberando el ejemplar.

### CU-06 · Renovar un préstamo

**Actor:** Socio
**Precondición:** Tiene un préstamo activo sin renovar y sin préstamos vencidos

1. Abre sus préstamos.
2. Elige renovar uno de los activos.
3. La aplicación muestra la nueva fecha de vencimiento calculada en 7 días hábiles.
4. El socio confirma y la renovación queda registrada.

**Reglas:** una sola renovación por préstamo; la fecha de renovación debe ser menor o igual a la fecha
de fin del préstamo.
**Alternativas:** si el préstamo ya fue renovado, está vencido, o el socio tiene otros vencidos, la
acción aparece deshabilitada con el motivo.

### CU-07 · Consultar el estado de mi cuenta

**Actor:** Socio

1. Al ingresar, el panel de inicio muestra cupo de préstamos usado, estado de sanción, próximo
   vencimiento, reservas pendientes de retiro y novedades del catálogo.
2. Desde ahí puede abrir el detalle de cualquiera de esos puntos.

### CU-08 · Mostrar el carnet digital

**Actor:** Socio

1. Abre su carnet desde el panel de inicio o el perfil.
2. La aplicación muestra sus datos y un código QR con su número de socio, para que lo lean en el
   mostrador.

### CU-09 · Recibir un aviso de vencimiento

**Actor:** Socio (receptor pasivo)
**Precondición:** Tiene un préstamo activo y concedió permiso de notificaciones

1. La aplicación programa un aviso local según la fecha de vencimiento del préstamo.
2. El dispositivo lo muestra en la fecha prevista.
3. Al abrirlo, la aplicación lleva al socio al detalle del préstamo, donde puede renovarlo si
   corresponde.

---

## 8. Trazabilidad

| Requerimiento | Origen | Impacto en el backend |
|---|---|---|
| RF-01 Registro | Consigna de clase | Sí — operación nueva |
| RF-02 Ingreso | Sistema existente | No |
| RF-03 Catálogo | Consigna de clase | No |
| RF-04 Búsqueda y filtros | Consigna de clase | No |
| RF-05 Disponibilidad detallada | Mercado — Universidad de Oviedo | No |
| RF-06 Novedades | Mercado — ULPGC | No |
| RF-07 Reservar | Sistema existente | No |
| RF-08 Ver reservas | Sistema existente | No |
| RF-09 Cancelar reserva | Consigna de clase | Sí — permiso nuevo para el rol Socio |
| RF-10 Plazo de retiro | Mercado — ULPGC | No |
| RF-11 Ver préstamos | Sistema existente | No |
| RF-12 Solicitar renovación | Consigna de clase + corrección de cátedra | Sí — solicitudes, bandeja del personal y aprobación |
| RF-13 Aviso de vencimiento | Mercado — UNED, Koha | No |
| RF-14 Panel de inicio | Mercado — Libby | No |
| RF-15 Carnet digital | Mercado — BiblioApps, SirsiDynix | No |
| RF-16 Tema claro y oscuro | Consigna de clase (componentes novedosos) | No |
| RF-17 Perfil, sanciones y suspensión | Sistema existente + corrección de cátedra | Sí — contador, suspensión y configuración |

Los requerimientos con impacto en el backend son **RF-01, RF-09, RF-12 y RF-17**.

Las dos correcciones de cátedra —RF-12 y RF-17— **ya están implementadas en Laravel**, porque cambian
reglas de negocio y no sólo pantallas: cuatro migraciones, los modelos `Configuracion` y
`SolicitudRenovacion`, el servicio de solicitudes, los impedimentos por suspensión, la bandeja del
personal y la pantalla de configuración, con 27 pruebas nuevas.

Con la integración, **RF-01 y RF-09 también quedaron en Laravel**: el registro de la cuenta con DNI
y correo (`POST /registro`) y la cancelación de la reserva por el propio socio
(`POST /reservas/{id}/cancelacion`, con motivo opcional). Ya no queda ningún requerimiento que
exista sólo en la aplicación.

Al exponer RF-12 por la API apareció una brecha: las reglas del socio para pedir la renovación
(suspensión, sanción y otros préstamos vencidos) las aplicaba la aplicación, pero no el servidor.
Ahora las aplica `SolicitudRenovacionService`, al pedir y al aprobar, y el portal web deja de
ofrecer el botón a quien no puede usarlo.

---

## 9. Observaciones del relevamiento de mercado

Prácticas presentes en otras bibliotecas que **no se implementan** en esta etapa, porque modificarían
reglas de negocio ya presentadas y aprobadas en la Etapa 1. Se dejan documentadas como hallazgos.

| Observación | Dónde se vio | Situación actual |
|---|---|---|
| No se puede renovar un ejemplar que tiene una reserva pendiente | Normativa UNED | Nuestro sistema lo permite. Un socio puede renovar y dejar sin atender a quien reservó |
| Tope de reservas simultáneas por socio | ULPGC (5), UNED Pamplona (2) | Solo limitamos un ejemplar por libro, sin tope global |
| Varias renovaciones por préstamo | Libby (2 a 3 según el sistema) | Permitimos una sola |

La primera es la más relevante: es un hueco real en la interacción entre préstamos y reservas, no una
diferencia de política.

---

## 10. Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| `shadcn_ui` está en versión 0.x y puede romper compatibilidad entre versiones menores | Alto — es la base visual | Fijar la versión exacta en `pubspec.yaml`, versionar `pubspec.lock`, no actualizar sin necesidad |
| Las reglas de negocio quedan duplicadas entre la aplicación y el backend | Medio — riesgo de divergencia | Concentrarlas en `core/reglas/` y documentarlas como validación de conveniencia (RNF-04) |
| El contrato de repositorios podría no encajar con la API que se diseñe en la Etapa 3 | Medio — retrabajo | Modelar los datos como espejo del esquema real del backend, no como conveniencia de la interfaz |
| RF-01, RF-09 y RF-12 dependen de cambios en el backend | Medio | Decidir antes de codificar si se implementan ahora sobre las rutas web o en la Etapa 3 |
| Los permisos de notificación se rechazan o no se conceden | Bajo | La aplicación funciona sin avisos; el estado siempre está visible en el panel de inicio |

---

## 11. Fuentes del relevamiento de mercado

Software bibliotecario:

- BiblioApps, BiblioCommons — https://www.bibliocommons.com/solutions/biblioapps
- BLUEcloud Mobile2, SirsiDynix — https://www.sirsidynix.com/
- MobileStaff, SirsiDynix — https://www.sirsidynix.com/mobilestaff/
- Libby, OverDrive — https://help.libbyapp.com/en-us/6103.htm
- Koha, vista móvil — http://libill.hartford.edu/koha/mobile/features.asp

Bibliotecas universitarias:

- Universidad de Oviedo, Mi Biblioteca — https://uniovi.libguides.com/
- UCLM, Mi biblioteca — https://www.uclm.es/areas/biblioteca/mibiblioteca
- ULPGC, catálogo y préstamo — https://biblioteca.ulpgc.es/catalogo
- UNED, normativa de préstamos — https://www.uned.es/
- UNED Pamplona, servicios — https://unedpamplona.es/biblioteca/servicios/
