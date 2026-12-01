# Arquitectura — ADOPTAPP

> **Dos páginas.** Qué es el sistema, cómo se organiza, qué decisiones están tomadas y qué deuda existe.
> Las reglas de código no se repiten acá: están en `REGLAS_CODIGO.md`.

## 1. Qué es

ADOPTAPP es un **monolito MVC** en Laravel 13, renderizado en el servidor con Blade. Un solo despliegue atiende a los cuatro roles: visitante, adoptante, refugio y administrador. No hay API pública ni aplicación móvil.

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.4 + Laravel 13 |
| Frontend | Blade + Tailwind CSS + Vite (Alpine solo para interacción) |
| Base de datos | MariaDB (SQLite en memoria solo para tests) |
| Autenticación | Sesión + Laravel Breeze; roles con `RoleMiddleware` |
| Correo | Brevo (SMTP) para verificación y reseteo |
| Pruebas | Pest + PHPUnit |
| CI | GitHub Actions (PHP 8.5, Node 22, `npm ci`, `composer audit`) |
| Producción | Debian 13, Nginx, PHP-FPM, MariaDB, HTTPS con Certbot, NO-IP |

## 2. Flujo de una petición

```
Navegador
   │
   ▼
Nginx ──► public/index.php ──► Router
                                  │
                                  ▼
                        Middleware (auth, role, refugio.activo, verified)
                                  │
                                  ▼
                             Controlador
                            /            \
                    Servicio (opcional)   Vista Blade
                           │                   │
                           ▼                   ▼
                     Modelo Eloquent        HTML
                           │
                           ▼
                        MariaDB
```

**Ejemplo real — aceptar una solicitud:**

1. `PATCH /refugio/solicitudes/{solicitud}/aceptar` (grupo `auth` + `role:refugio`).
2. `SolicitudRefugioController@aceptar` verifica que la solicitud sea del refugio (403 si no).
3. Abre `DB::transaction`, actualiza solicitud, publicación y adopción, y cierra las demás solicitudes.
4. Redirige al listado con un mensaje `success`.

Las notificaciones in-app se guardan en la tabla `notifications` dentro del mismo request (no hay cola).

## 3. Capas y responsabilidades

| Capa | Hace | No hace |
|---|---|---|
| `routes/` | Define URLs, nombres y grupos por rol | Lógica ni consultas |
| `Middleware` | Autentica, autoriza por rol, bloquea refugios inactivos (`refugio.activo`) y exige email verificado (`verified`) | Reglas de negocio |
| `FormRequest` / `validate()` | Valida y normaliza entrada | Acceso a datos |
| Controlador | Orquesta, autoriza pertenencia, redirige | Consultas complejas ni cálculo de métricas |
| Servicio (`app/Services`) | Lógica reutilizable o multi-tabla | Recibir `Request` |
| Modelo (`app/Models`) | Relaciones, casts, scopes | HTTP, sesión o vistas |
| Vista (`resources/views`) | Presenta datos ya preparados | Consultas Eloquent |
| Notificación (`app/Notifications`) | Formatea el aviso y define el canal | Decidir cuándo se envía |

**Regla de tamaño:** controlador ≤ 50 líneas. Si se pasa, se extrae un servicio (ver `REGLAS_CODIGO.md`).

## 4. Estructura de carpetas

```
app/
  Http/Controllers/{Admin,Adoptante,Refugio,Auth}/
  Http/Middleware/RoleMiddleware.php
  Http/Requests/
  Models/            (9 modelos: incluye Especie y Raza)
  Services/          (EstadisticaService, CatalogoBackfill, FotoPublicacionService, BajaAdoptanteService, ReactivarAdoptanteService, BajaPublicacionService)
  Notifications/     (2 notificaciones)
resources/views/
  {admin,adoptante,refugio,auth,layouts,components}/
tests/
  Feature/           (reglas de negocio, HTTP + base)
  Unit/              (lógica pura)
docs/                (arquitectura, base, frontend, reglas, backlog)
```

## 5. Decisiones tomadas (y alternativas descartadas)

