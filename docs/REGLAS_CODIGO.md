# Reglas de código y trabajo — ADOPTAPP

> **Versión 1.1. Dos páginas. Si algo no está acá, no es regla.** Ante una duda, se pregunta antes de inventar.
> Aplica a código nuevo y al archivo que se toca. Lo viejo que no cumple se corrige al pasar o se anota como deuda.

## 1. Cómo trabajamos

1. **Una HU = una rama = un PR.** Rama `dev/HU-XX-tema` desde `develop`; PR a `develop`.
2. **Commit:** `tipo(alcance): mensaje (HU-XX)` — `feat`, `fix`, `docs`, `test`, `refactor`.
3. **Antes de pedir merge:** `php artisan test` verde, `./vendor/bin/pint --test` limpio y `npm run build` si tocaste UI.
4. **El estado va en dos lugares:** `docs/BACKLOG.md` y Jira, el mismo día.
5. **Si no sabés qué tocar, mirá el mapa de la sección 6.**

## 2. Cómo codificamos

1. **MVC:** el controlador valida, autoriza y redirige; el modelo representa datos; la vista presenta. Nada de lógica en Blade.
2. **Controlador ≤ 50 líneas.** Si se pasa, se extrae un servicio en `app/Services` con un único método público (`execute`/`handle`). Ejemplos: `AceptarSolicitudService`, `RegistrarSolicitudService` (HU-48).
3. **Validar siempre** (`$request->validate()` o FormRequest) y **verificar pertenencia** antes de modificar: 403 si no es del usuario, 404 si no está disponible.
4. **Más de una tabla = `DB::transaction`.** Si hay cupos o aceptación, `lockForUpdate`.
5. **Migraciones reversibles** y nunca se edita una ya mergeada. FKs explícitas e índices en columnas de filtro.
6. **Idioma:** dominio en español (`Publicacion`, `Solicitud`, `aceptar()`), framework en inglés (`Controller`, `index`, `store`).
7. **Prohibido:** SQL en vistas, `dd()`/`dump()`, código comentado, vistas o archivos sin ruta y TODOs sin número de HU.
8. **Seguridad:** `$fillable` explícito, `{{ }}` para datos, `@csrf`, subidas validadas (`image|mimes:jpg,jpeg,png|max:2048`), secretos solo en `.env` y **nunca mostrar trazas o mensajes técnicos al usuario**. Los datos personales (DNI, teléfono, dirección) solo los ve el refugio dueño de la solicitud o el admin.
9. **Consultas:** `with()` en los listados y `paginate()` si pueden superar 20 registros. Nada de consultas en Blade.
10. **Configuración:** `env()` solo en `config/`; en el resto del código, `config()`. El `.env` nunca se commitea.
11. **Estados y valores fijos:** se usan constantes o enums; no se repite `'pendiente'` o `'activa'` a mano en diez archivos.

## 2.1 Errores: dos mundos distintos

| Tipo | Ejemplo | Qué se hace | Dónde se ve |
|---|---|---|---|
| **Validación del usuario** | DNI vacío, email repetido, foto de 5 MB | Mensaje claro al lado del campo y conservar lo cargado | En la pantalla |
| **Regla de negocio** | Cupo lleno, publicación no activa | Mensaje flash (`error`) y volver | En la pantalla |
| **Error técnico** | Excepción, SQL, 500 | No mostrar detalle; registrar en el log y mensaje genérico | Solo en el log |
| **Error de desarrollo** | Test rojo, Pint, build | No se commitea: se corrige antes del PR | Local y CI |
| **Error en el PR / CI** | Workflow en rojo | Se corrige y se vuelve a pushear; no se mergea | GitHub |

Mostrar un error de validación **no es un defecto**: es la aplicación explicando qué corregir. Lo que nunca se muestra es el error técnico.

## 3. Cómo hacemos la interfaz

