# Sistema de Gestión de Biblioteca — UNPA-UACO

Proyecto de **Laboratorio de Desarrollo de Aplicaciones** (Ingeniería en Sistemas, UNPA-UACO).
Evoluciona, en tres etapas, el sistema de biblioteca desarrollado en Laboratorio de Programación.

| Etapa | Contenido | Estado |
|---|---|---|
| 1 | Migración del backend a Laravel + frontend Blade + gestión de sanciones | Finalizada |
| 2 | App móvil con Flutter para el socio, integrada con Laravel mediante una API REST | Finalizada |
| 3 | API RESTful para todas las operaciones, consumida por Flutter y por la administración web | Finalizada |

Cada etapa queda identificada en el repositorio: la entrega de la etapa 2 es la etiqueta
`etapa-2` sobre `main`, y la etapa 3 se desarrolla en la rama `etapa-3`.

## Arquitectura (etapa 3)

| Componente | Responsabilidad |
|---|---|
| Aplicación Flutter (`mobile/`) | Interfaz del socio; consume la API de forma asincrónica |
| Interfaz web (`backend/resources/`) | Administración del personal y portal del socio: páginas Blade sin datos que consumen la API con `fetch` |
| API Laravel (`backend/routes/api.php`) | Autenticación con tokens de Sanctum, autorización por permisos, validación y ejecución de las operaciones |
| Modelos y lógica compartida (`backend/app/`) | Reglas de negocio y persistencia, comunes a los dos clientes |
| Base de datos | MySQL / MariaDB |

La documentación de la API está en [`docs/api-contrato.md`](docs/api-contrato.md) y en
OpenAPI ([`docs/openapi.yaml`](docs/openapi.yaml)), que con el servidor levantado se navega y se
prueba en `http://127.0.0.1:8000/documentacion-api`.

## Estructura del repositorio

```
biblioteca-lda/
├── legacy/     Copia estática e inalterada del sistema original (PHP nativo + PDO). No se modifica.
├── backend/    Proyecto Laravel 12: API /api/v1 e interfaz web. Ver backend/README.md
├── mobile/     Aplicación Flutter del socio. Ver mobile/README.md
└── docs/
    ├── legacy_schema.sql          Dump del esquema original (solo referencia, no se ejecuta)
    ├── decisiones.md              Etapa 1: decisiones de diseño y tabla de seguimiento de la migración
    ├── etapa-2-requerimientos.md  Etapa 2: alcance, requerimientos, arquitectura y decisiones
    ├── seguimiento-etapa-2.md     Etapa 2: tabla de seguimiento (pantalla, endpoint, acceso, estado)
    ├── etapa-3-relevamiento.md    Etapa 3: relevamiento de las operaciones al empezar la etapa
    ├── api-contrato.md            Etapas 2 y 3: contrato de la API, permisos y decisiones
    ├── openapi.yaml               Etapa 3: documentación OpenAPI de la API
    └── seguimiento-etapa-3.md     Etapa 3: tabla de seguimiento (operación, endpoint, permiso, interfaz, estado)
```

La versión inalterada del sistema original también se conserva en su repositorio propio
(`github.com/EliasYapura/biblioteca`).

## Puesta en marcha rápida

Backend (sistema web y API):

```bash
cd backend
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Aplicación móvil, con el backend corriendo y un emulador de Android abierto:

```bash
cd mobile
flutter pub get
flutter run
```

Instrucciones completas de instalación, configuración, ejecución y pruebas en
[`backend/README.md`](backend/README.md) y [`mobile/README.md`](mobile/README.md).

## Seguridad

- Sin credenciales en el repositorio: la configuración va en `backend/.env` (ignorado por Git).
- Datos de demostración ficticios (seeders).
- Form Requests, `$fillable`, escape automático de Blade, textos de la API puestos con
  `textContent` y consultas con Eloquent. La interfaz web no usa cookies de sesión: el token va
  en el encabezado `Authorization`, así que no hay pedidos falsificables desde otro sitio (CSRF).
- API con tokens de Sanctum propios de cada acceso, con vencimiento (7 días en el teléfono, 8
  horas en el navegador) y revocados al cerrar sesión. En el teléfono se guardan cifrados; en el
  navegador, en `sessionStorage`, que se borra al cerrar la pestaña.
- Las reglas de negocio y los permisos los decide siempre el servidor, con el rol leído de la
  base en cada pedido: ocultar un botón en la interfaz es sólo una ayuda.

> Nota: `legacy/config/database.php` conserva las credenciales por defecto de XAMPP
> (`root` sin contraseña) tal como estaban en el sistema original, que por consigna no se modifica.