| Decisión | Por qué | Alternativa descartada |
|---|---|---|
| Monolito MVC | Equipo de 3, alcance acotado, un solo despliegue | Microservicios / API + SPA |
| Blade + Tailwind + Vite | Menos piezas, render en servidor, fácil de desplegar | SPA con Vue/React |
| MariaDB | Relacional, claves foráneas, transacciones | SQLite en producción |
| Eloquent (Active Record) | Menos indirección para un CRUD de este tamaño | Repository Pattern |
| Sesión + middleware | Web tradicional con roles | Tokens/API |
| Notificaciones in-app (tabla `notifications`) | Requisito del proyecto y simple de auditar | Email o push masivo |
| SoftDeletes en tablas con historial | Conservar solicitudes y adopciones | Borrado físico |
| GitFlow + PR + CI | Trazabilidad y revisión entre pares | Push directo a `main` |

## 6. Entornos y despliegue

| Entorno | Base de datos | Correo | Uso |
|---|---|---|---|
| Local | MariaDB (`adoptapp_db`) | `log` | Desarrollo |
| Testing | SQLite `:memory:` | `array` | `php artisan test` |
| Producción | MariaDB | Brevo (SMTP) | `https://adoptapp.sytes.net` |

**Flujo de despliegue:** push/PR → GitHub Actions (PHP 8.5, Node 22, SQLite, Vite, Pest) → merge a `develop` → deploy manual por SSH a la VM Debian (pull, `migrate --force`, `npm run build`, recarga de PHP-FPM/Nginx) → merge a `main` al cerrar la entrega.

**Infraestructura:** VM en Proxmox, Nginx delante de PHP-FPM, MariaDB local, certificado de Let's Encrypt y NO-IP para el dominio. Los backups diarios figuran en el plan de trabajo; hay que verificarlos en la VM.

## 7. Datos (resumen)

Nueve tablas: `users`, `adoptantes`, `refugios`, `publicaciones`, `solicitudes`, `adopciones`, `notifications`, `especies` y `razas` (más las de framework: `sessions`, `cache`, `jobs`).

- `publicaciones` referencia `especie_id` y `raza_id`; la FK compuesta `(raza_id, especie_id) → razas(id, especie_id)` impide mezclar una raza con otra especie.

- Publicación: `activa`, `completa`, `adoptada`, `baja`.
- Solicitud: `pendiente`, `en_entrevista`, `aceptada`, `cerrada`, `cancelada`.
- Adopción: `activa`, `cancelada`; estado de mascota: `adoptada`, `fallecida`, `robada`, `perdida`.

El detalle de columnas y relaciones está en `BASE_DE_DATOS.md`.

## 8. Deuda estructural actual

| Deuda | Efecto | HU |
|---|---|---|
| 5 controladores de dominio superan las 50 líneas (8 contando Breeze) | Lógica difícil de testear y reutilizar | HU-48 |
| No hay Policies | La autorización por pertenencia se repite en cada método | Futuro |
| Notificación al adoptante sin cablear | Resuelto: `SolicitudStatusNotification` en aceptar/revertir (HU-41) | HU-41 |
| Sin bandeja de notificaciones para el refugio | Resuelto: bandeja `/refugio/notificaciones` (HU-42) | HU-42 |
| Verificación de email no exigida | Resuelto: `MustVerifyEmail` + `verified` en solicitudes (HU-43) | HU-43 |
| Baja de adoptante con borrado físico | Resuelto: SoftDeletes + `BajaAdoptanteService` (HU-34/51) | HU-34 |
| Vista de admin de publicaciones ausente | Resuelto: panel admin con baja/restauración (HU-35) | HU-35 |
| Estados como strings sin enum | Riesgo de errores de tipeo | Refactor futuro |
| Seeder de admin con contraseña fija (`admin1234`) | Riesgo de seguridad en producción | Cambiar antes del deploy |
| `.env.example` con SQLite y el proyecto con MariaDB | Fricción en el onboarding; CI/seguridad resueltos en HU-49 | HU-49 |
| Solicitudes cerradas no se reabren; no hay re-solicitud | Resuelto: re-solicitud por estado activo, con lock (HU-46) | HU-46 |
| Cupo de 3 sin bloqueo de concurrencia | Dos requests simultáneos podrían superar el cupo | HU-39/40 |

## 9. Fuera de alcance

No incluye: API pública, aplicación móvil, pagos, chat interno, multi-idioma, modo oscuro ni microservicios. Si alguna se incorpora, se documenta como decisión nueva y se actualiza esta página.

## 10. Cómo agregar un módulo