1. **Blade + Tailwind + Vite.** Alpine solo para menú, modal o mostrar/ocultar. Sin Bootstrap, jQuery ni CDNs.
2. **Mobile-first:** se diseña a 360 px y se amplía con `sm` (640), `md` (768) y `lg` (1024). **Sin scroll horizontal**; las tablas van con `overflow-x-auto`.
3. **Reutilizar:** `x-app-layout` / `x-guest-layout` y los componentes de `resources/views/components`. No duplicar navbar ni footer.
4. **Paleta oficial:** negro, esmeralda, rojo, ámbar y celeste. Sin colores nuevos ni hexadecimales sueltos.
5. **Formularios:** `@csrf`, `label` con `for`, `old()` para conservar lo cargado y `<x-input-error>` para mostrar **errores de validación del usuario** al lado del campo (campo vacío, DNI repetido, archivo muy grande). Confirmación en acciones destructivas.
6. **Accesibilidad:** `alt` en imágenes, `aria-label` en botones con ícono, foco visible. Texto en español rioplatense («vos»), sin lorem ipsum.

## 4. Cómo probamos

1. **Pest**, con `it('descripción en español')`.
2. **Feature** para reglas de negocio, con `RefreshDatabase`, factories y fakes (`Notification::fake()`).
3. **Un test por regla.** Todo bug empieza con un test que falla.
4. **Cobertura mínima 70 %**; no se mergea si baja.
5. **Tests deterministas:** datos fijos en los asserts; no se usa Faker para el texto que se verifica ni se depende del orden de ejecución.

## 5. Cómo registramos lo que hicimos

Al cerrar cada HU se agrega **una entrada de 5 líneas en el README** (donde ya están las demás):

```markdown
### HU-XX — Título
- **Qué:** qué cambió para el usuario y para el sistema.
- **Patrón:** el que se usó y dónde (ej.: Transaction Script en `aceptar()`).
- **Archivos:** los 3 o 4 principales.
- **Deuda:** lo que quedó pendiente, con número de HU.
- **Probar:** pasos cortos para verificarlo.
```

Además:

- **Estado:** marcar ✅ en `docs/BACKLOG.md` y en Jira.
- **Si cambió la base:** una línea en `docs/BASE_DE_DATOS.md`.
- **Si cambió la UI:** una línea en `docs/FRONTEND.md` (solo si es un componente o regla nueva).
- **Si fue una decisión grande** (modelo de datos, regla de negocio, herramienta): un párrafo **«Decisión»** dentro de la entrada del README, con el porqué. No hay carpeta de ADRs.

**Comentarios en el código** (parte del registro):

- DocBlock de clase con el patrón y la deuda:
  ```php
  /** Patrón: Transaction Script. Deuda: extraer el servicio (HU-48). */
  ```
- En la regla de negocio, comentar **por qué**, no qué.
- `// TODO(HU-XX): ...` y la HU anotada en el backlog.

## 6. Mapa: qué tocar para cada cambio

| Quiero… | Toco… | Actualizo… |
|---|---|---|
| Agregar una HU | `routes/web.php`, controlador del rol, vista, test | README, BACKLOG, Jira |
| Agregar un campo | migración, `$fillable`, validación, vista, factory | BASE_DE_DATOS |
| Cambiar una regla | servicio o controlador, validación, test | README (regla y deuda) |
| Agregar una pantalla | ruta, controlador, vista, navegación, smoke test | FRONTEND |
| Agregar una notificación | `app/Notifications`, disparador, vista, test | README |
| Cambiar permisos | `RoleMiddleware`, rutas, vistas, tests | ARQUITECTURA |
| Cambiar un estado | validación, transiciones, vistas, tests | BASE_DE_DATOS |
| Cambiar colores | `tailwind.config.js` y clases | FRONTEND |
| Corregir un bug | test que falla primero, después el código | README |

## 7. Antes de cerrar (DoD)

- [ ] Test verde y Pint limpio (no se commitea con tests rojos).
- [ ] En pantalla no se ven errores técnicos ni trazas.
- [ ] `npm run build` si hay UI.
- [ ] Entrada en el README (qué, patrón, archivos, deuda, probar).
- [ ] BACKLOG y Jira actualizados.
- [ ] PR con qué cambió, cómo se probó y capturas si hay pantalla.
- [ ] CI en verde y otro integrante revisó.

## 8. Verificación rápida

```bash
php artisan test            # 0 fallos
./vendor/bin/pint --test    # PASS
npm run build               # sin errores si hay UI
php artisan test --coverage # ≥ 70 %
```

---

**Lo que se dejó afuera a propósito:** carpetas `docs/hus/` y `docs/decisiones/`, mapa aparte, dueño de documentación por sprint, changelog y plantillas extensas. Si el proyecto crece o el profesor lo pide, se agregan; hoy no hacen falta.
