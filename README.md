# ADOPTAPP - Sistema Web de Adopción Responsable de Mascotas

Este proyecto es una plataforma web diseñada para centralizar la adopción de mascotas, conectando refugios con potenciales adoptantes mediante un proceso transparente y controlado.

## 🛠️ Stack Tecnológico
*   **Backend:** Laravel 13 (PHP 8.4+, CI con PHP 8.5)
*   **Frontend:** Blade + Tailwind CSS + Vite (Node 22)
*   **Base de Datos:** MariaDB
*   **Servidor:** Debian 13 (VM en Proxmox) + Nginx

## 🏗️ Arquitectura y Patrones de Diseño
El sistema sigue una arquitectura **Monolito MVC** (Modelo-Vista-Controlador). Se aplicaron los siguientes patrones:
*   **MVC:** Separación de responsabilidades entre la lógica de negocio (`app/Models`), la presentación (`resources/views`) y el control de peticiones (`app/Http/Controllers`).
*   **Active Record:** Implementado a través de Eloquent ORM, donde cada tabla de la base de datos tiene su clase representativa (ej. `Publicacion::all()`).
*   **Middleware (Cadena de Responsabilidad):** Uso de `RoleMiddleware` para interceptar peticiones HTTP y validar que el usuario tenga el rol adecuado (admin, refugio, adoptante) antes de acceder a rutas protegidas.
*   **Dependency Injection:** Uso nativo de Laravel para inyectar dependencias como `Request` o servicios en los controladores, facilitando el testing.

## 📋 Soluciones Implementadas (Historias de Usuario)

### Sprint 1: Fundaciones y Autenticación

**HU-01: Infraestructura**
Se configuró una máquina virtual con Debian 13, Nginx como servidor web, PHP 8.4 y MariaDB. Se implementó un firewall (UFW) restringiendo el acceso a puertos específicos.

**HU-02 y HU-03: Base de Datos y Control de Versiones**
Se diseñó un modelo relacional normalizado. Las tablas principales (`users`, `adoptantes`, `refugios`, `publicaciones`, `solicitudes`, `adopciones`) se crearon mediante **Migraciones** de Laravel para garantizar la portabilidad del esquema. Se utilizó Git con la estrategia de ramas `GitFlow` (`main`, `develop`, `dev/feature`).

**HU-04, HU-05 y HU-06: Autenticación y Roles**
*   Se instaló **Laravel Breeze** para el scaffolding de autenticación.
*   Se extendió el registro por defecto: mediante una **Transacción de Base de Datos (`DB::transaction`)**, al registrarse un usuario, se crean sus credenciales en `users` y su perfil (DNI, foto, dirección) en `adoptantes` de forma atómica.
*   Se implementó un **Middleware de roles** para proteger las rutas según el perfil.
*   **HU-36:** el login rechaza a un refugio con `activo = false` y las rutas `/refugio/*` pasan por el middleware `refugio.activo` (403).
*   Se configuró el SMTP de Brevo (en `.env`) para el envío de correos.
*   **HU-43:** la verificación de email está activa: `User` implementa `MustVerifyEmail`, el registro envía `VerifyEmail` y redirige a `/verify-email`; `solicitudes.store` exige `verified`; los refugios creados por el admin se marcan verificados.

### Sprint 2: Gestión de Refugios y Publicaciones

**HU-07: Edición de Perfil del Adoptante**
*   Se creó el controlador `Adoptante\PerfilController` (con métodos `edit` y `update`), respetando el principio de **Responsabilidad Única (SRP)**.
*   **Seguridad:** La regla de negocio impide modificar el DNI; el controlador solo actualiza alias, dirección, teléfono y foto.
*   **Manejo de Archivos:** Uso de `Storage::disk('public')` para guardar y reemplazar la foto de perfil en el servidor, en lugar de la base de datos.
*   **Deuda Técnica:** Si en el futuro se requiere cambiar la contraseña o email desde la misma vista, se deberá extender el `ProfileController` de Breeze o crear un Form Request específico.

**Patrones de Diseño Usados:**
1. **MVC:** Controlador (`PerfilController`), Modelo (`Adoptante`) y Vista (`edit.blade.php`).
2. **Active Record:** Uso de `$adoptante->save()` para persistir los cambios.
3. **Storage Pattern:** Abstracción del almacenamiento de archivos provista por Laravel.

**HU-09: Creación de Refugios por el Administrador**
*   **MVC (Model-View-Controller):** Se separó la lógica en un Controlador (`RefugioController`), dos Modelos (`User` y `Refugio`) y una Vista (`create.blade.php`).
*   **Transaction Script:** Se utilizó `DB::transaction()` en el método `store`. Este patrón garantiza que la creación del Usuario y del Refugio se ejecuten como una unidad atómica.
*   **Deuda Técnica:** Toda la lógica de negocio está en el Controlador (*Fat Controller*). Solución futura: implementar Patrón Service o Action.

**HU-11: Crear Publicación (Refugio)**
*   El refugio puede subir una foto y datos de la mascota.
*   **Storage Pattern:** Uso de `store('publicaciones', 'public')` para guardar la imagen en el disco.
*   **HU-50:** el tipo de animal y la raza se eligen del catálogo; la edad se carga como valor + unidad (meses o años).

**HU-14: Galería Pública de Mascotas**
*   Se creó el `HomeController` para manejar la página de inicio.
*   **Eager Loading:** `with(['refugio', 'especie', 'raza'])` para optimizar el rendimiento (evita el problema N+1).
*   **Paginación Nativa:** 12 ítems por página.
*   La vista se maquetó con **Tailwind CSS** usando CSS Grid (`grid-cols-1 md:grid-cols-4`).

