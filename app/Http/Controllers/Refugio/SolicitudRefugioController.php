<?php

namespace App\Http\Controllers\Refugio;

use App\Http\Controllers\Controller;
use App\Models\Adopcion;
use App\Models\Solicitud;
use App\Notifications\SolicitudStatusNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Patrón: MVC (Model-View-Controller)
 * Patrón: Active Record (Eloquent)
 * Patrón: Eager Loading (with) para evitar consultas N+1
 *
 * HU-19: Gestión de solicitudes para el rol Refugio.
 * HU-20: Aceptación de solicitud (transaction script).
 * HU-21: Reversión de adopción (transaction script).
 */
class SolicitudRefugioController extends Controller
{
    /**
     * Lista las solicitudes de las publicaciones del refugio autenticado.
     */
    public function index(Request $request)
    {
        $request->validate([
            'estado' => 'nullable|in:pendiente,en_entrevista,aceptada,cerrada,cancelada,rechazada',
        ]);

        $refugio = Auth::user()->refugio;

        $query = Solicitud::with(['publicacion.especie', 'publicacion.raza', 'adoptante.user'])
            ->whereHas('publicacion', function ($q) use ($refugio) {
                $q->where('refugio_id', $refugio->id);
            });

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        $solicitudes = $query->latest()->paginate(10);

        return view('refugio.solicitudes.index', compact('solicitudes'));
    }

    /**
     * Muestra la ficha del adoptante (solo si la solicitud es del refugio).
     */
    public function show(Solicitud $solicitud)
    {
        $refugio = Auth::user()->refugio;

        if ($solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para ver esta solicitud.');
        }

        $solicitud->load(['publicacion.especie', 'publicacion.raza', 'adoptante.user']);

        return view('refugio.solicitudes.show', compact('solicitud'));
    }

    /**
     * HU-20 / HU-40: Acepta una solicitud de adopción de forma idempotente.
     *
     * Flujo atómico (Transaction Script + Pessimistic Locking):
     *  1. Valida la pertenencia al refugio (403).
     *  2. Dentro de la transacción bloquea la solicitud y la publicación
     *     (`lockForUpdate`) y revalida el estado, la disponibilidad y que no
     *     exista otra adopción activa para la publicación.
     *  3. Marca la solicitud como 'aceptada', la publicación como 'adoptada',
     *     cierra las demás solicitudes activas y crea la adopción.
     *
     * El orden de locks es siempre solicitud -> publicación para evitar
     * deadlocks con aceptaciones simultáneas (HU-40).
     *
     * @param  Solicitud  $solicitud  Solicitud a aceptar (Route Model Binding).
     * @return RedirectResponse
     */
    public function aceptar(Solicitud $solicitud)
    {
        $refugio = Auth::user()->refugio;

        // Seguridad: el refugio solo puede aceptar solicitudes de SUS publicaciones.
        if (! $refugio || $solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para aceptar esta solicitud.');
        }

        // TODO: Refactorizar a AceptarSolicitudService cuando el controlador supere las 50 líneas (ver docs/ARQUITECTURA.md).

        $resultado = DB::transaction(function () use ($solicitud, $refugio) {
            $solicitud = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $publicacion = $solicitud->publicacion()->lockForUpdate()->firstOrFail();

            abort_if($publicacion->refugio_id !== $refugio->id, 403, 'No tienes permiso para aceptar esta solicitud.');

            if (! in_array($solicitud->estado, ['pendiente', 'en_entrevista'], true)) {
                return 'estado_invalido';
            }

            if (! in_array($publicacion->estado, ['activa', 'completa'], true)) {
                return 'no_disponible';
            }

            $yaAdoptada = Adopcion::where('publicacion_id', $publicacion->id)
                ->where('estado_adopcion', 'activa')
                ->exists();

            if ($yaAdoptada) {
                return 'ya_adoptada';
            }

            $solicitud->update(['estado' => 'aceptada']);
            $publicacion->update(['estado' => 'adoptada']);

            $publicacion->solicitudes()
                ->where('id', '!=', $solicitud->id)
                ->whereIn('estado', ['pendiente', 'en_entrevista'])
                ->update([
                    'estado' => 'cerrada',
                    'motivo_cierre' => 'Otra solicitud fue aceptada para esta publicación.',
                ]);

            return Adopcion::create([
                'publicacion_id' => $publicacion->id,
                'adoptante_id' => $solicitud->adoptante_id,
                'estado_adopcion' => 'activa',
                'estado_mascota' => 'adoptada',
                'fecha_adopcion' => now()->toDateString(),
            ]);
        });

        if ($resultado === 'estado_invalido') {
            return redirect()
                ->route('refugio.solicitudes.show', $solicitud)
                ->with('error', 'La solicitud no está en un estado válido para aceptarse.');
        }

        if ($resultado === 'no_disponible') {
            return redirect()
                ->route('refugio.solicitudes.show', $solicitud)
                ->with('error', 'La publicación ya no está disponible para adopción.');
        }

        if ($resultado === 'ya_adoptada') {
            return redirect()
                ->route('refugio.solicitudes.show', $solicitud)
                ->with('error', 'La publicación ya tiene una adopción activa.');
        }

        // HU-41: notificar al adoptante después del commit. Si el perfil fue
        // dado de baja, la relación no se carga y simplemente no se notifica.
        $solicitud->loadMissing('adoptante.user');
        $solicitud->adoptante?->user?->notify(new SolicitudStatusNotification(
            'aceptada',
            '¡Tu solicitud fue aceptada! El refugio se contactará con vos.',
            $solicitud->id,
            $solicitud->publicacion_id,
        ));

        return redirect()
            ->route('refugio.solicitudes.index')
            ->with('success', 'Solicitud aceptada. La mascota fue marcada como adoptada.');
    }

