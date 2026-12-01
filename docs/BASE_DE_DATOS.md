# Esquema de Base de Datos (MariaDB)

El sistema usa **SoftDeletes** (borrado lógico) en las tablas que requieren historial: `users` (HU-34), `adoptantes`, `refugios`, `publicaciones` y `solicitudes`. Una cuenta dada de baja conserva su fila y su historial; el email y el DNI no se liberan.

> **HU-50:** el tipo de animal y la raza dejaron de ser texto libre. Ahora son catálogos (`especies` y `razas`) administrados por el admin, con FK compuesta para que una raza no pueda pertenecer a otra especie.
>
> **HU-51:** la reactivación restaura `users.deleted_at` y `adoptantes.deleted_at` en una transacción. No resucita solicitudes; las canceladas y las adopciones quedan como historial.

## 1. Tabla `users` (Credenciales)
* `id`, `name`, `email` (único), `password`, `role` (`admin`, `refugio`, `adoptante`, default `adoptante`).
* `email_verified_at`, `remember_token`, `created_at`, `updated_at`, `deleted_at` (soft delete, HU-34).
* **Verificación (HU-43):** el registro deja `email_verified_at` nulo hasta que el usuario confirma el correo; los refugios creados por el admin lo setean al crearse. Los usuarios existentes con `email_verified_at` nulo mantienen su acceso general, pero deben verificar para crear solicitudes.

## 2. Tabla `adoptantes` (Perfil)
* `id`, `user_id` (FK `users`, cascade), `dni` (único, 8 dígitos), `alias`, `direccion`, `telefono`.
* `foto` (ruta en `storage/app/public`), `created_at`, `updated_at`, `deleted_at`.

## 3. Tabla `refugios` (Perfil)
* `id`, `user_id` (FK `users`, cascade), `nombre`, `ubicacion`, `direccion`, `telefono`.
* `activo` (boolean), `created_at`, `updated_at`, `deleted_at`.

## 4. Tabla `especies` (Catálogo, HU-50)
* `id`, `nombre` (único), `activo` (boolean, default `true`), `created_at`, `updated_at`.
* Solo el admin crea, edita o desactiva. No se borra una especie en uso.
* Seeder/migración inicial: Perro, Gato, Conejo y Otro.

## 5. Tabla `razas` (Catálogo, HU-50)
* `id`, `especie_id` (FK `especies`, `restrictOnDelete`), `nombre`, `activo`, `created_at`, `updated_at`.
* `UNIQUE (especie_id, nombre)`: «Carey» puede existir en Gato y en otra especie, pero no dos veces en Gato.
* `UNIQUE (id, especie_id)`: habilita la FK compuesta desde `publicaciones`.
* Una raza inactiva no se ofrece en el formulario, pero las publicaciones existentes la conservan.

## 6. Tabla `publicaciones` (Mascotas)
* `id`, `refugio_id` (FK `refugios`, cascade), `foto` (una sola imagen; JPG/PNG/WebP, hasta 10 MB, mínimo 400×300; se redimensiona a 1600 px WebP y se reemplaza al editar).
* `especie_id` (FK `especies`, `restrictOnDelete`), `raza_id` (FK `razas`).
* **FK compuesta** `(raza_id, especie_id)` → `razas (id, especie_id)`: garantiza a nivel base que la raza pertenece a la especie.
* `sexo`: `macho`, `hembra` o `desconocido` (validado con `Rule::in`).
* `tamano`: `pequeno`, `mediano` o `grande` (validado; nullable solo en publicaciones viejas).
* `edad_meses` (`smallint unsigned`): la UI pide **valor + unidad** (meses 1–11 o años 1–10) y el backend guarda el total en meses. `NULL` = edad no informada.
* `estado`: `activa`, `completa`, `adoptada`, `baja`. Al revertir una adopción se recalcula `activa`/`completa` desde las solicitudes activas (HU-38).
* `motivo_baja` (texto), `created_at`, `updated_at`, `deleted_at`.

**Índices:** `(especie_id, estado)`, `raza_id`, `deleted_at` (por el soft delete). La FK compuesta usa el índice de `raza_id`/`(raza_id, especie_id)`.

## 7. Tabla `solicitudes` (Flujo de Adopción)
* `id`, `publicacion_id` (FK, cascade), `adoptante_id` (FK, cascade).
* `estado`: `pendiente`, `en_entrevista`, `aceptada`, `cerrada`, `cancelada`, `rechazada` (HU-44; conserva el motivo en `motivo_cierre`).
  * `cerrada` también se origina por la baja de la publicación (HU-37); las resueltas no se reabren al restaurar la publicación.
* `fecha_entrevista` (nullable; se completa al agendar la entrevista, HU-45), `motivo_cierre` (nullable), `created_at`, `updated_at`, `deleted_at`.
* **Unicidad (HU-46):** se eliminó el `UNIQUE (publicacion_id, adoptante_id)`; la regla es «una solicitud activa (`pendiente`/`en_entrevista`) por publicación y adoptante», controlada en la aplicación con lock. Las canceladas/rechazadas/cerradas permiten reintentar y se conservan. En MariaDB se agregó un índice simple en `publicacion_id` para sostener la FK.

## 8. Tabla `adopciones` (Registro final)

`publicaciones 1—N adopciones`: una publicación puede tener varias adopciones en el tiempo (aceptar → revertir → aceptar); `Publicacion::adopciones()` es `hasMany` y el panel filtra por la publicación del refugio (HU-47).
* `id`, `publicacion_id` (FK, cascade), `adoptante_id` (FK, cascade).
* `estado_adopcion` (`activa`, `cancelada`), `motivo_cancelacion`.
* `estado_mascota` (`adoptada`, `fallecida`, `robada`, `perdida`), `fecha_adopcion` (date).
* `created_at`, `updated_at`. Sin soft delete: la adopción se conserva y se cancela por estado.
* **Regla «una adopción activa por publicación»:** se garantiza en la aplicación con `lockForUpdate` sobre solicitud y publicación + revalidación dentro de la transacción (HU-40). No hay índice parcial portable entre MariaDB y SQLite; queda anotado para PostgreSQL.

## 9. Tabla `notifications` (Estándar Laravel)
* `id` (UUID), `type`, `notifiable_type`, `notifiable_id`, `data` (JSON), `read_at`, `timestamps`.

## 10. Migración de datos (HU-50)

La migración `2026_11_30_010002` crea los catálogos y hace el backfill; `010003` elimina las columnas viejas.

* `Gaturro` → especie **Gato**, raza **Mezcla**.
* `Macho`/`Hembra` → `macho`/`hembra`.
* `21` → **21 meses** (dato legado). El formulario nuevo solo acepta 1–11 meses o 1–10 años, así que al editar esa publicación hay que elegir una edad válida; se muestra un aviso en la pantalla.
* Especies desconocidas → **Otro** + **Mezcla**.
* Las columnas `especie` y `edad_aproximada` se eliminan. `sexo` se mantiene normalizado.

En SQLite (tests) no se pueden agregar FKs a una tabla existente; la migración las omite y la validación de pertenencia raza → especie queda en `PublicacionRequest`. En MariaDB se crean la FK de `especie_id` y la FK compuesta.
