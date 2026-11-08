# Biblioteca — Aplicación móvil (Etapa 2)

Aplicación Flutter para el socio de la biblioteca: catálogo, reservas, préstamos y estado
de la cuenta. Los requerimientos, la arquitectura y los casos de uso están en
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
| Quiroga, Martín Ezequiel | 29888777 | sin cuenta | El registro: es el DNI con el que se puede crear una cuenta |
| Sosa, Camila | 43111999 | `csosa` | Socio con 1 de 3 sanciones: los impedimentos para pedir y reservar |
| Luna, Diego Alberto | 38555444 | `dluna` | Cuenta suspendida por acumular 3 sanciones: entra y consulta, pero no puede operar, y ve hasta cuándo |
| — | — | `admin` | Que la aplicación es sólo para socios: con la clave correcta, el personal igual queda afuera y se le explica por qué |

Todas usan la clave que se pasa en `CLAVE_DEMO`.

## Pruebas

```bash
flutter test
```

Son 117 pruebas, repartidas en siete archivos:

| Archivo | Qué cubre |
|---|---|
| `test/dias_habiles_test.dart` | El cálculo de 7 días hábiles, el vencimiento a las 18:00 y los días de retraso |
| `test/reglas_biblioteca_test.dart` | Límite de 3 préstamos, renovación única, impedimentos de reserva y cancelación |
| `test/suspension_test.dart` | Sanciones acumuladas, suspensión temporal y solicitud de renovación |
| `test/planificador_avisos_test.dart` | Qué avisos de vencimiento corresponden, cuándo y con qué texto |
| `test/sincronizador_avisos_test.dart` | Que los avisos se programen, se cancelen al cerrar sesión y no se dupliquen |
| `test/repositorios_local_test.dart` | La capa de datos: registro, ingreso, catálogo, reservas, renovación y aislamiento entre socios |
| `test/flujo_socio_test.dart` | El recorrido completo por las pantallas, desde el registro hasta la reserva |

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
│   ├── repositorios/         Interfaces: el contrato que la Etapa 3 tendrá que cumplir
│   ├── local/                Implementación de la Etapa 2, sobre datos ficticios
│   └── proveedores.dart      Punto único de inyección de la capa de datos
└── funcionalidades/
    ├── acceso/               Registro e ingreso
    ├── catalogo/             Listado, búsqueda, detalle y alta de reserva
    ├── cuenta/               Panel de inicio, perfil y carnet
    ├── prestamos/            Listado, historial y renovación
    └── reservas/             Pendientes, historial y cancelación
```

## Notas sobre la capa de datos

En esta etapa el backend todavía no expone una API, así que cada repositorio se define
como una interfaz con una implementación local sobre datos ficticios. Las pantallas
dependen de la interfaz, nunca de la implementación, y la decisión de cuál se usa está
únicamente en `lib/datos/proveedores.dart`.

En la Etapa 3 se agregan las implementaciones que consumen la API REST y se cambia ese
archivo: ninguna pantalla se modifica.

Las implementaciones locales introducen una demora artificial (`demora_simulada.dart`) para
que los estados de carga de la interfaz sean visibles y para que las pantallas estén
escritas desde ahora para datos asincrónicos.
