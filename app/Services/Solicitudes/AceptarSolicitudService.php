<?php

namespace App\Services\Solicitudes;

use App\Models\Adopcion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Notifications\SolicitudStatusNotification;
use Illuminate\Support\Facades\DB;

/**
 * HU-20/40/48: acepta una solicitud de forma idempotente.
 * Encapsula lock, revalidación, cierre de las demás, creación de la adopción
 * y notificación al adoptante. El controlador solo valida/autoriza/redirige.
 */
class AceptarSolicitudService
{
    public function execute(Solicitud $solicitud, Refugio $refugio): Adopcion|string
    {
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

            if (Adopcion::where('publicacion_id', $publicacion->id)->where('estado_adopcion', 'activa')->exists()) {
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

            $adopcion = Adopcion::create([
                'publicacion_id' => $publicacion->id,
                'adoptante_id' => $solicitud->adoptante_id,
                'estado_adopcion' => 'activa',
                'estado_mascota' => 'adoptada',
                'fecha_adopcion' => now()->toDateString(),
            ]);

            return $adopcion;
        });

        if ($resultado instanceof Adopcion) {
            $solicitud->refresh();
            $solicitud->loadMissing('adoptante.user');
            $solicitud->adoptante?->user?->notify(new SolicitudStatusNotification(
                'aceptada',
                '¡Tu solicitud fue aceptada! El refugio se contactará con vos.',
                $solicitud->id,
                $solicitud->publicacion_id,
            ));
        }

        return $resultado;
    }
}
