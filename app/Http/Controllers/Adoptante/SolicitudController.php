<?php

namespace App\Http\Controllers\Adoptante;

use App\Http\Controllers\Controller;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Notifications\NuevaSolicitudRecibida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SolicitudController extends Controller
{
    /**
     * Guarda una nueva solicitud de adopción para una publicación.
     *
     * Patrones de Diseño aplicados:
     * 1. Transaction Script + Lock: el conteo del cupo, la validación de duplicados,
     *    la creación y el cambio a `completa` ocurren dentro de la misma transacción
     *    con la publicación bloqueada (`lockForUpdate`). Así dos requests simultáneos
     *    no pueden crear una cuarta solicitud (HU-39).
     * 2. Active Record: Uso de los modelos Solicitud y Publicacion.
     * 3. Middleware: La ruta está protegida para que solo los adoptantes logueados accedan.
     * 4. Notification (HU-23): se notifica al refugio solo si la solicitud se creó.
     *
     * Reglas de Negocio:
     * - No duplicar solicitudes del mismo adoptante.
     * - Máximo 3 solicitudes activas por publicación.
     * - Si llega a 3, la publicación pasa a estado 'completa'.
     */
    public function store(Request $request, Publicacion $publicacion)
    {
        $adoptante = auth()->user()->adoptante;

        // HU-39: el lock serializa el cupo por publicación. Bloqueamos, contamos,
        // validamos y creamos dentro de la misma transacción.
        $resultado = DB::transaction(function () use ($publicacion, $adoptante) {
            $publicacion = Publicacion::whereKey($publicacion->id)->lockForUpdate()->firstOrFail();

            if ($publicacion->estado !== 'activa') {
                return 'no_disponible';
            }

            // HU-46: solo bloquea si ya hay una solicitud ACTIVA; las
            // canceladas/rechazadas/cerradas permiten volver a postularse.
            $yaActiva = $publicacion->solicitudes()
                ->where('adoptante_id', $adoptante->id)
                ->whereIn('estado', ['pendiente', 'en_entrevista'])
                ->exists();

            if ($yaActiva) {
                return 'duplicada';
            }

            $activas = $publicacion->solicitudes()
                ->whereIn('estado', ['pendiente', 'en_entrevista'])
                ->count();

            if ($activas >= 3) {
                return 'lleno';
            }

            $solicitud = $publicacion->solicitudes()->create([
                'adoptante_id' => $adoptante->id,
                'estado' => 'pendiente',
            ]);

            if ($activas + 1 >= 3) {
                $publicacion->update(['estado' => 'completa']);
            }

            return $solicitud;
        });

        if ($resultado === 'no_disponible') {
            return back()->with('error', 'Esta mascota ya no está disponible para adopción.');
        }

        if ($resultado === 'duplicada') {
            return back()->with('error', 'Ya enviaste una solicitud para esta mascota.');
        }

        if ($resultado === 'lleno') {
            return back()->with('error', 'Esta publicación ya alcanzó el máximo de 3 solicitudes.');
        }

        // HU-23: notificar al refugio solo cuando la solicitud se creó.
        $refugioUser = $publicacion->refugio->user;

        if ($refugioUser) {
            $refugioUser->notify(new NuevaSolicitudRecibida($resultado));
        }

        return redirect()->route('publicaciones.show', $publicacion)
            ->with('success', '¡Solicitud enviada con éxito! El refugio se contactará con vos.');
    }

    /**
     * Cancela una solicitud de adopción pendiente.
     *
     * Patrones de Diseño:
     * 1. Active Record: Uso del modelo Solicitud.
     * 2. Transaction Script: Si la publicación estaba "completa" (por haber llegado a 3 solicitudes), al cancelar esta, vuelve a estar "activa".
     *
     * Regla de Negocio: Solo se pueden cancelar solicitudes en estado 'pendiente'.
     */
    public function cancelar(Solicitud $solicitud)
    {
        // Seguridad: Verificar que el adoptante logueado sea el dueño de la solicitud
        if ($solicitud->adoptante_id !== auth()->user()->adoptante->id) {
            abort(403, 'No tenés permiso para cancelar esta solicitud.');
        }

        // Validación: Solo se pueden cancelar las pendientes
        if ($solicitud->estado !== 'pendiente') {
            return back()->with('error', 'Solo podés cancelar solicitudes en estado pendiente.');
        }

        DB::transaction(function () use ($solicitud) {
            // 1. Cambiamos el estado de la solicitud
            $solicitud->update([
                'estado' => 'cancelada',
                'motivo_cierre' => 'Cancelada por el adoptante.',
            ]);

            // 2. Si la publicación estaba 'completa' (porque ya tenía 3), la volvemos a 'activa'
            $publicacion = $solicitud->publicacion;
            if ($publicacion->estado === 'completa') {
                $publicacion->update(['estado' => 'activa']);
            }
        });

        return back()->with('success', 'Solicitud cancelada correctamente.');
    }
}