1. Ruta en `routes/web.php` dentro del grupo del rol.
2. Método en el controlador del rol (≤ 50 líneas).
3. Vista en `resources/views/<rol>/<recurso>/`.
4. Test de la regla en `tests/Feature/`.
5. Entrada en el README y estado en BACKLOG/Jira.

El mapa «quiero hacer X → toco Y» está en `REGLAS_CODIGO.md`, sección 6.

## 11. Anexo: módulos y servicios recientes (HU-50/51/37/38/39)

### Catálogos de especie y raza (HU-50)

* **Modelo:** `especies` (1) → `razas` (N). `publicaciones` referencia `especie_id` y `raza_id`; la FK compuesta impide mezclar una raza con otra especie. En SQLite (tests) esa FK no se puede agregar a una tabla existente y la regla queda en `PublicacionRequest`.
* **Administración:** solo el admin; `Admin\EspecieController` y `Admin\RazaController` permiten crear, editar y activar/desactivar. No se borra lo que está en uso.
* **Presentación:** selects dependientes con Alpine, sin endpoint extra; la lista de razas se filtra por la especie elegida.
* **Datos viejos:** `CatalogoBackfill` traduce `Gaturro` → Gato/Mezcla, normaliza el sexo y convierte la edad a meses en la migración.

### Baja y reactivación de cuentas (HU-34/51)

* **Baja:** `BajaAdoptanteService` cancela solicitudes `pendiente`/`en_entrevista`, hace soft delete del perfil y del usuario en una transacción, y el controlador cierra la sesión. Lo usan `Adoptante\PerfilController` y el `ProfileController` de Breeze.
* **Reactivación:** `ReactivarAdoptanteService` restaura `users.deleted_at` y `adoptantes.deleted_at`; no toca solicitudes ni adopciones.
* **Accesos:** autoservicio en `/reactivar-cuenta` y admin en `/admin/adoptantes/baja`, con `onlyTrashed()`.
* **Seguridad:** error genérico para no filtrar el email; `throttle:6,1` en el POST.

### Baja de publicación (HU-37)

* `BajaPublicacionService` cierra las solicitudes `pendiente`/`en_entrevista` con el motivo de la baja, marca la publicación `baja` y aplica soft delete en una sola transacción.
* Lo usan el refugio (motivo elegido) y el admin (`Baja administrativa`). Las solicitudes ya resueltas no se modifican.
* El panel del adoptante carga la publicación con `withTrashed()` y muestra «Publicación dada de baja»/«Sin foto» si ya no está visible.

### Revertir adopción (HU-38)

* `SolicitudRefugioController@revertir` cancela la adopción, devuelve la solicitud a `pendiente` y recalcula la publicación.
* El estado es derivado: `activa` si hay menos de 3 solicitudes activas; `completa` si hay 3. Se bloquea la publicación con `lockForUpdate` para preparar HU-40.
* Las solicitudes `cerrada` al aceptar no se reabren. Si otra adopción activa sigue vigente, el estado de la publicación no se toca.

### Solicitud y cupo (HU-39)

* `SolicitudController@store` bloquea la publicación con `lockForUpdate`, cuenta las solicitudes `pendiente`/`en_entrevista`, valida duplicado y estado, crea la solicitud y, si llega a 3, la pasa a `completa` en la misma transacción.
* La notificación al refugio se envía solo si la solicitud se creó. SQLite no prueba concurrencia real; el lock queda listo para MariaDB.

### Aceptar solicitud (HU-40)

* `SolicitudRefugioController@aceptar` bloquea la solicitud y luego la publicación (`lockForUpdate`), revalida pertenencia, estado y disponibilidad, y rechaza si ya existe una adopción activa.
* Es idempotente: dos clics o dos requests simultáneos no crean dos adopciones ni dejan solicitudes huérfanas. El orden de locks es solicitud → publicación.
* La regla «una adopción activa por publicación» se garantiza en la aplicación; el índice parcial queda anotado para PostgreSQL.

### Bloqueo de refugios (HU-36)

* `EnsureRefugioActivo` se registra como `refugio.activo` y se aplica al grupo `/refugio/*`: si el usuario es refugio y su perfil tiene `activo = false`, responde 403.
* El login valida el mismo estado después de autenticar: cierra la sesión y devuelve el error «Tu cuenta de refugio está bloqueada».
* `Admin\RefugioController@toggleActivo` bloquea/desbloquea en una transacción: al bloquear despublica y cierra solicitudes; al desbloquear reactiva solo las publicaciones con el motivo del bloqueo.

