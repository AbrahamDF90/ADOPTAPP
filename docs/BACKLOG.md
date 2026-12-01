# Product Backlog - ADOPTAPP (30 Historias de Usuario)

Este documento es la hoja de ruta del proyecto. 
**Leyenda de Estados:** ✅ Done (Terminado) | 🚧 In Progress (En curso) | ⏳ To Do (Pendiente)

## 🏃‍♂️ Sprint 1: Fundaciones y Autenticación
*   **HU-01 ✅ (Infraestructura):** VM Debian 13, Nginx, PHP 8.4, MariaDB. Backup diario configurado.
*   **HU-02 ✅ (Git):** Repositorio en GitHub. Ramas `main` (prod) y `develop` (dev). Estrategia GitFlow.
*   **HU-03 ✅ (Base de Datos):** MER diseñado. Migraciones creadas con SoftDeletes y llaves foráneas.
*   **HU-04 ✅ (Breeze):** Login, registro y reseteo de contraseña. SMTP Brevo configurado. *Corregido por HU-43: verificación de email real y exigida para solicitar.*
*   **HU-05 ✅ (Roles):** Middleware `RoleMiddleware` protege rutas. 3 roles: admin, refugio, adoptante.
*   **HU-06 ✅ (Registro Adoptante):** Registro extendido. Transacción en BD (User + Adoptante). Test Pest al 82%.

