# Biblioteca — Aplicación móvil

Aplicación Flutter para el socio de la biblioteca: catálogo, reservas, préstamos y estado
de la cuenta. El catálogo se puede consultar sin cuenta. Los requerimientos, la arquitectura y los casos de uso están en
[`docs/etapa-2-requerimientos.md`](../docs/etapa-2-requerimientos.md).

Se desarrolló en la etapa 2. Desde la etapa 3 usa la misma API, el mismo ingreso por token y
los mismos permisos que la administración web: el contrato está en
[`docs/api-contrato.md`](../docs/api-contrato.md) y la documentación OpenAPI en
[`docs/openapi.yaml`](../docs/openapi.yaml).

## Requisitos

| Herramienta | Versión usada |
|---|---|
| Flutter | 3.47.2 (canal stable) |
| Dart | 3.13.2 |
| Android SDK | 36 |
| JDK | 17 |

## Instalación

```bash
cd mobile
flutter pub get
```

## Ejecución

La aplicación usa la API del backend Laravel. Primero hay que levantar el servidor, que tiene
que escuchar en todas las interfaces para que lo alcance el emulador:

```bash
cd backend
php artisan serve --host=0.0.0.0 --port=8000
```

Y después la aplicación:

```bash
cd mobile
flutter run
```

Las cuentas son las del seeder del backend (`php artisan migrate --seed`): `valeria.acosta`,
`ramiro.dominguez` y `lorena.ibanez` (esta última sancionada), con la contraseña de
`SEED_DEMO_PASSWORD`. Para probar el registro hace falta un socio sin cuenta, que se da de
alta desde el sistema web. Con `admin` u `operador` la aplicación rechaza el ingreso y explica
que es para socios.

### Sin servidor: datos de demostración

Para mostrar la aplicación sin el backend, se puede usar la fuente de datos local, con
datos ficticios en el teléfono:

```bash
flutter run --dart-define=FUENTE_DATOS=local --dart-define=CLAVE_DEMO=laClaveQueElijas
```

**No hay ninguna contraseña guardada en el repositorio**: la de las cuentas locales se pasa en
`CLAVE_DEMO`. Si se omite, la pantalla de ingreso avisa que falta definirla. Igual se puede usar
el registro, porque las cuentas creadas durante la ejecución guardan su clave en memoria.

Los datos locales están en `lib/datos/local/base_local.dart`. Las fechas se calculan a partir
del día en que se ejecuta, para que el escenario siempre tenga sentido.

| Socio | DNI | Cuenta | Para demostrar |
|---|---|---|---|
| Ramírez, Lucía Belén | 41222333 | `lramirez` | Préstamos activos, uno renovable y uno ya renovado, e historial |
| Quiroga, Martín Ezequiel | 29888777 | sin cuenta | El registro: se verifica con este DNI y el correo `martin.quiroga@ejemplo.test` |
| Sosa, Camila | 43111999 | `csosa` | Socio con 1 de 3 sanciones: los impedimentos para pedir y reservar |
| Luna, Diego Alberto | 38555444 | `dluna` | Cuenta suspendida por acumular 3 sanciones: entra y consulta, pero no puede operar, y ve hasta cuándo |
| — | — | `admin` | Que la aplicación es sólo para socios: con la clave correcta, el personal igual queda afuera y se le explica por qué |

## Pruebas

```bash
flutter test
```

Son 225 pruebas, repartidas en dieciséis archivos:

