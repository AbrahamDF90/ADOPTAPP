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
| CI | GitHub Actions |
| Producción | Debian 13, Nginx, PHP-FPM, MariaDB, HTTPS con Certbot, NO-IP |

## 2. Flujo de una petición

```
Navegador
   │
   ▼
Nginx ──► public/index.php ──► Router
                                  │
                                  ▼
                        Middleware (auth, role)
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
| `Middleware` | Autentica y autoriza por rol | Reglas de negocio |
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
  Models/            (7 modelos)
  Services/          (1 servicio: EstadisticaService)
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

**Flujo de despliegue:** push/PR → GitHub Actions (PHP 8.4, SQLite, Vite, Pest) → merge a `develop` → deploy manual por SSH a la VM Debian (pull, `migrate --force`, `npm run build`, recarga de PHP-FPM/Nginx) → merge a `main` al cerrar la entrega.

**Infraestructura:** VM en Proxmox, Nginx delante de PHP-FPM, MariaDB local, certificado de Let's Encrypt y NO-IP para el dominio. Los backups diarios figuran en el plan de trabajo; hay que verificarlos en la VM.

## 7. Datos (resumen)

Siete tablas: `users`, `adoptantes`, `refugios`, `publicaciones`, `solicitudes`, `adopciones` y `notifications` (más las de framework: `sessions`, `cache`, `jobs`).

- Publicación: `activa`, `completa`, `adoptada`, `baja`.
- Solicitud: `pendiente`, `en_entrevista`, `aceptada`, `cerrada`, `cancelada`.
- Adopción: `activa`, `cancelada`; estado de mascota: `adoptada`, `fallecida`, `robada`, `perdida`.

El detalle de columnas y relaciones está en `BASE_DE_DATOS.md`.

## 8. Deuda estructural actual

| Deuda | Efecto | HU |
|---|---|---|
| 5 controladores de dominio superan las 50 líneas (8 contando Breeze) | Lógica difícil de testear y reutilizar | HU-48 |
| No hay Policies | La autorización por pertenencia se repite en cada método | Futuro |
| Notificación al adoptante sin cablear | El aviso nunca llega | HU-41 |
| Sin bandeja de notificaciones para el refugio | Los avisos se acumulan sin leerse | HU-42 |
| Verificación de email no exigida | Cualquiera opera sin verificar | HU-43 |
| Baja de adoptante con borrado físico | Se pierde el historial y queda una cuenta zombi | HU-34 |
| Vista de admin de publicaciones ausente | `/admin/publicaciones` devuelve 500 | HU-35 |
| Estados como strings sin enum | Riesgo de errores de tipeo | Refactor futuro |
| Seeder de admin con contraseña fija (`admin1234`) | Riesgo de seguridad en producción | Cambiar antes del deploy |
| `.env.example` con SQLite y el proyecto con MariaDB | Fricción en el onboarding | HU-49 |

## 9. Fuera de alcance

No incluye: API pública, aplicación móvil, pagos, chat interno, multi-idioma, modo oscuro ni microservicios. Si alguna se incorpora, se documenta como decisión nueva y se actualiza esta página.

## 10. Cómo agregar un módulo

1. Ruta en `routes/web.php` dentro del grupo del rol.
2. Método en el controlador del rol (≤ 50 líneas).
3. Vista en `resources/views/<rol>/<recurso>/`.
4. Test de la regla en `tests/Feature/`.
5. Entrada en el README y estado en BACKLOG/Jira.

El mapa «quiero hacer X → toco Y» está en `REGLAS_CODIGO.md`, sección 6.
