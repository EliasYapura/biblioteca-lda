# Biblioteca UNPA-UACO — Backend Laravel (Etapa 1)

Migración a **Laravel 12** del Sistema de Gestión de Biblioteca desarrollado en Laboratorio de
Programación. Frontend íntegramente en **Blade + Bootstrap 5.3**, autenticación por sesión y
autorización por rol con **Gates**.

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

O bien compilar los assets una vez (`npm run build`) y usar solo `php artisan serve`.

El sistema original (`../legacy/`) sigue funcionando en paralelo vía Apache/XAMPP, con su propia
base `biblioteca_final`.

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

## Estructura relevante

```
app/
├── Exceptions/ReglaNegocioException.php   # violaciones de reglas → alerta en el formulario
├── Http/Controllers/                       # un controlador por entidad, delgados
├── Http/Requests/                          # Form Requests con mensajes en español
├── Models/                                 # Eloquent: relaciones, scopes y reglas de cada entidad
├── Services/                               # PrestamoService y ReservaService (transacciones + lockForUpdate)
└── Support/DiasHabiles.php                 # migración de utils/fecha_helper.php
resources/views/                            # Blade: layouts, partials y una carpeta por módulo
resources/js/circulacion.js                 # búsqueda dinámica de socio/libro/ejemplar
routes/web.php                              # rutas RESTful agrupadas por permiso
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
