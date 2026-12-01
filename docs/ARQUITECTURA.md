# Arquitectura y Patrones de ADOPTAPP

## 1. Stack y Estructura
* **Framework:** Laravel 13 (PHP 8.4).
* **Frontend:** Blade + Tailwind CSS (Modo oscuro/claro).
* **Base de Datos:** MariaDB.
* **Autenticación:** Laravel Breeze.
* **Roles:** Admin (creado por seeder), Refugio (creado por admin), Adoptante (registro libre).

## 2. Patrones de Diseño Obligatorios
Todo código nuevo debe alinearse a estos patrones:
* **MVC:** La lógica siempre va en el Controlador, los datos en el Modelo y la vista en Blade. NUNCA escribir consultas SQL crudas en las vistas.
* **Active Record:** Usar Eloquent (ej: `User::create()`, `Publicacion::where(...)`). No usar `DB::select()` a menos que sea estrictamente necesario.
* **Transaction Script:** Si una acción afecta a más de una tabla, usar `DB::transaction()`. Ejemplo: crear un usuario y su perfil a la vez.
* **Middleware:** Las rutas deben protegerse por roles usando `role:admin`, `role:refugio`, `role:adoptante`.
* **Service Layer:** La lógica reutilizable vive en `app/Services/` (hoy `EstadisticaService`, `CatalogoBackfill`, `FotoPublicacionService`, `BajaAdoptanteService`, `ReactivarAdoptanteService` y `BajaPublicacionService`). Si un controlador supera las 50 líneas, extraer la lógica a un servicio.

## 3. Principios SOLID aplicados
* **SRP (Responsabilidad Única):** Cada clase debe hacer una sola cosa. Si el controlador hace validación + envío de correo + guardado, separar en `FormRequests` y `Notifications`.
* **OCP (Abierto/Cerrado):** Para agregar un nuevo estado (ej: una mascota "en tratamiento"), usar Enums y no modificar la estructura de la base de datos de forma destructiva.

## 4. Reglas de Escalabilidad y Seguridad
* **Validación:** SIEMPRE usar `$request->validate()` o FormRequests antes de tocar la base de datos.
* **CSRF:** Incluir `@csrf` en todos los formularios.
* **Archivos:** Las fotos van a `storage/app/public/`, NUNCA a la base de datos.
* **Responsive:** Usar clases de Tailwind `md:`, `lg:`, `flex`, `grid` para que se vea bien en celulares.

## 5. Catálogos de especie y raza (HU-50)

* **Modelo:** `especies` (1) → `razas` (N). `publicaciones` referencia `especie_id` y `raza_id`; la FK compuesta `(raza_id, especie_id) → razas(id, especie_id)` impide mezclar una raza con otra especie. En SQLite (tests) esa FK no se puede agregar a una tabla existente y la regla queda en `PublicacionRequest`.
* **Administración:** solo el admin; `Admin\EspecieController` y `Admin\RazaController` permiten crear, editar y activar/desactivar. No se borra lo que está en uso.
* **Presentación:** selects dependientes con Alpine, sin endpoint extra; la lista de razas se filtra por la especie elegida.
* **Datos viejos:** `CatalogoBackfill` (Service Layer) traduce `Gaturro` → Gato/Mezcla, normaliza el sexo y convierte la edad a meses en la migración.
* **Decisión:** se prefirió catálogo en tablas antes que enum o texto libre para que el admin agregue razas sin un deploy y para no repetir el dato. Con una raza por publicación el modelo queda en 3NF/BCNF; 4NF solo aplicaría si se aceptaran varias razas o fotos.

## 6. Baja y reactivación de cuentas (HU-34 / HU-51)

* **Baja:** `BajaAdoptanteService` centraliza la baja de una cuenta. Si el usuario tiene perfil de adoptante, cancela las solicitudes `pendiente`/`en_entrevista`, hace soft delete del perfil y del usuario en una transacción, y después el controlador cierra la sesión. Lo usan tanto `Adoptante\PerfilController` como el `ProfileController` de Breeze.
* **Reactivación:** `ReactivarAdoptanteService` restaura `users.deleted_at` y `adoptantes.deleted_at` en una transacción. No toca solicitudes ni adopciones: las canceladas y las adopciones quedan como historial.
* **Accesos:** autoservicio en `/reactivar-cuenta` (email + contraseña, solo adoptantes) y admin en `/admin/adoptantes/baja`, con `onlyTrashed()` y las adopciones de cada ficha.
* **Seguridad:** el mensaje de error es genérico para no filtrar si el email existe; el POST tiene `throttle:6,1`.

## 7. Baja de publicación (HU-37)

* `BajaPublicacionService` cierra las solicitudes `pendiente`/`en_entrevista` con el motivo de la baja, marca la publicación `baja` y aplica soft delete en una sola transacción.
* Lo usan el refugio (motivo elegido) y el admin (`Baja administrativa`). Las solicitudes ya resueltas no se modifican.
* El panel del adoptante carga la publicación con `withTrashed()` y muestra «Publicación dada de baja»/«Sin foto» si ya no está visible.

## 8. Revertir adopción (HU-38)

* `SolicitudRefugioController@revertir` cancela la adopción, devuelve la solicitud a `pendiente` y recalcula la publicación.
* El estado es derivado: `activa` si hay menos de 3 solicitudes `pendiente`/`en_entrevista`; `completa` si hay 3. Se bloquea la publicación con `lockForUpdate` para preparar HU-40.
* Las solicitudes `cerrada` al aceptar no se reabren. Si otra adopción activa sigue vigente, el estado de la publicación no se toca.