**HU-15: Detalle de Publicación**
*   **Route Model Binding:** Captura la publicación directamente desde la URL.
*   Se aplicó una validación de seguridad en el controlador: si la publicación no está `activa`, devuelve un error 404.
*   Vista responsiva de dos columnas.

### Sprint 3: Solicitudes de Adopción

**HU-16: Creación de Solicitud de Adopción**
*   **Validaciones estrictas:** El adoptante no puede tener dos solicitudes activas para la misma publicación (sí puede reintentar tras cancelar/rechazar, HU-46), y una publicación no puede superar las 3 solicitudes activas.
*   **Transaction Script + Lock:** el conteo del cupo, la validación de duplicados y la creación van dentro de la misma transacción con la publicación bloqueada (`lockForUpdate`, HU-39); si es la tercera, se actualiza a `completa`. La notificación se envía solo si la solicitud se creó.

**HU-18: Ver Solicitudes del Adoptante**
*   Se creó el `DashboardController` para el perfil del adoptante.
*   **Eager Loading:** `with('publicacion')` para cargar los datos de las mascotas solicitadas sin consultas N+1.
*   La vista utiliza **Tailwind CSS** para las tarjetas de estado.

### Sprint 4: Flujo de Adopción y Notificaciones

**HU-19: Gestión de Solicitudes por Refugio**
*   Controlador `Refugio\SolicitudRefugioController` (`index` y `show`).
*   **Seguridad:** El refugio solo puede ver las solicitudes de sus propias publicaciones (403 si intenta ver una ajena).
*   **Eager Loading:** `with(['publicacion','adoptante.user'])` para evitar consultas N+1.

**HU-20: Aceptar Solicitud de Adopción**
*   Validación de pertenencia y estados (`pendiente` o `en_entrevista`).
*   **Transaction Script + Lock:** la transacción bloquea la solicitud y la publicación (`lockForUpdate`), revalida dentro y verifica que no exista otra adopción activa. Es idempotente: dos clics no crean dos adopciones (HU-40).
*   **HU-44:** el refugio puede rechazar una solicitud con motivo; queda `rechazada`, libera cupo (recalcula `activa`/`completa`) y notifica al adoptante.
*   **HU-45:** el refugio agenda o reprograma la entrevista (`en_entrevista` + `fecha_entrevista`), valida que no sea pasada y notifica al adoptante; agendar no cambia el cupo.

**HU-21: Revertir Adopción**
*   Validación de existencia de adopción `activa`.
*   **Transaction Script:** Cancela la adopción (`estado_adopcion='cancelada'`), devuelve la solicitud a `pendiente` y **recalcula** la publicación: `activa` si hay menos de 3 solicitudes activas, `completa` si ya hay 3.

**HU-22: Estado Post-Adopción de la Mascota**
*   Controlador `Refugio\AdopcionController@updateEstado`.
*   **HU-47:** panel `/refugio/adopciones` (solo las adopciones del refugio) con mascota, adoptante, fecha, estado de adopción y estado de la mascota; el cambio de estado solo se ofrece en adopciones activas.
*   **Seguridad:** Solo el refugio dueño de la publicación puede cambiar el estado (403 si es ajeno).
*   **Validación:** `Rule::in()` para aceptar solo los estados permitidos.

**HU-23 y HU-24: Notificaciones In-app**
*   Clases `NuevaSolicitudRecibida` y `SolicitudStatusNotification`.
*   Canales `database` de Laravel implementados para persistencia en tabla `notifications`.
*   Vistas responsivas con Tailwind CSS.
*   **HU-41:** el refugio notifica al adoptante al aceptar o revertir con `SolicitudStatusNotification` (`aceptada`/`revertida`), después del commit y con `solicitud_id`/`publicacion_id` en `data`. El rechazo con motivo se resolvió en HU-44.
*   **HU-42:** el refugio tiene su propia bandeja en `/refugio/notificaciones` (10 por página) con contador de no leídas, marcar como leída y aislamiento por usuario.
*   **HU-44:** el rechazo con motivo es real: estado `rechazada`, motivo en `motivo_cierre`, notificación `rechazada` al adoptante y liberación de cupo.

### Sprint 5: Panel Admin y Calidad

**HU-25: Purga de Notificaciones**
*   Trait `MassPrunable` en el modelo `Notification`.
*   Programación de tarea diaria `model:prune` en `routes/console.php` (Laravel 13).

**HU-26: Listado de Usuarios (Admin)**
*   `Admin\UsuarioController` (solo lectura).
*   Eager Loading (`with('user')`) y paginación de 15 ítems.

**HU-27: Gestión de Publicaciones (Admin)**
*   `Admin\PublicacionController`.
*   **SoftDeletes:** Uso de `withTrashed()` para ver publicaciones dadas de baja y `restore()` para recuperarlas.
*   Vista en `resources/views/admin/publicaciones/index.blade.php` (movida en HU-35) con tabla, badges de estado y formularios de acción.
*   **HU-35:** la baja administrativa guarda el motivo y aplica soft delete; restaurar una publicación en `baja` la deja `activa`, y una `adoptada` conserva su estado.

**HU-28: Dashboards de Estadísticas (Admin y Refugio)**
*   **Service Layer:** Creación de `EstadisticaService` (SRP) para centralizar las consultas de conteo.
*   **HU-48:** `AceptarSolicitudService`, `RevertirAdopcionService`, `RechazarSolicitudService`, `AgendarEntrevistaService`, `RegistrarSolicitudService` y `CrearRefugioAction`; los controladores solo validan/autorizan/redirigen.
*   **Dependency Injection:** Inyección del servicio en los controladores `Admin\DashboardController` y `Refugio\DashboardController`.
*   Vistas responsivas con tarjetas de métricas (Tailwind Grid).

