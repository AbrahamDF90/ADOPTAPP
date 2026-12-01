# 🎨 Documentación Frontend - ADOPTAPP

## 1. Stack Frontend
*   **Motor:** Vite (Compilador ultrarrápido).
*   **Estilos:** Tailwind CSS (Utility-first).
*   **Lenguaje:** Blade (Motor de plantillas de Laravel).

## 2. Comandos de Vite
*   `npm run dev`: Levanta el servidor de desarrollo con Hot Module Replacement (HMR). Ideal para programar.
*   `npm run build`: Compila y minifica los assets para producción (genera la carpeta `public/build`).

## 3. Paleta de Colores y Diseño
*   **Fondo Navbar:** Negro (`bg-black`).
*   **Acentos Principales:** Verde Menta (`text-emerald-400` / `bg-emerald-600`).
*   **Acentos Secundarios:** Amarillo (`text-amber-400`), Rojo (`text-red-500`), Celeste (`text-sky-400`).
*   **Fondo General:** Gris claro (`bg-gray-50`).

## 4. Componentes Blade
*   Los layouts principales están en `resources/views/layouts/`.
*   Los componentes reutilizables (botones, inputs) están en `resources/views/components/`.

## 5. Catálogos y selects dependientes (HU-50)

*   **Alta/edición de publicación:** el refugio elige **tipo de animal** (`especie_id`) y, debajo, **raza** (`raza_id`). La lista de razas se filtra con Alpine según el tipo; al cambiar el tipo se limpia la raza. No hay endpoint nuevo: los catálogos activos se pasan desde el controlador.
*   **Edad y tamaño:** la edad es input numérico + select de unidad (`Meses`/`Años`); el servidor acepta **1–11 meses** o **1–10 años**. El tamaño es un select fijo **Pequeño / Mediano / Grande**. Ambos muestran el error al lado del campo.
*   **Admin:** `/admin/especies` y `/admin/razas` listan, crean, editan y activan/desactivan. No hay borrado: lo desactivado deja de ofrecerse en el alta, pero las publicaciones existentes lo conservan y lo muestran como «(inactiva)» al editar.
*   **Errores:** la pertenencia raza → especie se valida en el backend; no se confía solo en el `<select>`. Los formularios conservan `old()` y usan `<x-input-error>`.
*   **Foto:** una sola, JPG/PNG/WebP, hasta 10 MB, mínimo 400×300 px; se redimensiona a 1600 px de lado mayor en WebP (o JPEG si GD no tiene WebP), con vista previa y `aspect-[4/3] object-cover`. Para fotos de celular, PHP/Nginx deben permitir 10 MB (`upload_max_filesize=12M`, `post_max_size=15M`, `client_max_body_size 15M`, `memory_limit=256M`).
*   **Paleta:** se mantienen negro, esmeralda, ámbar, rojo y celeste; las pantallas de catálogo son tablas con `overflow-x-auto` en mobile.
*   **Admin de publicaciones:** `/admin/publicaciones` lista activas y dadas de baja con `withTrashed()`, badges de estado y acciones; restaurar una `baja` la deja `activa` y una `adoptada` conserva su estado.

## 6. Baja y reactivación de cuentas (HU-51)

*   **Login:** debajo del formulario hay un link “¿Diste de baja tu cuenta? Reactivala” hacia `/reactivar-cuenta`.
*   **Reactivar cuenta:** pantalla con email + contraseña; si la cuenta está dada de baja, se restaura y se redirige al panel del adoptante. Errores genéricos.
*   **Admin:** en “Adoptantes registrados” hay un botón “Ver dados de baja”. La pantalla `/admin/adoptantes/baja` muestra alias, nombre/email, DNI, fecha de baja, las mascotas adoptadas y el botón “Reactivar”.
*   **Baja:** el menú “Perfil” y el perfil de adoptante usan el mismo servicio; las dos cancelan solicitudes y conservan la ficha.
*   **Panel del adoptante con publicación dada de baja:** si la publicación fue dada de baja, la tarjeta muestra «Publicación dada de baja» y «Sin foto»; la solicitud figura como «Cerrada», no como «Pendiente» (HU-37).