    /**
     * HU-21: Revierte una adopción aceptada.
     *
     * Flujo atómico (Transaction Script):
     *  1. Valida que la solicitud pertenezca a una publicación del refugio autenticado.
     *  2. Valida que exista una adopción activa para esa solicitud.
     *  3. Dentro de una transacción:
     *     - Marca la adopción como 'cancelada' con motivo.
     *     - Devuelve la solicitud a 'pendiente'.
     *     - Recalcula la publicación: 'activa' si hay menos de 3 solicitudes
     *       activas, 'completa' si ya hay 3. El estado es derivado, no se fija a mano.
     *
     * Patrón de diseño: Transaction Script (DB::transaction) + MVC + Active Record.
     *
     * @param  Solicitud  $solicitud  Solicitud cuya adopción se revierte.
     * @return RedirectResponse
     */
    public function revertir(Solicitud $solicitud)
    {
        $refugio = Auth::user()->refugio;

        // Seguridad: el refugio solo puede revertir adopciones de SUS publicaciones.
        if (! $refugio || $solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para revertir esta adopción.');
        }

        // Buscar la adopción activa asociada a esta solicitud (publicación + adoptante).
        $adopcion = Adopcion::where('publicacion_id', $solicitud->publicacion_id)
            ->where('adoptante_id', $solicitud->adoptante_id)
            ->where('estado_adopcion', 'activa')
            ->first();

        // Validación: si no hay adopción activa, no se puede revertir.
        if (! $adopcion) {
            return redirect()
                ->route('refugio.solicitudes.show', $solicitud)
                ->with('error', 'No hay una adopción activa para revertir.');
        }

        // TODO: Refactorizar a RevertirAdopcionService cuando el controlador supere las 50 líneas (ver docs/ARQUITECTURA.md).

        DB::transaction(function () use ($solicitud, $adopcion) {
            // 1. Cancelar la adopción (NO se borra, solo cambia de estado).
            $adopcion->update([
                'estado_adopcion' => 'cancelada',
                'motivo_cancelacion' => 'Adopción no concretada.',
            ]);

            // 2. La solicitud vuelve a 'pendiente' antes de contar el cupo.
            $solicitud->update(['estado' => 'pendiente']);

            // 3. Bloquear la publicación y recalcular su estado desde las
            //    solicitudes activas. No se reabren las solicitudes cerradas
            //    al aceptar: eso es una decisión de negocio, no un bug.
            $publicacion = $solicitud->publicacion()->lockForUpdate()->first();

            $otraAdopcionActiva = Adopcion::where('publicacion_id', $publicacion->id)
                ->where('id', '!=', $adopcion->id)
                ->where('estado_adopcion', 'activa')
                ->exists();

            if ($otraAdopcionActiva) {
                return; // caso anómalo: la publicación sigue adoptada por otra
            }

            $activas = $publicacion->solicitudes()
                ->whereIn('estado', ['pendiente', 'en_entrevista'])
                ->count();

            $publicacion->update([
                'estado' => $activas >= 3 ? 'completa' : 'activa',
            ]);
        });

        // HU-41: avisar al adoptante que la adopción se revirtió.
        $solicitud->loadMissing('adoptante.user');
        $solicitud->adoptante?->user?->notify(new SolicitudStatusNotification(
            'revertida',
            'Tu adopción fue revertida. La solicitud volvió a estado pendiente.',
            $solicitud->id,
            $solicitud->publicacion_id,
        ));

        return redirect()
            ->route('refugio.solicitudes.index')
            ->with('success', 'Adopción revertida. La publicación volvió a estar disponible.');
    }