## 🏃‍♂️ Sprint 2: Gestión de Refugios y Publicaciones
*   **HU-09 ✅ (Alta Refugio):** Admin puede crear cuentas de refugios. (Controlador `Admin\RefugioController`).
*   **HU-07 ✅ (Perfil Adoptante):** El adoptante puede editar su foto, alias, dirección y teléfono. (No puede editar DNI). *Ruta sugerida: `adoptante/perfil/edit`*.
*   **HU-08 ✅ (Baja Adoptante):** El adoptante puede darse de baja (soft delete en `users` y `adoptantes`). Sus solicitudes pendientes se cancelan y el historial (solicitudes y adopciones) se conserva. El DNI y el email no se liberan: no se puede volver a registrar con los mismos datos. *Corregido por HU-34.*
*   **HU-10 ✅ (Editar/Bloquear Refugio):** Admin puede editar datos del refugio o bloquearlo (si se bloquea, sus publicaciones pasan a estado "baja"). *Corregido por HU-36: middleware + login bloqueado + reactivación simétrica.*
*   **HU-11 ✅ (Crear Publicación):** Refugio sube foto de mascota...create`*.
*   **HU-12 ✅ (Editar Publicación):** Refugio edita foto o datos de su publicación.
*   **HU-13 ✅ (Baja Publicación):** Refugio da de baja lógica una publicación con un motivo (ej: falleció). *Corregido por HU-37: cierra las solicitudes activas.*
*   **HU-14 ✅ (Listado Público):** Visitantes ven publicaciones `activas`. Paginación de 12.
*   **HU-15 ✅ (Detalle Público):** Visitante ve detalle. Botón "Solicitar adopción" (solo adoptantes logueados).

## 🏃‍♂️ Sprint 3: Solicitudes de Adopción
*   **HU-16 ✅ (Crear Solicitud):** Adoptante solicita (máx 3 por publicación). Al llegar a 3, publicación pasa a `completa`. *Corregido por HU-39 (lock) y HU-46 (re-solicitud tras cancelar/rechazar).*
*   **HU-17 ✅ (Cancelar Solicitud):** Adoptante cancela solicitud `pendiente`. Si estaba `completa`, vuelve a `activa`.
*   **HU-18 ✅ (Ver Solicitudes Adoptante):** Adoptante ve su lista de solicitudes y su estado.

## 🏃‍♂️ Sprint 4: Flujo de Adopción y Notificaciones
*   **HU-19 ✅ (Gestionar Solicitudes Refugio):** Refugio ve las solicitudes de sus publicaciones. Ve ficha completa del adoptante.
*   **HU-20 ✅ (Aceptar Solicitud):** Refugio acepta. Publicación pasa a `adoptada`. Otras 2 se cierran. Crea registro en tabla `adopciones`. *Corregido por HU-40 (lock/idempotencia) y ampliado por HU-45 (entrevista).*
*   **HU-21 ✅ (Revertir Aceptación):** Refugio cancela adopción si no se concretó. La publicación se recalcula a `activa` (o `completa` si mantiene 3 activas). *Corregido por HU-38.*
*   **HU-22 ✅ (Estado Post-Adopción):** Refugio marca estado de mascota (fallecida, robada, etc.). *UI en HU-47.*
*   **HU-23 ✅ (Notificar Refugio):** Aviso in-app cuando hay nueva solicitud.
*   **HU-24 ✅ (Notificar Adoptante):** Aviso in-app cuando aceptan, revierten o rechazan su solicitud. *Integrado por HU-41/HU-44.*

## 🏃‍♂️ Sprint 5 y 6: Panel Admin y Cierre
*   **HU-25 ✅ (Purga Notificaciones):** Admin borra notificaciones de más de 90 días.
*   **HU-26 ✅ (Ver Usuarios Admin):** Admin ve listado de adoptantes y refugios.
*   **HU-27 ✅ (Ver Publicaciones Admin):** Admin supervisa publicaciones activas y dadas de baja. Puede restaurarlas usando SoftDeletes. *Corregido por HU-35.*
*   **HU-28 ✅ (Estadísticas):** Dashboards con métricas para Admin y Refugio.
*   **HU-29 ⏳ (Documentación Final):** Manual de usuario, UML, Gantt, etc.
*   **HU-30 ⏳ (Deploy Final):** Puesta en producción y pruebas finales.

## 🏃‍♂️ Bug fix
*   **HU-31 ✅ (CI/CD - Calidad):** Configurado pipeline con GitHub Actions. El CI corre automáticamente en cada PR, bloqueando la fusión si algún test de Pest falla o si los tests que consultan la BD no usan el trait `RefreshDatabase`.
*   **HU-32 ✅ (PR Review):** Agregadas nuevas historias de usuario (3) en el PR y revisión de código sugerida.
*   **HU-33 ✅ (Refactoring - Mocks):** Implementación de Mocks en los test de controller para evitar el uso de factories.

## 🧰 Mantenimiento
*   **HU-49 ✅ (CI/CD, PHP 8.5, Node 22 y dependencias):** CI con PHP 8.5, Node 22, `npm ci`, `actions/checkout@v5`, `gd`/`exif` y `composer audit --locked`; Laravel 13.44.1 y Symfony 8.2.0 sin advisories. Deuda: la VM local sigue en PHP 8.4.28, falta subirla a 8.5.

## 🏃‍♂️ Sprint 7: Correcciones post-auditoría
*   **HU-50 ✅ (Catálogos de tipo y raza):** `especies` y `razas` administradas por el admin; la publicación usa `raza_id` (la especie se deriva de la raza, 4FN) con validación de pertenencia, la raza es obligatoria, la edad se guarda en meses (la UI acepta 1–11 meses o 1–10 años), el tamaño es Pequeño/Mediano/Grande y la foto es única, validada y optimizada a 1600 px WebP. Backfill de `Gaturro` → Gato/Mezcla y eliminación de `especie`/`edad_aproximada`.
*   **HU-35 ✅ (Panel admin de publicaciones):** `/admin/publicaciones` deja de dar 500; lista activas y dadas de baja, la baja administrativa guarda motivo y soft delete, y restaurar una `baja` la deja `activa` (una `adoptada` conserva su estado).

*   **HU-51 ✅ (Reactivación e historial):** la cuenta de adoptante se reactiva desde el login o desde el admin; se restauran usuario y perfil, se conservan las solicitudes canceladas y las adopciones, y las dos bajas usan `BajaAdoptanteService`.
*   **HU-37 ✅ (Baja de publicación cierra solicitudes):** las solicitudes `pendiente`/`en_entrevista` pasan a `cerrada` con el motivo de la baja, dentro de una transacción; las resueltas no se tocan.
*   **HU-38 ✅ (Revertir adopción deja la mascota disponible):** el estado se recalcula desde las solicitudes activas (`activa`/`completa`), con `lockForUpdate`; la publicación vuelve a la galería y otro adoptante puede solicitar.
*   **HU-39 ✅ (Cupo de 3 a prueba de concurrencia):** `SolicitudController@store` bloquea la publicación con `lockForUpdate` y cuenta/crea/actualiza dentro de la misma transacción; la notificación se envía solo si se creó.
*   **HU-40 ✅ (Aceptar sin dobles adopciones):** la aceptación bloquea solicitud y publicación, revalida dentro de la transacción y rechaza si ya hay una adopción activa; doble clic no crea duplicados.
*   **HU-36 ✅ (Bloqueo real de refugios):** middleware `refugio.activo` + login rechazado; al bloquear se despublican y cierran solicitudes, al desbloquear se reactivan solo las bajas del bloqueo.
*   **Pendientes del Sprint 7:** ninguno (HU-48 cerrada).
*   **HU-41 ✅ (Notificar al adoptante):** aceptar/revertir notifican con `SolicitudStatusNotification` después del commit, sin duplicar y sin romper si el adoptante fue dado de baja.
*   **HU-42 ✅ (Bandeja del refugio):** `/refugio/notificaciones` con contador, paginación de 10, marcar como leída y aislamiento por usuario.
*   **HU-43 ✅ (Verificación de email):** `MustVerifyEmail` + `verified` en `solicitudes.store`; el registro envía `VerifyEmail` y redirige a `/verify-email`; el admin marca verificados a los refugios que crea.
*   **HU-44 ✅ (Rechazo con motivo):** el refugio rechaza con motivo obligatorio; queda `rechazada`, libera cupo, notifica al adoptante y se puede filtrar en el listado.
*   **HU-45 ✅ (Entrevistas):** el refugio agenda/reprograma con `fecha_entrevista` (no pasada); el adoptante ve la fecha y recibe notificación; el cupo no cambia.
*   **HU-46 ✅ (Re-solicitud):** el adoptante puede volver a postularse tras cancelar/rechazar; el unique de la BD se reemplazó por la regla de solicitud activa con lock.
*   **HU-47 ✅ (Panel de adopciones):** `/refugio/adopciones` con solo las adopciones del refugio, estado de mascota editable solo en activas, link en dashboard/nav y null-safe para adoptantes dados de baja.
*   **HU-48 ✅ (Servicios):** extraídos los servicios de aceptar/revertir/rechazar/agendar/registrar y crear refugio; 165 tests verdes; quedan controladores de presentación sobre 50 líneas.
*   **4FN ✅ (especie vía raza):** `publicaciones` ya no guarda `especie_id`; la especie se deriva de `raza → especie`. Quedó sin uso el índice `razas(id, especie_id)`.
*   **UI ✅ (Correcciones de carga):** títulos visibles en auth, ojo + doble contraseña, `/dashboard` al panel del rol, fotos `object-contain`, patitas animadas y validación de subida (2/10 MB).