## 7. Bandeja de notificaciones del refugio (HU-42)

*   **Campana:** en la navegación del refugio aparece “Notificaciones” con el contador de no leídas (`unreadNotifications`).
*   **Bandeja:** `/refugio/notificaciones`, 10 por página; muestra `data['mensaje']` y, si existen, `adoptante_nombre`/`especie`. Las leídas se ven en gris.
*   **Marcar leída:** formulario PATCH; una notificación de otro refugio da 404 y un adoptante recibe 403.

## 8. Verificación de email (HU-43)

*   **Registro:** redirige a `/verify-email` (aviso de Breeze) con opción de reenviar el correo.
*   **Solicitudes:** el botón de solicitar exige email verificado; si no, redirige al aviso y no crea nada.
*   **Local:** el correo se ve en `storage/logs/laravel.log` o en Mailpit (`http://localhost:8025`).

## 9. Rechazo de solicitudes (HU-44)

*   **Ficha de la solicitud:** en estados `pendiente`/`en_entrevista` aparece “Rechazar solicitud” con un campo de motivo obligatorio (`<details>`); el error de validación se muestra al lado.
*   **Listado:** el filtro incluye `rechazada` y el badge se ve en rojo.
*   **Panel del adoptante:** la tarjeta muestra el `motivo_cierre` del rechazo.

## 10. Entrevistas (HU-45)

*   **Ficha de la solicitud:** en `pendiente`/`en_entrevista` hay “Agendar / reprogramar entrevista” con `datetime-local` y la fecha actual si existe.
*   **Panel del adoptante:** cuando hay `fecha_entrevista`, la tarjeta muestra “Entrevista: dd/mm/aaaa hh:mm”.
*   **Validación:** el error de fecha se muestra al lado del campo y no cambia nada.

## 11. Re-solicitud (HU-46)

*   No hay pantalla nueva: tras cancelar o recibir un rechazo, el adoptante puede volver a solicitar desde la publicación si hay cupo.
*   Si ya tiene una solicitud activa, el mensaje sigue siendo «Ya enviaste una solicitud para esta mascota».

## 12. Adopciones del refugio (HU-47)

*   **Navegación:** “Adopciones” en el menú del refugio y botón “Ver Adopciones (N)” en el dashboard.
*   **Panel:** `/refugio/adopciones`, 10 por página; columnas mascota, adoptante, fecha, estado de adopción y estado de la mascota.
*   **Cambio de estado:** solo en adopciones activas (select + “Actualizar”); las canceladas se ven en modo lectura.

## 13. Correcciones visuales (UI)

*   **Auth:** la tarjeta de `layouts/guest` pasó a fondo claro y `input-label` a `font-semibold`, para que títulos y labels se lean sobre el fondo negro.
*   **Contraseñas:** componente `x-password-input` con ojo (mostrar/ocultar) en login, registro, reset, confirmación, reactivación, perfil y alta de refugio. El alta exige doble escritura (`password_confirmation` + regla `confirmed`).
*   **Dashboards:** `/dashboard` redirige al panel del rol (`admin.dashboard`, `refugio.dashboard`, `adoptante.dashboard`); se quitó el link “Dashboard” genérico que se duplicaba con el panel.
*   **Fotos:** la grilla del landing y el detalle usan `object-contain` con fondo `bg-gray-100`, sin recortar la imagen.
*   **Landing:** patitas `🐾` animadas (`@keyframes paw-walk`) sobre la franja verde, caminando y desvaneciéndose.
*   **Subida:** publicaciones hasta 10 MB + `mimes`/`mimetypes`/`dimensions`; perfil y registro hasta 2 MB + `mimes`/`mimetypes`.