**HU-31: Integración Continua (CI/CD)**
*   Pipeline con **GitHub Actions** (`.github/workflows/ci.yml`).
*   **Quality Gate:** Cada PR corre los tests de Pest en Ubuntu 24.04. Si los tests fallan o no se usa `RefreshDatabase`, el PR se bloquea.

---

## 🚀 Instalación en Local
1. Clonar el repositorio: `git clone ...`
2. Instalar dependencias: `composer install` y `npm install`
3. Copiar el entorno: `cp .env.example .env`
4. Generar clave: `php artisan key:generate`
5. Ejecutar migraciones: `php artisan migrate --seed`
6. Compilar frontend: `npm run build`
7. Levantar servidor: `php artisan serve`

## 🧪 Pruebas Automatizadas (Testing)
El proyecto utiliza **Pest PHP** para garantizar la calidad del código y validar las reglas de negocio.

### ¿Cómo ejecutar los tests?
Para correr **toda** la suite de pruebas (recomendado antes de hacer un commit o PR):
```bash
php artisan test
```

### Tests específicos
```bash
php artisan test --filter=NombreDelTest
php artisan test --filter=RegistroAdoptanteTest
```

### Cobertura de código
```bash
sudo apt install php8.4-pcov
php artisan test --coverage
```

## 🎨 Paleta de Colores Oficial (Branding ADOPTAPP)
El diseño visual del sistema se basa en el logotipo oficial, utilizando una interfaz con modo oscuro (Dark Mode) para resaltar los colores de la marca.

| Color | Código HEX | Clase Tailwind | Uso principal |
| :--- | :--- | :--- | :--- |
| Negro | #000000 | `bg-black` | Fondo de la barra de navegación y layouts. |
| Verde Menta | #6ee7b7 | `text-emerald-400` | Color principal de la marca, botones de acción (CTA) y enlaces. |
| Rojo Coral | #ef4444 | `text-red-500` | Alertas, errores y acentos visuales del perro. |
| Celeste | #38bdf8 | `text-sky-400` | Acentos visuales secundarios. |
| Amarillo | #fbbf24 | `text-amber-400` | Detalles y estados de advertencia. |

---

## 🤝 Guía para Nuevos Desarrolladores (Onboarding)

¡Bienvenido al equipo de ADOPTAPP! Para empezar a codificar, es **obligatorio** leer los siguientes documentos en la carpeta `/docs`:
1. `docs/ARQUITECTURA.md`: Entender el stack, los patrones de diseño y las reglas de escalabilidad (SOLID).
2. `docs/REGLAS_CODIGO.md`: Normas de comentarios y documentación.
3. `docs/GUIA_PRUEBAS.md`: Checklist de pruebas manuales por rol (para QA y compañeros).

### 🛠️ Flujo de trabajo por Historia de Usuario (HU)
Cada vez que tomes una HU de Jira/GitHub Projects, seguí este flujo estándar para no romper el sistema:
1. **Crear Rama:** `git checkout -b dev/nombre-tarea` desde `develop`.
2. **Backend (Lógica):** Crear el Controlador en `app/Http/Controllers/` y la lógica de base de datos.
3. **Frontend (Vistas):** Crear el archivo Blade en `resources/views/rol/entidad/` (ej: `admin/refugios/create.blade.php`).
4. **Rutas:** Registrar la ruta en `routes/web.php` (protegida por el Middleware correspondiente).
5. **Documentar:** Comentar el código explicando el patrón de diseño usado.
6. **Testing:** Si es lógica de negocio crítica, crear un test en Pest (`php artisan make:test --pest NombreTest`).
7. **PR:** Hacer Push y Pull Request a `develop`.

### HU-12: Edición de Publicación (Refugio)
**Solución Implementada:**
* Se añadieron los métodos `edit` y `update` al `Refugio\PublicacionController`.
* **Seguridad:** Se validó la pertenencia de la publicación (403 si el refugio intenta editar una mascota ajena).
* **Storage Pattern:** Si se sube una nueva foto, se elimina la anterior del disco para no acumular basura. Si no se sube foto, se conserva la existente.
* **Active Record:** Actualización de los campos de la publicación.

**Patrones de Diseño:**
1. **MVC:** Controlador (`PublicacionController`), Modelo (`Publicacion`), Vista (`edit.blade.php`).
2. **Active Record:** Uso de `$publicacion->save()`.
3. **Storage Pattern:** Abstracción del manejo de archivos.
4. **Route Model Binding:** Inyección automática de la `Publicacion` desde la URL.

### HU-08: Baja de Cuenta del Adoptante (corregida por HU-34)
**Solución Implementada:**
* Se agregó el método `destroy` al `Adoptante\PerfilController` para procesar la baja del usuario.
* **Transaction Script:** Se utilizó `DB::transaction` para garantizar la atomicidad del proceso: se cancelan las solicitudes activas del adoptante y luego se borra lógicamente su perfil y su cuenta de usuario.
* **SoftDeletes:** Se implementó el borrado lógico en los modelos `User` y `Adoptante` para no perder el historial de adopciones. La cuenta no se «recupera» automáticamente: el DNI y el email no se liberan y un nuevo registro con esos datos se rechaza.
* **Seguridad:** Se cerró la sesión del usuario (`Auth::logout()`) y se invalidó la sesión tras la baja.

**Patrones de Diseño:**
1. **SoftDeletes:** Trait de Laravel para borrado lógico.
2. **Transaction Script:** Uso de `DB::transaction` para asegurar la integridad de los datos.
3. **MVC:** Lógica en el Controlador y botón de acción en la Vista.