| Archivo | Qué cubre |
|---|---|
| `test/dias_habiles_test.dart` | El cálculo de 7 días hábiles, el vencimiento a las 18:00 y los días de retraso |
| `test/reglas_biblioteca_test.dart` | Límite de 3 préstamos, renovación única, impedimentos de reserva y cancelación |
| `test/suspension_test.dart` | Sanciones acumuladas, suspensión temporal y solicitud de renovación |
| `test/planificador_avisos_test.dart` | Qué avisos de vencimiento corresponden, cuándo y con qué texto |
| `test/sincronizador_avisos_test.dart` | Que los avisos se programen, se cancelen al cerrar sesión y no se dupliquen |
| `test/repositorios_local_test.dart` | La capa de datos: registro, ingreso, catálogo, reservas, renovación y aislamiento entre socios |
| `test/flujo_socio_test.dart` | El recorrido completo por las pantallas, desde el registro hasta la reserva |
| `test/arranque_app_test.dart` | El arranque como visitante: catálogo público, detalle sin circulación y paso al ingreso |
| `test/catalogo_estado_test.dart` | El paginado: carga por tramos, reinicio al cambiar filtros u orden y páginas tardías descartadas |
| `test/json_test.dart` | Las fechas de la API en hora de la biblioteca, sin importar la zona del teléfono |
| `test/cliente_api_test.dart` | El cliente HTTP: encabezados, token y cada error del contrato de la API, incluida la falta de conexión |
| `test/catalogo_api_test.dart` | Los repositorios del catálogo y la circulación sobre la API, contra respuestas con la forma del backend |
| `test/sesion_api_test.dart` | La sesión sobre la API: token guardado, restaurado y revocado, registro con DNI y correo, y la sesión vencida que se cierra sola con un aviso |
| `test/prestamo_api_test.dart` | Los repositorios de préstamos, solicitudes y reservas sobre la API: parámetros, fechas y errores |
| `test/flujo_api_test.dart` | La aplicación completa en modo API contra un servidor simulado: visitante, ingreso, el cambio de cuenta sin datos del socio anterior, el modo oscuro sin sesión, el botón para ver la contraseña, reserva, renovación, sesión revocada, rechazos del servidor y falta de conexión en cada pantalla, al actualizar y al abrir la aplicación |
| `test/trato_neutro_test.dart` | Que los textos de la aplicación estén en forma neutra, como el sistema web ("Registrarse", "La sesión venció"): sin voseo, tuteo ni formas de usted dirigidas al usuario |

Las pruebas no dependen de un servidor ni de un dispositivo. Las de pantallas usan los datos
locales o un servidor simulado (`test/apoyo/servidor_simulado.dart`) que responde con la
forma del backend, e inyectan un almacén en memoria y un servicio de avisos inerte.

### Contra el backend real

`test_integracion/api_real_test.dart` corre los repositorios de la aplicación, sin dobles,
contra el servidor Laravel con los datos de demostración: catálogo, ingreso, circulación,
reserva, cancelación (con el motivo que el servidor registra para la aplicación), pedido de
renovación, cierre de sesión y token revocado. No es parte de `flutter test` porque necesita
el servidor levantado con los datos recién sembrados.

Para no borrar la base de desarrollo, el servidor puede usar una base SQLite aparte, sólo
para la prueba (las variables de entorno tienen prioridad sobre el `.env`):

```bash
cd backend
touch /tmp/integracion.sqlite
export DB_CONNECTION=sqlite DB_DATABASE=/tmp/integracion.sqlite SEED_DEMO_PASSWORD=<una clave de prueba>
php artisan migrate:fresh --seed --force
php artisan serve --port=8123

cd mobile    # en otra terminal
API_REAL_URL=http://127.0.0.1:8123/api/v1 API_REAL_CLAVE=<la misma clave> \
  flutter test test_integracion/api_real_test.dart
```

Sin esas variables, sus pruebas se saltean.

## Recursos generados

El ícono de la aplicación y la pantalla de carga se generan a partir de los PNG de
`assets/`, que dibujan el mismo glifo de biblioteca que usa la pantalla de ingreso.

```bash
dart run flutter_native_splash:create
dart run flutter_launcher_icons
```

La configuración está en `flutter_native_splash.yaml` y `flutter_launcher_icons.yaml`.
Sólo hay que volver a correrlos si se cambian esas imágenes.

## Compilar

```bash
flutter build apk --debug --dart-define=API_URL=http://10.0.2.2:8000/api/v1
```

## Estructura

```
lib/
├── main.dart                 Arranque: preferencias, locale es_AR y restauración de sesión
├── core/
│   ├── formato/              Formato de fechas (es_AR)
│   ├── reglas/               Reglas de negocio replicadas del backend
│   ├── router/               Rutas y guarda de sesión
│   ├── tema/                 Tema claro y oscuro
│   └── widgets/              Componentes compartidos
├── datos/
│   ├── modelos/              Modelos espejo del esquema del backend
│   ├── repositorios/         Interfaces: el contrato que cumplen las dos implementaciones
│   ├── api/                  Implementación sobre la API del backend (cliente HTTP y repositorios)
│   ├── local/                Implementación sobre datos ficticios: pruebas y demostración sin servidor
│   └── proveedores.dart      Punto único de inyección de la capa de datos
└── funcionalidades/
    ├── acceso/               Registro e ingreso
    ├── catalogo/             Listado, búsqueda, detalle y alta de reserva
    ├── cuenta/               Panel de inicio, perfil y carnet
    ├── prestamos/            Listado, historial y renovación
    └── reservas/             Pendientes, historial y cancelación
```

## Notas sobre la capa de datos

