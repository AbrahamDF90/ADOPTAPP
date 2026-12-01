# Guía de pruebas manuales — ADOPTAPP

> Para el equipo: seguir el orden, rol por rol. Anotar cada paso como **OK** o **falla** (con captura y detalle).

## 0. Preparación

- **App:** `http://127.0.0.1:8000`
- **Servidor:** `PHP_INI_SCAN_DIR="/etc/php/8.4/cli/conf.d:/tmp/dsh-adoptapp-php" php artisan serve --host=127.0.0.1 --port=8000`
- **Base real:** MariaDB `adoptapp_db`. Los tests usan SQLite `:memory:` (no tocan MariaDB).
- **Credenciales:**
  - Admin: `sixtoservian@gmail.com` / `Admin1234` (local). El seeder crea `admin1@adoptapp.com` / `admin1234` ya verificado.
  - Refugio: crear uno nuevo desde el admin con una clave conocida (recomendado `refugio1234`).
  - Adoptante: registrar uno nuevo (DNI `12345678`, teléfono `1122334455`, dirección `Calle Falsa 123`, foto).
- **Verificación de email (local):** el mail no se envía; el enlace queda en `storage/logs/laravel.log`. Sin verificar, el adoptante entra al panel pero no puede enviar solicitudes.

### Datos de prueba (crear en este orden)

1. Login admin → **Crear Refugio** (`/admin/refugios/crear`): nombre `Refugio Test`, email `refugio.test@adoptapp.com`, contraseña `refugio1234` (repetirla), ubicación `CABA`, dirección `Av. Test 123`, teléfono `1144556677`.
2. Logout → login `refugio.test@adoptapp.com` → **Publicar** (`/refugio/publicaciones/crear`) 2 mascotas: `Gato / Carey` y `Perro / Mezcla`, con foto real.
3. Logout → **Registrarse** dos veces: `adoptante1@test.com` y `adoptante2@test.com` (verificar el email desde el log).
4. Ya hay un refugio con publicaciones y dos adoptantes para probar solicitudes cruzadas.

## 1. Checklist visual (los 8 puntos reportados)

| # | Dónde | Pasos | Esperado |
|---|-------|-------|----------|
| 1 | `/login`, `/register`, `/forgot-password`, `/reactivar-cuenta` | Abrir cada pantalla | Los títulos y labels se leen bien sobre el fondo oscuro; no se fusionan ni quedan finitos |
| 2 | Cualquier campo de contraseña (login, registro, reset, reactivar, perfil, alta de refugio) | Clic en el ícono de ojo | Alterna entre texto y oculto sin borrar lo escrito |
| 3 | Registro, reset, perfil y alta de refugio | Escribir dos contraseñas distintas | Muestra error de confirmación; con dos iguales guarda |
| 5 | `/dashboard` con cada rol | Iniciar sesión como admin, refugio y adoptante | Redirige al panel del rol; el menú no muestra “Dashboard” duplicado |
| 6 | Landing y detalle de publicación | Ver las fotos de las tarjetas y la ficha | La foto se ve completa (sin recorte), con fondo gris |
| 7 | Landing, franja verde del encabezado | Mirar la franja unos segundos | Patitas caminando de izquierda a derecha y desvaneciéndose; no tapan el texto |
| 8 | Alta de publicación y perfil | Subir un `.iso` o una imagen de más de 10 MB / 2 MB | Rechazo con mensaje de validación; no se guarda el archivo |

## 2. Flujos por rol

### 2.1 Invitado

1. Abrir `/` → landing con grilla de mascotas y patitas animadas.
2. Clic en **Ver Detalle** → ficha con foto completa, refugio, sexo, tamaño y edad.
3. Clic en **Solicitar Adopción** sin sesión → redirige a login.
4. **Registrarse** → completar nombre, email, contraseña (ojo + repetir), DNI, teléfono, dirección y foto.
5. Verificar el email desde `storage/logs/laravel.log` (o usar “reenviar” en la pantalla de aviso).
6. **Recuperar contraseña** (`/forgot-password`) → el formulario no rompe (en local el mail queda en el log).
7. **Reactivar cuenta** (`/reactivar-cuenta`) → con una cuenta dada de baja, email + contraseña la restaura.

