# Sistema de Gestión de Biblioteca — UNPA-UACO

Proyecto de **Laboratorio de Desarrollo de Aplicaciones** (Ingeniería en Sistemas, UNPA-UACO).
Evoluciona, en tres etapas, el sistema de biblioteca desarrollado en Laboratorio de Programación.

| Etapa | Contenido | Estado |
|---|---|---|
| 1 | Migración del backend a Laravel + frontend Blade + gestión de sanciones | Finalizada |
| 2 | App móvil con Flutter para el socio, integrada con Laravel mediante una API REST | Finalizada |
| 3 | API RESTful para todas las operaciones, consumida por Flutter y por la administración web | Pendiente |

## Estructura del repositorio

```
biblioteca-lda/
├── legacy/     Copia estática e inalterada del sistema original (PHP nativo + PDO). No se modifica.
├── backend/    Proyecto Laravel 12: sistema web y API /api/v1. Ver backend/README.md
├── mobile/     Aplicación Flutter del socio. Ver mobile/README.md
└── docs/
    ├── legacy_schema.sql          Dump del esquema original (solo referencia, no se ejecuta)
    ├── decisiones.md              Etapa 1: decisiones de diseño y tabla de seguimiento de la migración
    ├── etapa-2-requerimientos.md  Etapa 2: alcance, requerimientos, arquitectura y decisiones
    ├── api-contrato.md            Etapa 2: contrato de los endpoints de la API
    └── seguimiento-etapa-2.md     Etapa 2: tabla de seguimiento (pantalla, endpoint, acceso, estado)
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
- API con tokens de Sanctum por dispositivo, guardados cifrados en el teléfono; las reglas de
  negocio y el acceso a los datos de cada socio los decide siempre el servidor.

> Nota: `legacy/config/database.php` conserva las credenciales por defecto de XAMPP
> (`root` sin contraseña) tal como estaban en el sistema original, que por consigna no se modifica.
