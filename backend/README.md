# Biblioteca UNPA-UACO — Backend Laravel

Migración a **Laravel 12** del Sistema de Gestión de Biblioteca desarrollado en Laboratorio de
Programación (etapa 1), con una API REST para la aplicación Flutter (etapa 2) que en la etapa 3
pasó a cubrir todas las operaciones de negocio.

La API `/api/v1` la consumen la aplicación Flutter del socio y la interfaz web, hecha en
**Blade + Bootstrap 5.3**. Las dos usan el mismo ingreso con tokens Bearer de **Sanctum** y la
misma autorización por permisos de cada rol, con **Gates** y **Policies**. Las páginas Blade sólo
entregan el diseño: obtienen y modifican los datos por la API con JavaScript.

## Requisitos

| Herramienta | Versión probada |
|---|---|
| PHP | 8.2 (extensiones `pdo_mysql`, `mbstring`, `fileinfo`; `pdo_sqlite` para los tests) |
| Composer | 2.x |
| Node.js / npm | 20+ / 10+ |
| MySQL / MariaDB | MariaDB 10.4 (XAMPP) |

## Instalación

```bash
cd backend
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Crear la base de datos vacía (por ejemplo desde phpMyAdmin o la consola de MySQL):

```sql
CREATE DATABASE biblioteca_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

> Es una base **distinta** de `biblioteca_final` (la del sistema original), así ambos sistemas
> conviven sin interferir.

## Configuración (`.env`)

| Variable | Valor por defecto | Descripción |
|---|---|---|
| `DB_DATABASE` | `biblioteca_laravel` | Base de datos del backend nuevo |
| `DB_USERNAME` / `DB_PASSWORD` | `root` / *(vacío)* | Credenciales locales (no se versionan) |
| `APP_LOCALE` | `es` | Idioma de la aplicación |
| `APP_TIMEZONE` | `America/Argentina/Buenos_Aires` | Necesaria para el vencimiento de las 18:00 |
| `SEED_DEMO_PASSWORD` | *(vacío)* | Contraseña de los usuarios demo; vacía = se genera al azar |
| `TOKEN_APP_MINUTOS` | `10080` | Vida de los tokens de la aplicación móvil, en minutos (7 días) |
| `TOKEN_WEB_MINUTOS` | `480` | Vida de los tokens del navegador, en minutos (8 horas) |

El archivo `.env` está en `.gitignore`: **nunca** se commitea. Solo se versiona `.env.example`
sin valores reales.

## Base de datos y datos de demostración

```bash
php artisan migrate --seed
```

El seeder crea datos **ficticios** (socios, libros con ejemplares, préstamos activos/vencidos/devueltos,
reservas) y los usuarios `admin`, `operador`, `valeria.acosta`, `ramiro.dominguez` y `lorena.ibanez`
(esta última sancionada, para probar el levantamiento de sanciones). Si `SEED_DEMO_PASSWORD` está
vacía, la contraseña generada se muestra **una sola vez** en la consola.

Para empezar de cero: `php artisan migrate:fresh --seed`.

## Ejecución

En dos terminales:

```bash
php artisan serve        # http://127.0.0.1:8000
npm run dev              # assets con recarga en caliente
```

O bien compilar los assets una vez (`npm run build`) y usar solo `php artisan serve`. La interfaz
web obtiene sus datos de la API con JavaScript (`resources/js/`): sin los assets compilados no se
puede ingresar ni ver la documentación de la API, y cada cambio en esos archivos necesita volver a
compilarlos.

El sistema original (`../legacy/`) sigue funcionando en paralelo vía Apache/XAMPP, con su propia
base `biblioteca_final`.

## API

El mismo servidor expone la API JSON bajo `/api/v1` (`routes/api.php`), que usan la aplicación
Flutter de `../mobile/` y la interfaz web.

| | |
|---|---|
| Ingreso | `POST /api/v1/sesiones` con `cliente` `app` (token de 7 días) o `web` (8 horas) |
| Sesión | `GET /api/v1/sesiones/actual` devuelve el usuario y sus permisos; `DELETE` revoca el token de ese acceso |
| Autorización | Un permiso por operación (`App\Support\Permiso`), evaluado en cada pedido con el rol actual; Policies para préstamos, reservas y solicitudes, que el socio sólo ve si son suyos |
| Errores | Un único formato `{ mensaje, codigo, errores?, motivos? }` (`App\Support\ErroresApi`) |
| Contrato | [`../docs/api-contrato.md`](../docs/api-contrato.md): endpoints, reglas y decisiones de diseño |
| OpenAPI | [`../docs/openapi.yaml`](../docs/openapi.yaml), navegable en **http://127.0.0.1:8000/documentacion-api** |