Cada repositorio se define como una interfaz con dos implementaciones: una que consume la
API del backend (`lib/datos/api/`) y otra local sobre datos ficticios (`lib/datos/local/`).
Las pantallas dependen de la interfaz, nunca de la implementación, y la decisión de cuál se
usa está únicamente en `lib/datos/proveedores.dart`.

El catálogo se separa en dos contratos, igual que la API: `CatalogoRepositorio` es público
y `CirculacionRepositorio` (qué ejemplares hay y cuándo vuelve el próximo) es sólo para
socios autenticados.

**Fuente de datos.** Todos los repositorios salen de la misma fuente, que se elige en
`fuenteDatosProvider`: la API, por defecto, o los datos locales con
`--dart-define=FUENTE_DATOS=local`. Nunca se mezclan: un libro del servidor se reservaría con
un ejemplar de los datos locales.

### La sesión

Con la API, la sesión es un token de Sanctum por dispositivo:

- Se guarda en el almacén cifrado del sistema (`flutter_secure_storage`, que en Android usa el
  Keystore), nunca en las preferencias en texto plano. La copia de seguridad automática de
  Android está desactivada: el token no tiene que terminar en una copia en la nube.
- Al abrir la aplicación se valida contra el servidor (`GET /cuenta`). Sin conexión se arranca
  como visitante pero el token se conserva, y el catálogo ofrece "Recuperar sesión" para
  retomarla cuando vuelva la red, sin escribir de nuevo la contraseña.
- Si el servidor rechaza el token en cualquier pedido —venció o lo revocaron, por ejemplo al
  cambiar la contraseña—, la sesión se cierra sola y la pantalla de ingreso explica por qué.
- Cerrar la sesión revoca el token en el servidor. Si no hay conexión, se borra igual del
  teléfono.

### Sin conexión y errores del servidor

- Toda pantalla que no puede cargar muestra un mensaje legible —nunca el texto técnico de una
  excepción— y un botón "Reintentar". La falta de conexión se distingue del resto con su propio
  ícono y el título "Sin conexión", porque es lo único que el socio puede resolver por su cuenta.
- El panel, los préstamos, las reservas y el perfil se actualizan deslizando hacia abajo: así
  aparece, por ejemplo, una renovación aprobada desde el sistema web. Si no hay red, se sigue
  mostrando lo último que se cargó y un aviso dice que no se pudo actualizar.
- Si al pedir una renovación o cancelar una reserva se corta la conexión, se avisa y el botón
  queda disponible para volver a intentar. Si el servidor la rechaza, se muestra su motivo y se
  vuelve a consultar la cuenta: algo cambió desde que se cargó la pantalla.
- No hay reintentos automáticos (`sinReintentosAutomaticos` en `lib/datos/proveedores.dart`).
  Riverpod, por defecto, repite hasta diez veces una consulta fallida y la muestra como
  "cargando" mientras tanto: sin red, el socio esperaría cerca de un minuto para enterarse.

### Adaptación a la etapa 3

La API pasó a atender también a la administración web, con los mismos endpoints. Lo que cambió
para la aplicación:

- El ingreso (`POST /sesiones`) indica `cliente: app`, que define la vigencia del token (7
  días) y que volver a ingresar reemplace el token anterior del mismo teléfono.
- El servidor ya no rechaza al personal en el ingreso: lo hace la aplicación, que cierra en el
  acto la sesión de una cuenta sin el permiso `cuenta.propia` y explica que es para socios.
- Los listados usan `estado=devueltos` y `estado=finalizadas` en lugar de `historial`.
- Los errores nuevos del contrato (`cuenta_inhabilitada`, `prohibido`) se muestran con su
  mensaje, igual que el resto.

`test_integracion/api_real_test.dart` verifica estos puntos contra el servidor real.

### Dirección del servidor

Se configura al compilar con `API_URL`. Por defecto es `http://10.0.2.2:8000/api/v1`, que es
la computadora vista desde el emulador de Android:

```bash
flutter run --dart-define=API_URL=http://10.0.2.2:8000/api/v1
```

Android sólo permite HTTP sin cifrar hacia el servidor de desarrollo (`10.0.2.2`, `localhost`
y `127.0.0.1`; ver `android/app/src/main/res/xml/network_security_config.xml`). Cualquier otra
dirección tiene que ser HTTPS, porque el token de la sesión viaja en cada pedido. Para
probar en un teléfono físico sin HTTPS, lo más simple es `adb reverse tcp:8000 tcp:8000` y
`API_URL=http://127.0.0.1:8000/api/v1`.

Las implementaciones locales introducen una demora artificial (`demora_simulada.dart`) para
que los estados de carga de la interfaz sean visibles y para que las pantallas estén
escritas desde ahora para datos asincrónicos.