### 2.2 Adoptante

1. Login `adoptante1@test.com` → `/dashboard` debe llevar a `/mi-perfil/dashboard`.
2. Ver publicaciones → **Solicitar** una → mensaje de éxito; la solicitud queda `pendiente`.
3. **Notificaciones** (`/mi-perfil/notificaciones`) → ver la bandeja.
4. **Perfil** (`/mi-perfil/perfil`) → editar alias, teléfono, dirección y foto; probar el ojo en “Actualizar contraseña”; guardar.
5. **Cancelar** la solicitud → estado `cancelada`; poder volver a solicitar la misma publicación.
6. **Dar de baja la cuenta** (perfil) → el login se bloquea con el mensaje de baja.
7. Reactivar desde `/reactivar-cuenta` con el mismo email/contraseña → vuelve el historial.

### 2.3 Refugio

1. Login `refugio.test@adoptapp.com` → `/refugio/dashboard` con métricas, publicaciones y link **Adopciones**.
2. **Publicar**: especie, raza, sexo, tamaño, edad (meses o años) y foto → aparece en el dashboard y en la landing.
3. **Editar** publicación: cambiar foto y datos → la foto anterior se reemplaza.
4. **Dar de baja** publicación → desaparece de la landing; las solicitudes activas quedan `cerrada`.
5. **Solicitudes** (`/refugio/solicitudes`): ver solo las de sus publicaciones; probar el filtro por estado.
6. **Agendar entrevista** con fecha futura → estado `en_entrevista`; el adoptante ve la fecha y recibe notificación.
7. **Aceptar** una solicitud → `aceptada`, publicación `adoptada`, se crea la adopción, las demás solicitudes se cierran y el adoptante recibe notificación.
8. **Revertir** la adopción → adopción `cancelada`, publicación vuelve a `activa`/`completa`, la solicitud vuelve a `pendiente`.
9. **Rechazar** con motivo → `rechazada`, libera cupo, notificación al adoptante.
10. **Adopciones** (`/refugio/adopciones`): cambiar el estado de la mascota solo en adopciones activas; las canceladas se ven en lectura.
11. **Notificaciones** del refugio → bandeja y contador en el menú.

### 2.4 Admin

1. Login `admin@adoptapp.com` → `/admin/dashboard` con métricas y distribución por estado.
2. **Crear refugio** (`/admin/refugios/crear`): contraseña con ojo + repetir → el email queda verificado y el refugio puede loguearse.
3. **Adoptantes** (`/admin/adoptantes`) y **Refugios** (`/admin/refugios`) → listados.
4. **Publicaciones** (`/admin/publicaciones`): dar de baja y **restaurar**; la restaurada vuelve a la landing.
5. **Especies** (`/admin/especies`) y **Razas** (`/admin/razas`): crear, editar y desactivar. Verificar:
   - Una raza en uso no puede cambiar de especie.
   - Una especie/raza desactivada no se ofrece en el alta de publicación.
6. **Dados de baja** (`/admin/adoptantes/baja`) → reactivar un adoptante dado de baja.
7. Seguridad: con un adoptante o refugio, intentar `/admin/*` → debe dar 403.

## 3. Regresión técnica

```bash
php artisan test          # 168 passed
./vendor/bin/pint --test  # PASS
npm run build             # OK
```

## 4. Cómo reportar

Plantilla:

```text
Rol: adoptante | refugio | admin
Módulo: (ej. solicitudes)
Pasos: 1) ... 2) ...
Esperado: ...
Obtenido: ...
Captura: (adjuntar)
Severidad: bloqueante | mayor | menor
```

## 5. Atajos de URL

```text
/                                   landing
/login  /register  /forgot-password  /reactivar-cuenta
/mi-perfil/dashboard  /mi-perfil/notificaciones  /mi-perfil/perfil
/refugio/dashboard  /refugio/publicaciones/crear  /refugio/solicitudes
/refugio/adopciones  /refugio/notificaciones
/admin/dashboard  /admin/refugios/crear  /admin/adoptantes  /admin/refugios
/admin/publicaciones  /admin/especies  /admin/razas  /admin/adoptantes/baja
```