Desde `/documentacion-api` se puede probar la API sin pasar por las interfaces: ingresar con
`POST /sesiones` (**Try it out**), copiar `data.token`, pegarlo en **Authorize** y ejecutar
cualquier endpoint. El token queda sólo en la memoria de esa página.

Para que la aplicación la alcance desde el emulador de Android, el servidor tiene que escuchar
en todas las interfaces:

```bash
php artisan serve --host=0.0.0.0 --port=8000
```

Desde el emulador, la computadora se ve como `10.0.2.2`. Desde un teléfono físico en la misma
red, se usa la IP local de la computadora.

Los tokens vencidos se borran con `php artisan sanctum:prune-expired --hours=24`, que ya está
programado a diario en `routes/console.php`. Para que corra solo, el programador de tareas de
Laravel tiene que estar activo (`php artisan schedule:work`).

## Tests

```bash
php artisan test
```

Los tests usan SQLite en memoria (ver `phpunit.xml`), no tocan la base MySQL. Cubren, entre otros:

- Límite de 3 préstamos simultáneos por socio.
- Cálculo de 7 días hábiles (no corridos) con vencimiento a las 18:00.
- Una única renovación por préstamo, y solo antes del vencimiento.
- No se puede dar de baja un socio con préstamos activos.
- Levantar una sanción registra la auditoría.
- Autorización por rol, reservas (un ejemplar por libro, conversión en préstamo), informes y portal del socio.
- Sanciones acumulativas: al llegar al tope la cuenta queda suspendida por el plazo configurado, la
  suspensión impide pedir y reservar, y al cumplirse el contador vuelve a cero.
- Solicitudes de renovación: pedir no renueva, sólo la aprobación renueva, el rechazo exige motivo y
  un socio no puede pedir sobre el préstamo de otro.
- API (`tests/Feature/Api`): ingreso con token para los tres roles, vencimiento y revocación,
  permisos de cada rol (403) aplicados con el rol actual aunque el token siga vigente, registro
  con DNI y correo sin revelar qué DNI son socios, límites de intentos, formato uniforme de
  errores sin detalles internos, catálogo público sin información de circulación, la gestión del
  personal (socios, libros, ejemplares, préstamos, reservas, solicitudes, usuarios y
  configuración) y lo propio del socio, donde pedir el registro de otro socio responde 404 como
  si no existiera.
- Documentación (`tests/Feature/Api/OpenApiTest.php`): cada ruta de la API está en
  `docs/openapi.yaml` con su permiso y sus errores, y las respuestas reales cumplen los esquemas
  documentados, sin campos de más ni de menos.
- Interfaz web (`tests/Feature/AutenticacionTest.php`): las páginas no traen datos, no abren
  sesión ni dejan cookies, y cada una declara el permiso que necesita.

## Estructura relevante

```
app/
├── Exceptions/ReglaNegocioException.php   # violaciones de reglas de negocio → 409 con los motivos
├── Exceptions/ApiException.php            # errores de la API con código propio
├── Http/Controllers/                       # páginas web: sólo devuelven la vista, sin datos
├── Http/Controllers/Api/                   # controladores de la API, delgados
├── Http/Requests/                          # Form Requests con mensajes en español
├── Http/Resources/                         # forma JSON de cada recurso de la API
├── Models/                                 # Eloquent: relaciones, scopes y reglas de cada entidad
├── Policies/                               # préstamos, reservas y solicitudes: el personal todo, el socio lo suyo
├── Services/                               # préstamos, reservas, solicitudes, circulación y registro (transacciones + lockForUpdate)
├── Support/DiasHabiles.php                 # migración de utils/fecha_helper.php
├── Support/Permiso.php                     # permisos de cada rol: de acá salen los Gates
└── Support/ErroresApi.php                  # formato único de errores de la API
resources/views/                            # Blade: layouts, partials y una carpeta por módulo
resources/js/api/                           # cliente de la API y sesión del navegador (sessionStorage)
resources/js/paginas/                       # un script por página: pide los datos a la API
routes/web.php                              # páginas (sólo el diseño, sin sesión) y /documentacion-api
routes/api.php                              # API /api/v1: públicos y protegidos por token
tests/                                      # Feature + Unit
```

## Roles

| Rol | Acceso |
|---|---|
| Administrador | Todo, incluida la gestión de usuarios |
| Operador | Socios, libros, préstamos, reservas, informes y sanciones |
| Socio | Su perfil, sus préstamos y reservas; puede reservar y pedir renovaciones |

Cada rol tiene un conjunto fijo de permisos (`App\Support\Permiso`); la tabla completa está en
la sección 3 del [contrato de la API](../docs/api-contrato.md).

Las decisiones de diseño y la tabla de seguimiento de la migración están en
[`../docs/decisiones.md`](../docs/decisiones.md).
