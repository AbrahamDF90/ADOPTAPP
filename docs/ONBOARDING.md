# Onboarding — ADOPTAPP

> **Dos páginas.** Para alguien que se suma al proyecto (o para una IA a la que le pasás los docs).
> Si algo no está acá, está en `REGLAS_CODIGO.md`, `ARQUITECTURA.md` o `BASE_DE_DATOS.md`.

## 1. Primer día: dejar el proyecto andando (30–40 min)

**Necesitás:** PHP 8.4, Composer, Node 22+, MariaDB, Git y acceso al repositorio.

```bash
git clone https://github.com/AbrahamDF90/ADOPTAPP.git
cd ADOPTAPP
composer install
cp .env.example .env
```

**Editá `.env` antes de seguir** (el ejemplo viene con SQLite y el proyecto usa MariaDB):

```dotenv
APP_URL=http://localhost:8000
DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=adoptapp_db
DB_USERNAME=adoptapp
DB_PASSWORD=tu_clave
MAIL_MAILER=log
```

**Verificación de email (HU-43):** en local, con `MAIL_MAILER=log`, el correo de verificación se ve en `storage/logs/laravel.log`; si usás Mailpit, en `http://localhost:8025`. El registro redirige a `/verify-email` y las solicitudes exigen la cuenta verificada.

```bash
# crear la base (una vez)
mariadb -u root -p -e "CREATE DATABASE adoptapp_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

php artisan key:generate
php artisan migrate
php artisan db:seed --class=AdminSeeder   # crea los 3 admins de prueba
php artisan storage:link                  # necesario para ver las fotos
npm ci                                    # usa el lockfile; si falla, npm install
npm run build
php artisan serve
```

Abrí `http://127.0.0.1:8000` y entrá con `admin1@adoptapp.com` / `admin1234`.

**Checklist del primer día:**

- [ ] La home carga y se ven publicaciones.
- [ ] Podés iniciar sesión como admin.
- [ ] `php artisan test` da **58 tests en verde**.
- [ ] `./vendor/bin/pint --test` da **PASS**.
- [ ] Podés subir una foto y se ve (si no, faltó `storage:link`).

> **Trampa conocida:** `php artisan migrate --seed` **no crea administradores**, porque `DatabaseSeeder` no llama a `AdminSeeder`. Por eso el paso es `db:seed --class=AdminSeeder`. Está anotado para corregir en HU-49.

## 2. Cómo se trabaja una HU (9 pasos)

1. **Leer la HU** en `docs/BACKLOG.md` o Jira, con sus criterios de aceptación.
2. **Actualizar y crear la rama:**
   ```bash
   git checkout develop && git pull origin develop
   git checkout -b dev/HU-XX-descripcion
   ```
3. **Ubicar qué tocar:** mirá el mapa de `REGLAS_CODIGO.md` (sección 6) y los archivos de la HU.
4. **Escribir el test primero:** si es un bug, un test que falle; si es una regla, el test de esa regla.
5. **Programar** respetando `REGLAS_CODIGO.md`: validar, autorizar pertenencia, transacción si toca varias tablas, comentario con el patrón y `TODO(HU-XX)` si queda deuda.
6. **Verificar:** `php artisan test`, `./vendor/bin/pint --test` y `npm run build` si hay UI.
7. **Registrar** (sección 3): entrada en el README, estado en BACKLOG y Jira, y el doc técnico que corresponda.
8. **Commit y PR:**
   ```bash
   git add .
   git commit -m "feat(scope): mensaje (HU-XX)"
   git push --set-upstream origin dev/HU-XX-descripcion
   ```
   PR a `develop` con la plantilla: qué cambió, cómo se probó, capturas si hay pantalla.
9. **Cerrar:** CI en verde, revisión de otro integrante, merge, borrar la rama y marcar ✅ en BACKLOG y Jira.

**Regla:** no se pushea directo a `develop` ni a `main`, y no se mergea con el CI en rojo.

## 3. Dónde registro lo que hice

Una entrada de 5 líneas en el `README.md`, donde ya están las demás HUs:

```markdown
### HU-XX — Título
- **Qué:** qué cambió para el usuario y para el sistema.
- **Patrón:** el que se usó y dónde.
- **Archivos:** los 3 o 4 principales.
- **Deuda:** lo pendiente, con número de HU.
- **Probar:** pasos cortos para verificarlo.
```

Además:

- **Estado:** `docs/BACKLOG.md` **y** Jira, el mismo día.
- **Si cambió la base:** `docs/BASE_DE_DATOS.md`.
- **Si cambió la UI:** `docs/FRONTEND.md` (solo si es un componente o regla nueva).
- **Si fue una decisión grande:** un párrafo «Decisión» en la entrada del README.
- **En el código:** DocBlock con patrón y deuda, comentario del *por qué* en las reglas y `TODO(HU-XX)`.

## 4. Antes de pedir el merge (DoD)

- [ ] Test verde y Pint limpio; no se commitea con tests rojos.
- [ ] `npm run build` si hay UI.
- [ ] Entrada en el README completa.
- [ ] BACKLOG y Jira actualizados.
- [ ] PR con qué cambió, cómo se probó y capturas si hay pantalla.
- [ ] CI en verde y otro integrante revisó.

## 5. Problemas comunes

| Síntoma | Causa probable | Solución |
|---|---|---|
| `SQLSTATE[HY000] [2002]` | MariaDB apagado o credenciales mal | Verificar servicio y `.env` |
| `Database file does not exist` | `.env` quedó en SQLite | Poner `DB_CONNECTION=mariadb` |
| `Vite manifest not found` | No se compilaron los assets | `npm run build` o `npm run dev` |
| `419 Page Expired` | Sesión/CSRF vencido | Recargar y volver a enviar |
| `View [x] not found` | Ruta de vista mal escrita | Revisar el `view()` y `php artisan view:clear` |
| `Class not found` | Autoload desactualizado | `composer dump-autoload` |
| Imágenes rotas | Falta el symlink | `php artisan storage:link` |
| Tests fallan con «no such table» | Falta `RefreshDatabase` | Agregar el trait al test |
| No puedo entrar como admin | No se corrió el seeder | `php artisan db:seed --class=AdminSeeder` |
| `npm ci` falla | Lockfile desactualizado | `npm install` y commitear el lock |

## 6. Prompt para usar con una IA

> Leé `README.md`, `docs/REGLAS_CODIGO.md`, `docs/ARQUITECTURA.md`, `docs/BASE_DE_DATOS.md` y `docs/FRONTEND.md`.
> No inventes rutas, estados, columnas ni componentes: si falta un dato, preguntá.
> Trabajá en una rama `dev/HU-XX-descripcion`. Escribí el test antes del código.
> Al terminar, actualizá la entrada del README (qué, patrón, archivos, deuda, probar) y el BACKLOG.
> Mostrame el diff y los comandos que corriste. No toques `vendor/`, `node_modules/` ni `.env`.

## 7. Deuda de setup (para corregir en HU-49)

- `.env.example` apunta a SQLite y el proyecto usa MariaDB.
- `DatabaseSeeder` no llama a `AdminSeeder`.
- La contraseña de los admins de prueba es fija (`admin1234`): cambiar antes de producción.
- No hay versión de Node declarada en `package.json`.