    /**
     * HU-44: rechaza una solicitud con motivo y libera cupo.
     *
     * Patrón: Transaction Script + Lock + recálculo de estado + Notification.
     * El motivo queda en `motivo_cierre` y la solicitud conserva su historial.
     */
    public function rechazar(Request $request, Solicitud $solicitud)
    {
        $refugio = Auth::user()->refugio;

        abort_unless(
            $refugio && $solicitud->publicacion->refugio_id === $refugio->id,
            403,
            'No tienes permiso para rechazar esta solicitud.'
        );

        $request->validate([
            'motivo_cierre' => ['required', 'string', 'max:255'],
        ]);

        $resultado = DB::transaction(function () use ($solicitud, $refugio, $request) {
            $solicitud = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $publicacion = $solicitud->publicacion()->lockForUpdate()->firstOrFail();

            abort_if($publicacion->refugio_id !== $refugio->id, 403, 'No tienes permiso para rechazar esta solicitud.');

            if (! in_array($solicitud->estado, ['pendiente', 'en_entrevista'], true)) {
                return 'estado_invalido';
            }

            $solicitud->update([
                'estado' => 'rechazada',
                'motivo_cierre' => $request->motivo_cierre,
            ]);

            $activas = $publicacion->solicitudes()
                ->whereIn('estado', ['pendiente', 'en_entrevista'])
                ->count();

            $publicacion->update([
                'estado' => $activas >= 3 ? 'completa' : 'activa',
            ]);

            return $solicitud;
        });

        if ($resultado === 'estado_invalido') {
            abort(422, 'La solicitud no está en un estado válido para rechazarse.');
        }

        $solicitud->loadMissing('adoptante.user');
        $solicitud->adoptante?->user?->notify(new SolicitudStatusNotification(
            'rechazada',
            'Tu solicitud fue rechazada. Motivo: '.$request->motivo_cierre,
            $solicitud->id,
            $solicitud->publicacion_id,
        ));

        return redirect()
            ->route('refugio.solicitudes.index')
            ->with('success', 'Solicitud rechazada. El adoptante recibió el motivo.');
    }

    /**
     * HU-45: agenda o reprograma la entrevista de una solicitud.
     *
     * Patrón: MVC + validación de fechas + Transaction Script + Notification.
     * Agendar no cambia el cupo: la solicitud sigue contando como activa.
     */
    public function agendarEntrevista(Request $request, Solicitud $solicitud)
    {
        $refugio = Auth::user()->refugio;

        abort_unless(
            $refugio && $solicitud->publicacion->refugio_id === $refugio->id,
            403,
            'No tienes permiso para agendar esta entrevista.'
        );

        $request->validate([
            'fecha_entrevista' => ['required', 'date', 'after_or_equal:today'],
        ]);

        $resultado = DB::transaction(function () use ($solicitud, $refugio, $request) {
            $solicitud = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $publicacion = $solicitud->publicacion()->lockForUpdate()->firstOrFail();

            abort_if($publicacion->refugio_id !== $refugio->id, 403, 'No tienes permiso para agendar esta entrevista.');

            if (! in_array($solicitud->estado, ['pendiente', 'en_entrevista'], true)) {
                return 'estado_invalido';
            }

            $solicitud->update([
                'estado' => 'en_entrevista',
                'fecha_entrevista' => $request->fecha_entrevista,
            ]);

            return $solicitud;
        });

        if ($resultado === 'estado_invalido') {
            abort(422, 'La solicitud no está en un estado válido para agendar la entrevista.');
        }

        // El update ocurrió sobre la instancia bloqueada: usamos esa para la
        // notificación, así `fecha_entrevista` no queda con el valor viejo.
        $solicitud = $resultado;
        $solicitud->loadMissing('adoptante.user');
        $solicitud->adoptante?->user?->notify(new SolicitudStatusNotification(
            'en_entrevista',
            'Tu entrevista fue agendada para el '.$solicitud->fecha_entrevista->format('d/m/Y H:i').'.',
            $solicitud->id,
            $solicitud->publicacion_id,
        ));

        return redirect()
            ->route('refugio.solicitudes.show', $solicitud)
            ->with('success', 'Entrevista agendada correctamente.');
    }
}