### HU-34 — Baja de cuenta sin pérdida de historial
- **Qué:** la baja del adoptante ahora es lógica en `users` y `adoptantes`; las solicitudes activas pasan a `cancelada` y las adopciones se conservan. Mientras está dada de baja no puede iniciar sesión; desde HU-51 puede reactivarla. No puede registrar el mismo DNI/email.
- **Patrón:** SoftDeletes + Transaction Script en `Adoptante\PerfilController@destroy`; logout después de la transacción.
- **Archivos:** `app/Models/User.php`, `app/Http/Controllers/Adoptante/PerfilController.php`, `database/migrations/2026_11_30_000000_add_soft_deletes_to_users_table.php`, `tests/Feature/BajaAdoptanteTest.php`.
- **Deuda:** resuelta en HU-51: `BajaAdoptanteService` unifica la baja del perfil y la de Breeze, y el admin ya ve el historial en “Dados de baja”.
- **Probar:** darse de baja desde `mi-perfil/perfil`, verificar que no se puede volver a entrar y que la solicitud quedó cancelada; correr `php artisan test --filter=BajaAdoptante`.

### HU-17: Cancelar Solicitud de Adopción
**Solución Implementada:**
* Se añadió el método `cancelar` al `Adoptante\SolicitudController`.
* **Seguridad:** Se validó que el adoptante solo pueda cancelar sus propias solicitudes (403 si intenta cancelar una ajena).
* **Regla de Negocio:** Solo se permite cancelar solicitudes en estado `pendiente`. Al cancelar, el estado cambia a `cancelada` y se registra el motivo.
* **Transaction Script:** Uso de `DB::transaction` para garantizar que, si la publicación había alcanzado el límite de 3 solicitudes (estado `completa`), al cancelar una, la publicación vuelva automáticamente al estado `activa` (liberando el cupo para otro adoptante).

**Patrones de Diseño:**
1. **Transaction Script:** Para coordinar la actualización de la solicitud y la publicación de forma atómica.
2. **Active Record:** Uso de `$solicitud->update()` y `$publicacion->update()`.
3. **MVC:** Lógica en el controlador y botón de acción en la vista del dashboard.

### HU-13: Baja de Publicación (Refugio)
**Solución Implementada:**
* Se añadió el método `destroy` al `Refugio\PublicacionController`.
* **Seguridad:** Se validó la pertenencia (403 si el refugio intenta borrar la mascota de otro).
* **Regla de Negocio:** Se solicita un "motivo de baja" antes de ocultar la publicación.
* **SoftDeletes:** La publicación no se elimina físicamente de la base de datos, sino que se marca con `deleted_at` para conservar el historial. El estado cambia a `baja`.
* **HU-37:** la baja también cierra las solicitudes `pendiente`/`en_entrevista` con el motivo «Publicación dada de baja por el refugio.»; las resueltas no se tocan.

**Patrones de Diseño:**
1. **SoftDeletes:** Para conservar el historial y permitir restauraciones (como hace el Admin en la HU-27).
2. **Active Record:** Uso de `update()` y `delete()` sobre el modelo.

### HU-10: Editar y Bloquear Refugios (Admin)
**Solución Implementada:**
* Se añadieron los métodos `edit`, `update` y `toggleActivo` al `Admin\RefugioController`.
* **Seguridad:** Solo el administrador puede acceder a estas rutas (middleware `role:admin`).
* **Regla de Negocio:** Al bloquear un refugio, todas sus publicaciones activas cambian automáticamente a estado `baja` con el motivo "Refugio bloqueado por el administrador" y se cierran sus solicitudes activas. Al desbloquear, se reactivan solo las publicaciones dadas de baja por ese motivo; las bajas legítimas conservan su estado.
* **Middleware + Transaction Script:** `EnsureRefugioActivo` bloquea `/refugio/*` y el login; `DB::transaction` coordina el estado del refugio, sus publicaciones y solicitudes.

**Patrones de Diseño:**
1. **Transaction Script:** Para coordinar la actualización del refugio y sus publicaciones.
2. **Active Record:** Uso de `update()` sobre el modelo `Refugio` y su relación `publicaciones()`.

### HU-49 — CI, PHP 8.5, Node 22 y dependencias
- **Qué:** el CI quedó fijado a PHP 8.5 y Node 22, con `npm ci`, `checkout@v5`, `setup-node` y `composer audit --locked`. Se actualizaron Laravel (13.44.1) y Symfony (8.2.0) para cerrar los advisories de noviembre 2026; `composer audit` y `npm audit` quedan limpios.
- **Patrón:** CI/CD (GitHub Actions) + gestión de dependencias; el workflow es la fuente de verdad de las versiones de PHP/Node.
- **Archivos:** `.github/workflows/ci.yml`, `composer.json`, `composer.lock`, `package.json`, `README.md`, `docs/CI.md`.
- **Deuda:** la máquina local y la VM siguen en PHP 8.4.28; hay que subirlas a 8.5 (no a 8.6: Laravel 13 solo soporta 8.3–8.5). El deploy no corre `composer audit`.
- **Probar:** abrir un PR a `develop` y ver el workflow (incluye `composer audit`, `npm audit`, Pint, `npm ci`, build y tests); localmente `composer audit`, `npm audit`, `npm ci`, `npm run build`, `php artisan test` y `./vendor/bin/pint --test`.

**Decisión:** se eligió PHP 8.5 porque es la última rama soportada por Laravel 13; PHP 8.6.0 es la última estable de PHP pero todavía no está soportada por el framework. Node 22 porque Vite 8 exige `^20.19.0 || >=22.12.0`. `npm ci` y `composer audit --locked` se agregaron para que el CI sea reproducible y falle ante un advisory. Ver [docs/CI.md](docs/CI.md).

