# Biblioteca — Aplicación móvil (Etapa 2)

Aplicación Flutter para el socio de la biblioteca: catálogo, reservas, préstamos y estado
de la cuenta. El catálogo se puede consultar sin cuenta. Los requerimientos, la arquitectura y los casos de uso están en
[`docs/etapa-2-requerimientos.md`](../docs/etapa-2-requerimientos.md).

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

La aplicación necesita que se le indique la clave de las cuentas de demostración. **No hay
ninguna contraseña guardada en el repositorio**: se pasa al ejecutar.

```bash
flutter run --dart-define=CLAVE_DEMO=laClaveQueElijas
```

Si se omite `CLAVE_DEMO`, la aplicación arranca igual y la pantalla de ingreso avisa que
falta definirla. En ese caso todavía se puede usar el registro (RF-01), porque las cuentas
creadas durante la ejecución guardan su clave en memoria.

### Cuentas de los datos de demostración

Los datos son ficticios (ver `lib/datos/local/base_local.dart`). Las fechas se calculan a
partir del día en que se ejecuta, para que el escenario siempre tenga sentido.

| Socio | DNI | Cuenta | Para demostrar |
|---|---|---|---|
| Ramírez, Lucía Belén | 41222333 | `lramirez` | Préstamos activos, uno renovable y uno ya renovado, e historial |
| Quiroga, Martín Ezequiel | 29888777 | sin cuenta | El registro: se verifica con este DNI y el correo `martin.quiroga@ejemplo.test` |
| Sosa, Camila | 43111999 | `csosa` | Socio con 1 de 3 sanciones: los impedimentos para pedir y reservar |
| Luna, Diego Alberto | 38555444 | `dluna` | Cuenta suspendida por acumular 3 sanciones: entra y consulta, pero no puede operar, y ve hasta cuándo |
| — | — | `admin` | Que la aplicación es sólo para socios: con la clave correcta, el personal igual queda afuera y se le explica por qué |

Todas usan la clave que se pasa en `CLAVE_DEMO`.

## Pruebas

```bash
flutter test
```

Son 187 pruebas, repartidas en once archivos:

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
| `test/cliente_api_test.dart` | El cliente HTTP: encabezados, token y cada error del contrato de la API, incluida la falta de conexión |
| `test/catalogo_api_test.dart` | Los repositorios del catálogo y la circulación sobre la API, contra respuestas con la forma del backend |
| `test/sesion_api_test.dart` | La sesión sobre la API: token guardado, restaurado y revocado, registro con DNI y correo, y la sesión vencida que se cierra sola con un aviso |

Las pruebas no dependen de `CLAVE_DEMO` ni de un dispositivo: crean su propia cuenta con el
registro e inyectan la clave y un servicio de avisos inerte.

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
flutter build apk --debug --dart-define=CLAVE_DEMO=laClaveQueElijas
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
│   ├── local/                Implementación sobre datos ficticios, para las pruebas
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

**Estado de la integración.** Las implementaciones del catálogo y de la circulación sobre la
API ya están hechas y probadas, pero `proveedores.dart` todavía inyecta las locales. Todas se
cambian juntas cuando también la sesión, los préstamos y las reservas hablen con la API: si se
mezclaran las fuentes, un libro del servidor se reservaría con un ejemplar de los datos
locales. Las implementaciones locales se conservan después para las pruebas, que no
dependen de un servidor.

### La sesión

Con la API, la sesión es un token de Sanctum por dispositivo:

- Se guarda en el almacén cifrado del sistema (`flutter_secure_storage`, que en Android usa el
  Keystore), nunca en las preferencias en texto plano. La copia de seguridad automática de
  Android está desactivada: el token no tiene que terminar en una copia en la nube.
- Al abrir la aplicación se valida contra el servidor (`GET /cuenta`). Sin conexión se arranca
  sin sesión pero el token se conserva, para recuperarla en la próxima apertura con red.
- Si el servidor rechaza el token en cualquier pedido —venció o lo revocaron, por ejemplo al
  cambiar la contraseña—, la sesión se cierra sola y la pantalla de ingreso explica por qué.
- Cerrar la sesión revoca el token en el servidor. Si no hay conexión, se borra igual del
  teléfono.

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
