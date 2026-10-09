# Resumen ejecutivo — Etapa 1

**Proyecto:** Sistema de Gestión de Biblioteca — UNPA-UACO
**Materia:** Laboratorio de Desarrollo de Aplicaciones · Ingeniería en Sistemas
**Autor:** Elias Yapura · Trabajo individual
**Etapa:** 1 de 3 — Migración del backend a Laravel
**Repositorio:** github.com/EliasYapura/biblioteca-lda

---

## 1. La aplicación

El sistema administra el circuito completo de una biblioteca universitaria: el registro de socios
con su documentación, el catálogo de libros y de cada ejemplar físico, los préstamos con sus
devoluciones y renovaciones, las reservas y los informes de gestión. Lo usan tres perfiles con
permisos distintos —administrador, operador y socio— y fue desarrollado y aprobado en la materia
previa, Laboratorio de Programación.

Las reglas que lo caracterizan son un máximo de tres libros prestados por socio, un plazo de siete
días hábiles con vencimiento a las 18:00, una única renovación por préstamo, una reserva por libro
que se convierte en préstamo al retirarlo, y la sanción automática del socio que devuelve fuera de
término. Las bajas de socios, libros y ejemplares son lógicas y quedan auditadas.

## 2. Alcance anterior

La versión original está escrita en PHP sin framework, con acceso a datos por PDO, interfaz en
HTML y Bootstrap 5, y base MySQL de siete tablas. Son unas 15.000 líneas distribuidas en unos
sesenta archivos.

Su capa de modelos estaba correctamente separada, pero **no existía una capa de controladores**: el
manejo de la petición, el control de sesión y de rol, la validación, el acceso a datos y las
redirecciones convivían dentro de los archivos `procesar.php` de cada módulo. A eso se sumaban
carencias transversales: credenciales escritas en el código, ausencia de protección CSRF, imágenes
de documentos almacenadas en una carpeta pública, validaciones duplicadas, ausencia de pruebas
automatizadas y de gestión de dependencias o de variables de entorno. Además, la sanción de un
socio solo podía revertirse editando la base de datos a mano.

## 3. Alcance de esta etapa

Se reescribió el sistema completo sobre **Laravel 12**, funcionalmente equivalente al original, con
el frontend íntegramente migrado a plantillas **Blade** con Bootstrap 5.3 —el nivel que la cátedra
define para promoción— y con una funcionalidad nueva: la gestión de sanciones.

| Componente | Entregado |
|---|---|
| Esquema | 8 migraciones: las 7 tablas originales más `auditoria_sanciones` |
| Modelos | 8 modelos Eloquent con relaciones, *scopes* y reglas de negocio |
| Controladores | 12 controladores de recurso, delgados, con rutas RESTful |
| Validación | 19 Form Requests con reglas y mensajes en español |
| Vistas | 47 plantillas Blade con layout, parciales y formularios compartidos |
| Acceso | Autenticación por sesión y tres Gates de autorización por rol |
| Módulos | Socios, Libros, Ejemplares, Préstamos, Reservas, Informes, Usuarios y portal del socio |
| Pruebas | 90 pruebas automatizadas con 346 verificaciones |
| Documentación | README general, README del backend y documento de decisiones de diseño |

**La funcionalidad nueva** permite que un administrador u operador levante la sanción de un socio
desde la aplicación, indicando un motivo obligatorio. Cada movimiento —tanto la sanción automática
por devolución tardía como su levantamiento manual— queda registrado en la tabla nueva
`auditoria_sanciones` con fecha, usuario y motivo, y se muestra como historial en la ficha del
socio. El cambio de estado y su registro ocurren dentro de una misma transacción.

## 4. Mejoras obtenidas

| Ámbito | Situación anterior | Situación actual |
|---|---|---|
| Arquitectura | Lógica de petición mezclada con las vistas | Capas separadas: ruta, autorización, validación, control, negocio y presentación |
| Mantenibilidad | Una regla podía estar repetida en varios archivos | Cada regla vive en un único lugar, reutilizado por todos los módulos |
| Seguridad | Sin CSRF, credenciales versionadas, documentos de identidad accesibles por URL pública | Protección CSRF nativa, configuración por entorno fuera del repositorio, documentos en almacenamiento privado servidos con control de acceso |
| Integridad | Transacciones sin bloqueo de filas: dos operaciones simultáneas podían prestar el mismo ejemplar | Transacciones con bloqueo explícito de socio y ejemplar antes de validar |
| Calidad | Verificación manual de todo el circuito ante cada cambio | Suite automatizada que corre en segundos y cubre las reglas críticas |
| Operación | Esquema existente solo dentro de la base local | Esquema versionado en migraciones, reproducible con un comando |

La migración también corrigió defectos concretos detectados durante el relevamiento, entre ellos
una vulnerabilidad de XSS en las búsquedas dinámicas, la posibilidad de cancelar reservas ya
ejecutadas —lo que liberaba un ejemplar prestado— y dos validaciones distintas para una misma
regla de reserva según quién la realizara. Todas las diferencias intencionales respecto del sistema
original están justificadas una por una en `docs/decisiones.md`.

## 5. Estado y verificación

La etapa está completa y operativa. El sistema fue verificado sobre MySQL recorriendo manualmente
los siete módulos, y las 90 pruebas automatizadas se ejecutan en verde. El repositorio conserva
una copia inalterada del sistema original en `legacy/`, registra el trabajo en once commits
descriptivos y no contiene credenciales: la configuración vive en un archivo de entorno excluido
del control de versiones, y los datos de demostración son ficticios.

## 6. Fuera de alcance

Quedan deliberadamente para las etapas siguientes, según la planificación del proyecto: la
generación de PDF del lado del servidor —hoy los informes se exportan mediante la impresión del
navegador, igual que en el sistema original—, las notificaciones, las alertas de disponibilidad de
ejemplares y el escaneo de códigos. La **Etapa 2** desarrollará la aplicación móvil con Flutter y
la **Etapa 3** convertirá este backend en una API REST formal integrada con esa aplicación. La
arquitectura por capas que deja esta etapa es, precisamente, la base sobre la que esa API se
construye.