### HU-50: Catálogos de tipo de animal y raza (Admin)
- **Qué:** el tipo de animal y la raza dejaron de ser texto libre. El admin administra `especies` y `razas` (crear, editar, activar/desactivar); el refugio elige ambos con un select dependiente y la raza es obligatoria. La edad se carga como valor + unidad (meses 1–11 o años 1–10) y se guarda en `edad_meses`; el tamaño es Pequeño/Mediano/Grande. La foto es única, se valida y se optimiza a 1600 px WebP.
- **Patrón:** Active Record + catálogo con FK; `PublicacionRequest` (FormRequest) valida la pertenencia raza → especie, edad, tamaño y foto; `CatalogoBackfill` y `FotoPublicacionService` (Service Layer) mapean los datos viejos y optimizan la imagen; Alpine para el select dependiente.
- **Archivos:** `app/Models/Especie.php`, `app/Models/Raza.php`, `app/Http/Requests/PublicacionRequest.php`, `app/Http/Controllers/Admin/EspecieController.php` y `RazaController.php`, `database/migrations/2026_11_30_010000_create_especies_table.php` (y las tres siguientes).
- **Deuda:** en SQLite no se agregan FKs a una tabla existente; la FK compuesta solo se crea en MariaDB y la regla queda también en el FormRequest. Para aceptar fotos de celular de 10 MB, PHP/Nginx deben permitir 12M/15M y `memory_limit=256M` (el código ya valida y redimensiona). El listado admin de publicaciones se resolvió en HU-35; queda para HU-48 extraer la lógica restante de `Refugio\PublicacionController`.
- **Probar:** entrar como admin a `/admin/especies` y `/admin/razas`, crear una raza para Gato, publicar como refugio eligiendo Gato + Carey, tamaño Mediano, edad 3 meses y una foto JPG/PNG/WebP de hasta 10 MB; probar Perro + Carey, una edad de 12 meses o 11 años, un tamaño inválido y un PDF como foto (todos deben fallar). Correr `php artisan test --filter='PublicacionTest|CatalogoTest'`.

### HU-35 — Panel admin de publicaciones
- **Qué:** `GET /admin/publicaciones` dejó de dar 500; el admin ve activas y dadas de baja, puede darlas de baja con motivo y restaurarlas. Al restaurar una `baja` vuelve a `activa`; una `adoptada` conserva su estado.
- **Patrón:** MVC + SoftDeletes + Transaction Script; `withTrashed()` en el listado y `restore()` con recomputo de estado.
- **Archivos:** `app/Http/Controllers/Admin/PublicacionController.php`, `resources/views/admin/publicaciones/index.blade.php`, `resources/views/admin/dashboard.blade.php`, `tests/Feature/Admin/PublicacionesAdminTest.php`.
- **Deuda:** el listado no filtra por estado ni busca, y el admin no puede editar los datos de la publicación (solo baja/restaura). Si crece, extraer filtros a un servicio (HU-48).
- **Probar:** entrar como admin a `/admin/publicaciones`, dar de baja una publicación y restaurarla; verificar que vuelve a la galería. Correr `php artisan test --filter=PublicacionesAdminTest`.

### HU-51 — Reactivación de cuenta e historial
- **Qué:** una cuenta de adoptante dada de baja puede reactivarse desde el login con email y contraseña, o desde el admin en “Dados de baja”. Se restauran usuario y perfil, pero no se resucitan solicitudes: las canceladas y las adopciones quedan como historial. Las dos bajas (perfil de adoptante y menú Perfil de Breeze) ahora usan el mismo servicio.
- **Patrón:** Service Layer + Transaction Script (`BajaAdoptanteService`, `ReactivarAdoptanteService`) + SoftDeletes; `withTrashed()` para buscar y restaurar; `onlyTrashed()` en el listado admin.
- **Archivos:** `app/Services/BajaAdoptanteService.php`, `app/Services/ReactivarAdoptanteService.php`, `app/Http/Controllers/Auth/ReactivarCuentaController.php`, `app/Http/Controllers/Admin/UsuarioController.php`, `app/Http/Controllers/ProfileController.php`, `app/Http/Controllers/Adoptante/PerfilController.php`, `resources/views/auth/reactivar-cuenta.blade.php`, `resources/views/admin/usuarios/adoptantes-baja.blade.php`, `tests/Feature/ReactivarCuentaTest.php`, `tests/Feature/Admin/AdoptantesBajaTest.php`.
- **Deuda:** la reactivación autoservicio es solo para adoptantes; un refugio o admin dado de baja por el menú Perfil necesita intervención del admin (HU-36/48). El listado de bajas no busca ni filtra.
- **Probar:** darse de baja, ir al login, “¿Diste de baja tu cuenta? Reactivala”, ingresar email/contraseña y verificar que vuelve el historial; como admin, entrar a `/admin/adoptantes/baja` y reactivar. Correr `php artisan test --filter='ReactivarCuentaTest|AdoptantesBajaTest'`.

### HU-37 — La baja de publicación cierra sus solicitudes
- **Qué:** cuando un refugio (o el admin) da de baja una publicación, sus solicitudes `pendiente`/`en_entrevista` pasan a `cerrada` con el motivo de la baja. Las `aceptada`, `cancelada`, `cerrada` y `rechazada` conservan su estado y motivo. El panel del adoptante muestra la solicitud como cerrada y no como pendiente.
- **Patrón:** Service Layer + Transaction Script (`BajaPublicacionService`): cierre masivo de solicitudes, estado `baja` y soft delete en una sola transacción. Se usa `update()` masivo porque no hay eventos por fila.
- **Archivos:** `app/Services/BajaPublicacionService.php`, `app/Http/Controllers/Refugio/PublicacionController.php`, `app/Http/Controllers/Admin/PublicacionController.php`, `app/Http/Controllers/Adoptante/DashboardController.php`, `resources/views/adoptante/dashboard.blade.php`, `tests/Feature/BajaPublicacionTest.php`.
- **Deuda:** la publicación se puede restaurar (HU-35), pero las solicitudes cerradas no se reabren; volver a solicitar tras una cancelación/cierre se resolvió en HU-46.
- **Probar:** dar de baja una publicación con solicitudes pendientes y verificar que pasan a `cerrada`; abrir el panel del adoptante y ver que ya no dice «Pendiente». Correr `php artisan test --filter='BajaPublicacionTest|PublicacionesAdminTest'`.