### Notificaciones al adoptante (HU-41)

* `aceptar` y `revertir` notifican al adoptante con `SolicitudStatusNotification` (`aceptada`/`revertida`) después de que la transacción confirma.
* La notificación guarda `estado`, `mensaje`, `solicitud_id` y `publicacion_id`; el adoptante la ve en `/mi-perfil/notificaciones`.
* Si el perfil está dado de baja, `$solicitud->adoptante?->user?->notify(...)` no hace nada y el flujo continúa. Aceptar dos veces no duplica el aviso.

### Bandeja del refugio (HU-42)

* `Refugio\NotificacionController` lista `$request->user()->notifications()->paginate(10)` y el contador `unreadNotifications()`; el refugio ve solo las suyas.
* Marcar como leída usa `findOrFail` sobre la relación del usuario: una notificación ajena da 404.
* La campana de la navegación del refugio muestra el contador de no leídas y enlaza a la bandeja.

### Verificación de email (HU-43)

* `App\Models\User` implementa `MustVerifyEmail`; el trait por sí solo no alcanza porque Laravel comprueba `instanceof`.
* El registro dispara `Registered` y redirige a `verification.notice`; `solicitudes.store` lleva `verified`, así que un adoptante no verificado es redirigido y no crea la solicitud.
* Los refugios creados por el admin se marcan con `markEmailAsVerified()`. Los usuarios existentes con `email_verified_at` nulo conservan el acceso general; solo se les exige verificar para solicitar.

### Rechazo de solicitudes (HU-44)

* `SolicitudRefugioController@rechazar` valida pertenencia y motivo, bloquea solicitud/publicación y revalida el estado dentro de la transacción.
* La solicitud pasa a `rechazada` con `motivo_cierre`; se recalcula la publicación (`activa`/`completa`) y se notifica al adoptante con `SolicitudStatusNotification` (`rechazada`) después del commit.
* El estado `rechazada` se agregó al filtro del listado y al historial del adoptante; la solicitud no se borra.

### Entrevistas (HU-45)

* `SolicitudRefugioController@agendarEntrevista` valida pertenencia y `fecha_entrevista` (`date`, `after_or_equal:today`), bloquea la solicitud/publicación y solo permite `pendiente`/`en_entrevista`.
* La solicitud pasa a `en_entrevista` con la fecha; el adoptante la ve en su panel y recibe `SolicitudStatusNotification` (`en_entrevista`). Agendar no altera la publicación ni el cupo.
* Reprogramar reutiliza la misma acción y notifica con el nuevo horario.

### Re-solicitud después de cancelar/rechazar (HU-46)

* La regla pasó de un `unique(publicacion_id, adoptante_id)` a «una solicitud activa (`pendiente`/`en_entrevista`) por publicación y adoptante», validada dentro del lock de HU-39.
* La migración elimina el unique y agrega un índice simple en `publicacion_id` para sostener la FK en MariaDB; el `down()` restaura el unique.
* Las solicitudes canceladas/rechazadas/cerradas se conservan como historial; el cupo de 3 se sigue validando.

### Panel de adopciones (HU-47)

* `Refugio\AdopcionController@index` lista las adopciones con `whereHas('publicacion', refugio_id)` y eager loading de `publicacion` y `adoptante.user`, paginadas.
* `updateEstado` solo acepta adopciones `activa`; las canceladas quedan como historial de solo lectura.
* `Publicacion::adopciones()` es `hasMany` (antes `hasOne`, que devolvía una arbitraria); la vista usa null-safe por si el adoptante fue dado de baja.

### Servicios de solicitudes (HU-48)

* `SolicitudRefugioController` delega aceptar/revertir/rechazar/agendar en `AceptarSolicitudService`, `RevertirAdopcionService`, `RechazarSolicitudService` y `AgendarEntrevistaService`; el controlador valida la request, autoriza y redirige.
* `Adoptante\SolicitudController@store` usa `RegistrarSolicitudService` (lock, cupo, re-solicitud y notificación). `Admin\RefugioController@store` usa `CrearRefugioAction`.
* Cada servicio encapsula su transacción y devuelve un resultado; las notificaciones se envían después del commit.
