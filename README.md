# Sistema de Gestión de Biblioteca — UNPA-UACO

Proyecto de **Laboratorio de Desarrollo de Aplicaciones** (Ingeniería en Sistemas, UNPA-UACO).
Evoluciona, en tres etapas, el sistema de biblioteca desarrollado en Laboratorio de Programación.

| Etapa | Contenido | Estado |
|---|---|---|
| 1 | Migración del backend a Laravel + frontend Blade + gestión de sanciones | En curso |
| 2 | App móvil con Flutter | Pendiente |
| 3 | API REST formal e integración con Flutter | Pendiente |

## Estructura del repositorio

```
biblioteca-lda/
├── legacy/     Copia estática e inalterada del sistema original (PHP nativo + PDO). No se modifica.
├── backend/    Proyecto Laravel 12 (Etapa 1). Ver backend/README.md
├── mobile/     Reservado para la app Flutter (Etapa 2)
└── docs/
    ├── legacy_schema.sql   Dump del esquema original (solo referencia, no se ejecuta)
    └── decisiones.md       Decisiones de diseño y tabla de seguimiento de la migración
```

La versión inalterada del sistema original también se conserva en su repositorio propio
(`github.com/EliasYapura/biblioteca`).

## Puesta en marcha rápida

```bash
cd backend
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Instrucciones completas de instalación, configuración, ejecución y tests en
[`backend/README.md`](backend/README.md).

## Seguridad

- Sin credenciales en el repositorio: la configuración va en `backend/.env` (ignorado por Git).
- Datos de demostración ficticios (seeders).
- CSRF, Form Requests, `$fillable`, escape automático de Blade y consultas con Eloquent.

> Nota: `legacy/config/database.php` conserva las credenciales por defecto de XAMPP
> (`root` sin contraseña) tal como estaban en el sistema original, que por consigna no se modifica.