### HU-38 — Revertir adopción deja la mascota disponible
- **Qué:** al revertir una adopción, la publicación vuelve a `activa` (visible en la galería y con cupo) en lugar de quedar en `completa` sin solicitudes activas. Si ya hay 3 activas queda `completa`. Las solicitudes cerradas al aceptar no se reabren y, si otra adopción activa sigue vigente, no se toca el estado.
- **Patrón:** Transaction Script + estado derivado + `lockForUpdate` en la publicación; el estado se recalcula contando solicitudes `pendiente`/`en_entrevista`, no se fija a mano.
- **Archivos:** `app/Http/Controllers/Refugio/SolicitudRefugioController.php`, `tests/Feature/RevertirAdopcionTest.php`.
- **Deuda:** las solicitudes `cerrada` no se reabren; volver a solicitar después de un cierre se resolvió en HU-46. Extraer `RevertirAdopcionService` para bajar el controlador de 50 líneas queda para HU-48.
- **Probar:** aceptar una solicitud, revertir la adopción y verificar que la publicación aparece en la galería, su detalle responde 200 y otro adoptante puede solicitar. Correr `php artisan test --filter=RevertirAdopcionTest`.

### HU-39 — Cupo de 3 a prueba de concurrencia
- **Qué:** el conteo de solicitudes activas, la validación de duplicados, la creación y el paso a `completa` ocurren dentro de una transacción con la publicación bloqueada (`lockForUpdate`). Dos requests simultáneos ya no pueden crear una cuarta solicitud. La notificación al refugio se envía solo si la solicitud se creó.
- **Patrón:** Transaction Script + `lockForUpdate`; el bloqueo serializa el cupo por publicación. El estado se decide con el conteo leído dentro de la transacción, no antes.
- **Archivos:** `app/Http/Controllers/Adoptante/SolicitudController.php`, `tests/Feature/CrearSolicitudTest.php`.
- **Deuda:** SQLite no permite probar concurrencia real; el test verifica que el conteo corre dentro de la transacción y el lock queda listo para MariaDB. La re-solicitud después de una cancelación/cierre se resolvió en HU-46.
- **Probar:** con 2 activas, la tercera deja la publicación `completa`; con 3, la cuarta se rechaza sin crear nada; una publicación no activa y un duplicado también se rechazan. Correr `php artisan test --filter=CrearSolicitudTest`.

### HU-40 — Aceptar solicitud sin dobles adopciones
- **Qué:** aceptar una solicitud es idempotente y seguro ante dobles clics o requests simultáneos. La transacción bloquea solicitud y publicación, revalida estado/disponibilidad y rechaza si ya hay una adopción activa; crea exactamente una adopción y cierra las demás solicitudes activas.
- **Patrón:** Transaction Script + Pessimistic Locking (`lockForUpdate`) + idempotencia; orden de locks solicitud → publicación. Una adopción activa por publicación se garantiza en la aplicación (no hay índice parcial portable entre MariaDB y SQLite).
- **Archivos:** `app/Http/Controllers/Refugio/SolicitudRefugioController.php`, `tests/Feature/AceptarSolicitudTest.php`.
- **Deuda:** el índice único parcial `WHERE estado_adopcion = 'activa'` queda anotado para PostgreSQL; en MariaDB/SQLite se compensa con el lock. Extraer `AceptarSolicitudService` sigue en HU-48.
- **Probar:** aceptar una solicitud, volver a aceptarla y verificar que hay una sola adopción; intentar aceptar otra solicitud de una publicación ya adoptada; con una solicitud cancelada/cerrada debe dar error. Correr `php artisan test --filter=AceptarSolicitudTest`.

