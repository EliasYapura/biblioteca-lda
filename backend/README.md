# Biblioteca UNPA-UACO — Backend Laravel (Etapa 1)

Migración a **Laravel 12** del Sistema de Gestión de Biblioteca desarrollado en Laboratorio de
Programación. Frontend en **Blade + Bootstrap 5.3** que, desde la etapa 3, obtiene y modifica sus
datos sólo por la API `/api/v1` con tokens de **Sanctum** (el mismo ingreso que la aplicación
Flutter), y autorización por permisos de cada rol con **Gates** y **Policies**.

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
puede ingresar, y cada cambio en esos archivos necesita volver a compilarlos.

El sistema original (`../legacy/`) sigue funcionando en paralelo vía Apache/XAMPP, con su propia
base `biblioteca_final`.

## API para la aplicación móvil (Etapa 2)

El mismo servidor expone una API JSON bajo `/api/v1`, autenticada con tokens de
**Laravel Sanctum**, que consume la aplicación Flutter de `../mobile/`. El contrato completo
(endpoints, parámetros, respuestas y errores) está en
[`../docs/api-contrato.md`](../docs/api-contrato.md).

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
- API (`tests/Feature/Api`): ingreso con token, vencimiento y revocación, rechazo del personal,
  registro con DNI y correo sin revelar qué DNI son socios, límites de intentos, formato
  uniforme de errores sin detalles internos, catálogo público sin información de circulación,
  y préstamos, solicitudes y reservas del socio, donde pedir el registro de otro socio responde
  404 como si no existiera.

## Estructura relevante

```
app/
├── Exceptions/ReglaNegocioException.php   # violaciones de reglas → alerta en el formulario
├── Exceptions/ApiException.php            # errores de la API con código propio
├── Http/Controllers/                       # un controlador por entidad, delgados
├── Http/Controllers/Api/                   # controladores de la API móvil
├── Http/Requests/                          # Form Requests con mensajes en español
├── Http/Resources/                         # forma JSON de cada recurso de la API
├── Models/                                 # Eloquent: relaciones, scopes y reglas de cada entidad
├── Services/                               # PrestamoService, ReservaService, RegistroService (transacciones + lockForUpdate)
├── Support/DiasHabiles.php                 # migración de utils/fecha_helper.php
└── Support/ErroresApi.php                  # formato único de errores de la API
resources/views/                            # Blade: layouts, partials y una carpeta por módulo
resources/js/api/                           # cliente de la API y sesión del navegador (sessionStorage)
resources/js/paginas/                       # un script por página: pide los datos a la API
routes/web.php                              # páginas (sólo el diseño, sin sesión)
routes/api.php                              # API /api/v1: públicos y protegidos por token
tests/                                      # Feature + Unit
```

## Roles

| Rol | Acceso |
|---|---|
| Administrador | Todo, incluida la gestión de usuarios |
| Operador | Socios, libros, préstamos, reservas, informes y sanciones |
| Socio | Su perfil, sus préstamos y reservas; puede reservar |

Las decisiones de diseño y la tabla de seguimiento de la migración están en
[`../docs/decisiones.md`](../docs/decisiones.md).
