# CI/CD — GitHub Actions

> **HU-49.** Cómo corre el CI, qué versiones fija y cómo reproducirlo en local.
> El workflow es la fuente de verdad: `.github/workflows/ci.yml`.

## 1. Cuándo corre

```yaml
on:
  push:
    branches: [ "develop", "main" ]
  pull_request:
    branches: [ "develop", "main" ]
```

Una rama `dev/HU-*` **sola no dispara el CI**. Hay que abrir el PR a `develop` (o mergear a `develop`/`main`) para que corra.

Runner: **`ubuntu-24.04`** (fijado a propósito; `ubuntu-latest` pasa a Ubuntu 26.04 en noviembre de 2026). La imagen actual (`20261122.23.1`) trae Node 22.23.5, npm 10.9.9 y PHP 8.3.6; el workflow instala PHP 8.5 y fija Node 22.

## 2. Pasos

| Paso | Qué hace |
|---|---|
| `actions/checkout@v5` | Baja el repo (runtime Node 24; evita el Node 20 de `v4`). |
| `shivammathur/setup-php@v2` | Instala **PHP 8.5** con `mbstring`, `pdo`, `sqlite`, `pdo_sqlite`, `gd` y `exif`. |
| `composer install` | Instala las dependencias del lock. |
| `php artisan key:generate` | Genera la `APP_KEY` de CI. |
| `chmod` | Permisos de `storage` y `bootstrap/cache`. |
| `actions/setup-node@v4` | Instala **Node 22** y cachea npm. |
| `npm ci` | Instala exactamente el `package-lock.json`. |
| `npm run build` | Compila Tailwind/Vite. |
| `composer audit --locked` | Falla si el lock tiene un advisory de seguridad. |
| `npm audit --audit-level=high` | Falla si el lock de npm tiene un advisory alto/crítico. |
| `php artisan test` | Pest/PHPUnit contra SQLite `:memory:`. |
| `./vendor/bin/pint --test` | Verifica el estilo sin modificar archivos. |

## 3. Versiones y por qué

| Componente | Versión | Motivo |
|---|---|---|
| **PHP** | **8.5** | Laravel 13 soporta **8.3–8.5**. PHP **8.6.0** salió el 19/11/2026, pero Laravel 13 todavía no lo soporta. PHP 8.4 pasa a *security fixes only* el **31/12/2026**, por eso se sube a 8.5. |
| **Node** | **22** | Vite 8 exige `^20.19.0 || >=22.12.0`. Node 22.23.5 es la versión de la imagen `ubuntu-24.04` y la fijamos con `setup-node` para no depender de la imagen. |
| **npm** | 10.9.9 | El de la imagen; `npm ci` respeta el lock. |
| **Laravel** | 13.44.1 | Actualización de seguridad (13.39.0 tenía un advisory). |
| **Symfony** | 8.2.0 | Mailer, Routing, HttpFoundation y HttpKernel tenían advisories en 8.1.10. |

`composer.json` exige `php: ^8.4` y `package.json` declara `engines.node >=22.12.0`.

## 4. Seguridad de dependencias

Al cierre de HU-49:

```text
composer audit   -> No security vulnerability advisories found
npm audit        -> 0 vulnerabilities
```

Se actualizaron, entre otros:

- `laravel/framework` 13.39.0 → **13.44.1**
- `symfony/mailer`, `symfony/routing`, `symfony/http-foundation`, `symfony/http-kernel` 8.1.10 → **8.2.0**

El CI corre `composer audit --locked` y `npm audit --audit-level=high`; si aparece un advisory nuevo, el PR queda en rojo. También corre `./vendor/bin/pint --test` para que el estilo no se degrade.

**No actualizar a PHP 8.6 todavía**: la última estable de PHP es 8.6.0, pero Laravel 13 declara soporte hasta 8.5. Cuando Laravel lo soporte, se sube el workflow y la VM.

## 5. Reproducir en local

```bash
composer install
npm ci
npm run build
php artisan test
./vendor/bin/pint --test
composer audit
npm audit
```

Con fotos de celular de 10 MB, el PHP local/VM necesita:

```ini
upload_max_filesize=12M
post_max_size=15M
memory_limit=256M
```

y Nginx `client_max_body_size 15M`.

## 6. Deuda

- La máquina local y la VM siguen en **PHP 8.4.28**; falta subirlas a **8.5** (no 8.6).
- El deploy no corre `composer audit`; se puede agregar al script de despliegue.
- El CI usa SQLite; la FK compuesta de `publicaciones` solo se prueba en MariaDB (ver `BASE_DE_DATOS.md`).

## 7. Rama y commits

Rama `fix/ci-pint-audit` (base `develop` `6002bd6`) agrega `npm audit` y Pint al CI. La rama original de CI fue `fix/ci-node-php` (base `develop` `6f6d807`):

```text
62b25b1 fix(deps): actualizar Laravel y Symfony por advisories (HU-49)
aa0b867 fix(ci): fijar Node 22 y PHP 8.5, usar npm ci (HU-49)
```