### HU-36 — Bloqueo real de refugios
- **Qué:** bloquear un refugio ahora tiene efecto real: no puede iniciar sesión, no puede entrar a `/refugio/*` y no puede publicar. Al bloquear, sus publicaciones activas pasan a `baja` y sus solicitudes activas a `cerrada`. Al desbloquear, se reactivan solo las publicaciones dadas de baja por el bloqueo; las bajas legítimas no se tocan.
- **Patrón:** Middleware (`EnsureRefugioActivo`) + Transaction Script; validación en el login además del middleware (defensa en profundidad). El `activo` del refugio se castea a boolean.
- **Archivos:** `app/Http/Middleware/EnsureRefugioActivo.php`, `bootstrap/app.php`, `routes/web.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `app/Http/Controllers/Admin/RefugioController.php`, `app/Models/Refugio.php`, `tests/Feature/BloquearRefugioTest.php`.
- **Deuda:** el login bloqueado muestra el error genérico de credenciales salvo el mensaje específico; no hay desbloqueo automático por tiempo. El middleware solo cubre `/refugio/*`; el admin sigue viendo el listado con la etiqueta «Bloqueado».
- **Probar:** bloquear un refugio, intentar entrar a `/refugio/dashboard` (403) y loguearse (error); desbloquear y verificar que la publicación vuelve a `activa` y una baja por «Falleció» sigue igual. Correr `php artisan test --filter=BloquearRefugioTest`.

### HU-41 — Avisar al adoptante cuando aceptan o revierten
- **Qué:** al aceptar una solicitud o revertir una adopción, el adoptante recibe una notificación in-app real (`aceptada`/`revertida`) con el mensaje y los IDs para enlazar. Se envía después del commit; si el adoptante fue dado de baja, no se notifica y el flujo no se rompe. Aceptar dos veces no duplica el aviso.
- **Patrón:** Notification + `afterCommit`; null-safe (`?->user`); integración en el controlador después de `DB::transaction`.
- **Archivos:** `app/Http/Controllers/Refugio/SolicitudRefugioController.php`, `app/Notifications/SolicitudStatusNotification.php`, `tests/Feature/AceptarSolicitudTest.php`, `tests/Feature/RevertirAdopcionTest.php`.
- **Deuda:** el rechazo con motivo y la bandeja del refugio se resolvieron en HU-44/HU-42. Las solicitudes cerradas automáticamente no notifican (decisión de negocio).
- **Probar:** aceptar una solicitud y ver la notificación en `/mi-perfil/notificaciones`; revertir y ver la de `revertida`. Correr `php artisan test --filter='AceptarSolicitudTest|RevertirAdopcionTest'`.

### HU-42 — Bandeja de notificaciones del refugio
- **Qué:** el refugio ve las notificaciones que ya se le guardaban (`NuevaSolicitudRecibida`) en `/refugio/notificaciones`, paginadas de a 10, con contador de no leídas y botón «Marcar como leída». Solo ve las propias; marcar una ajena da 404 y un adoptante recibe 403.
- **Patrón:** MVC + Active Record (relaciones polimórficas `notifications()`/`unreadNotifications()`); `findOrFail` sobre la relación del usuario para aislar.
- **Archivos:** `app/Http/Controllers/Refugio/NotificacionController.php`, `routes/web.php`, `resources/views/refugio/notificaciones/index.blade.php`, `resources/views/layouts/navigation.blade.php`, `tests/Feature/NotificacionesRefugioTest.php`.
- **Deuda:** la campana consulta el contador en cada request de la navegación; si crece, cachear/optimizar. No hay marcar-todas-como-leídas ni filtros.
- **Probar:** crear una solicitud real, entrar al refugio y ver la campana con 1; abrir la bandeja, marcar como leída y ver que baja el contador; intentar con otro refugio (404) y con un adoptante (403). Correr `php artisan test --filter=NotificacionesRefugioTest`.

### HU-43 — Verificación de email activa
- **Qué:** al registrarse se envía el correo de verificación y la cuenta queda pendiente; las solicitudes de adopción exigen email verificado. Los refugios y admins creados por el admin se consideran verificados de origen. Un adoptante no verificado puede ver la galería y su perfil, pero no solicitar.
- **Patrón:** contrato `MustVerifyEmail` (no solo el trait) + middleware `verified` + evento `Registered` → `VerifyEmail`. El redirect del registro va a `verification.notice`; el reenvío queda en `/verify-email`.
- **Archivos:** `app/Models/User.php`, `routes/web.php`, `app/Http/Controllers/Auth/RegisteredUserController.php`, `app/Http/Controllers/Admin/RefugioController.php`, `tests/Feature/Auth/RegistrationTest.php`, `tests/Feature/RegistroAdoptanteTest.php`, `tests/Feature/Admin/CrearRefugioTest.php`.
- **Deuda:** los usuarios existentes con `email_verified_at` nulo conservan su acceso general; si quieren solicitar, deben verificar. No se fuerza la verificación en todas las rutas para no bloquear el perfil.
- **Probar:** registrarse y ver el correo en `storage/logs/laravel.log` (o Mailpit), luego abrir `/verify-email`; intentar solicitar sin verificar (redirige) y después de verificar (crea). Correr `php artisan test --filter='RegistrationTest|RegistroAdoptanteTest|EmailVerificationTest|CrearRefugioTest'`.

### HU-44 — Rechazo de solicitudes con motivo
- **Qué:** el refugio dueño puede rechazar una solicitud `pendiente`/`en_entrevista` con un motivo obligatorio. Queda en `rechazada` con `motivo_cierre`, conserva el historial, libera cupo (recalcula la publicación a `activa`/`completa`) y el adoptante recibe una notificación `rechazada` con el motivo.
- **Patrón:** Transaction Script + `lockForUpdate` + recálculo de estado + Notification `afterCommit`. La solicitud no se borra; no se puede aceptar después.
- **Archivos:** `app/Http/Controllers/Refugio/SolicitudRefugioController.php`, `routes/web.php`, `resources/views/refugio/solicitudes/show.blade.php`, `resources/views/refugio/solicitudes/index.blade.php`, `resources/views/adoptante/dashboard.blade.php`, `tests/Feature/RechazarSolicitudTest.php`.
- **Deuda:** el motivo no se muestra en el listado del refugio (sí en la ficha y en el panel del adoptante). Rechazar no reabre solicitudes cerradas; la re-solicitud se resolvió en HU-46.
- **Probar:** rechazar una solicitud con motivo y ver el estado/motivo en la ficha y en el panel del adoptante; con una publicación `completa` verificar que vuelve a `activa`; sin motivo debe fallar. Correr `php artisan test --filter=RechazarSolicitudTest`.

### HU-45 — Agendar entrevista (`en_entrevista` + fecha)
- **Qué:** el refugio dueño pasa una solicitud `pendiente` a `en_entrevista` con fecha y hora, o reprograma una que ya está en entrevista. La fecha es obligatoria, no puede ser pasada, se guarda en `solicitudes.fecha_entrevista` y el adoptante la ve en su panel y recibe una notificación `en_entrevista`. Agendar no cambia el estado de la publicación ni el cupo.
- **Patrón:** MVC + validación de fechas (`date`, `after_or_equal:today`) + Transaction Script + Notification; `fecha_entrevista` casteada a `datetime`.
- **Archivos:** `app/Models/Solicitud.php`, `app/Http/Controllers/Refugio/SolicitudRefugioController.php`, `routes/web.php`, `resources/views/refugio/solicitudes/show.blade.php`, `resources/views/adoptante/dashboard.blade.php`, `tests/Feature/EntrevistaSolicitudTest.php`.
- **Deuda:** no hay recordatorio automático antes de la entrevista; la reprogramación notifica de nuevo (decisión: sí, con el nuevo horario). La zona horaria depende de `APP_TIMEZONE`.
- **Probar:** agendar una solicitud pendiente con fecha futura y ver el estado/fecha; reprogramar; con fecha pasada debe fallar; una solicitud aceptada no se agenda. Correr `php artisan test --filter=EntrevistaSolicitudTest`.

### HU-46 — Volver a solicitar tras cancelar o rechazar
- **Qué:** un adoptante con una solicitud `cancelada`, `rechazada` o `cerrada` puede volver a postularse a la misma publicación si hay cupo. Solo se bloquea si ya tiene una solicitud `pendiente`/`en_entrevista`. El historial de intentos se conserva y el cupo se sigue validando con el lock de HU-39.
- **Patrón:** unicidad a nivel aplicación por estado activo + lock; se eliminó el `unique(publicacion_id, adoptante_id)` de la base (no portable con estados). Se agregó un índice simple en `publicacion_id` para sostener la FK de MariaDB.
- **Archivos:** `database/migrations/2026_12_01_000000_drop_unique_from_solicitudes.php`, `app/Http/Controllers/Adoptante/SolicitudController.php`, `tests/Feature/CrearSolicitudTest.php`.
- **Deuda:** sin índice parcial portable entre MariaDB/SQLite; el lock cubre la concurrencia. En PostgreSQL se podría agregar un unique parcial `WHERE estado IN (...)`.
- **Probar:** cancelar una solicitud y volver a solicitar (2 filas); rechazar y reintentar; con una activa debe seguir rechazando; con 3 activas debe rechazar por cupo. La migración se probó con `migrate` y `migrate:rollback` en MariaDB. Correr `php artisan test --filter=CrearSolicitudTest`.

### HU-47 — Panel de adopciones del refugio
- **Qué:** el refugio ve sus adopciones en `/refugio/adopciones`, con mascota, adoptante, fecha, estado de la adopción y estado de la mascota. Puede cambiar el estado de la mascota solo si la adopción está `activa`; las canceladas se muestran en modo lectura. Hay link en el dashboard (con contador) y en la navegación.
- **Patrón:** MVC + Eager Loading (`publicacion.especie`, `publicacion.raza`, `adoptante.user`) + paginación; `Publicacion::adopciones()` pasó de `hasOne` a `hasMany`; null-safe para adoptantes dados de baja.
- **Archivos:** `app/Http/Controllers/Refugio/AdopcionController.php`, `app/Models/Publicacion.php`, `app/Models/Adopcion.php`, `routes/web.php`, `resources/views/refugio/adopciones/index.blade.php`, `resources/views/refugio/dashboard.blade.php`, `resources/views/layouts/navigation.blade.php`, `tests/Feature/AdopcionesRefugioTest.php`.
- **Deuda:** no hay filtros por estado ni búsqueda; el listado no muestra el motivo de cancelación. `AdopcionController` sigue con la lógica de estado en el controlador (HU-48).
- **Probar:** entrar como refugio a `/refugio/adopciones`, ver solo sus adopciones, cambiar el estado de una activa y verificar que una cancelada no ofrece el formulario. Correr `php artisan test --filter=AdopcionesRefugioTest`.

### HU-48 — Servicios para la regla de 50 líneas
- **Qué:** se extrajeron las reglas de negocio de los controladores grandes a servicios con un único método público: aceptar/revertir/rechazar/agendar entrevista, registrar solicitud y crear refugio. Los tests no cambiaron de aserciones; 165 verdes.
- **Patrón:** Service Layer + Transaction Script + Lock; el controlador valida HTTP, autoriza y redirige; la transacción y la notificación viven en el servicio.
- **Archivos:** `app/Services/Solicitudes/*`, `app/Services/Refugios/CrearRefugioAction.php`, `app/Http/Controllers/Refugio/SolicitudRefugioController.php`, `app/Http/Controllers/Adoptante/SolicitudController.php`, `app/Http/Controllers/Admin/RefugioController.php`.
- **Deuda:** `SolicitudRefugioController` (123) y `Admin\RefugioController` (126) siguen sobre 50 porque incluyen listado/formularios; `PublicacionController` (148) y `PerfilController` (87) todavía tienen la lógica de alta/edición en el controlador. El siguiente paso es extraer `CrearPublicacionService`/`ActualizarPerfilService` o aceptar la excepción para métodos de presentación.
- **Probar:** correr `php artisan test` (165) y `./vendor/bin/pint --test`; comparar `wc -l` de los controladores.

### UI — Correcciones de carga
- **Qué:** títulos y labels legibles en auth (tarjeta clara + `font-semibold`); ojo para mostrar/ocultar contraseña y doble escritura en las altas (registro, reset, perfil y alta de refugio); `/dashboard` redirige al panel del rol y se quitó el link “Dashboard” que se duplicaba; las fotos del landing y del detalle usan `object-contain` para no recortarse; patitas animadas en la franja verde; validación de subida reforzada (publicaciones 10 MB + mimes/dimensiones; perfil/registro 2 MB + mimes).
- **Archivos:** `resources/views/components/password-input.blade.php`, `resources/views/auth/*`, `resources/views/layouts/guest.blade.php`, `resources/views/layouts/navigation.blade.php`, `routes/web.php`, `resources/views/welcome.blade.php`, `resources/views/publicaciones/show.blade.php`, `resources/css/app.css`, `tests/Feature/DashboardRedirectTest.php`.
- **Probar:** `/login` y `/register` (ojo + doble contraseña); entrar a `/dashboard` y ver que va al panel del rol; landing con fotos completas y patitas; intentar subir un archivo >10 MB (debe rechazarse). Correr `php artisan test`.
