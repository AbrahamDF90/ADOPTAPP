<?php

namespace App\Services\Solicitudes;

use App\Models\Refugio;
use App\Models\Solicitud;
use App\Notifications\SolicitudStatusNotification;
use Illuminate\Support\Facades\DB;

/**
 * HU-44/48: rechaza con motivo, libera cupo y notifica.
 */
class RechazarSolicitudService
{
    public function execute(Solicitud $solicitud, Refugio $refugio, string $motivo): Solicitud|string
    {
        $resultado = DB::transaction(function () use ($solicitud, $refugio, $motivo) {
            $solicitud = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $publicacion = $solicitud->publicacion()->lockForUpdate()->firstOrFail();

            abort_if($publicacion->refugio_id !== $refugio->id, 403, 'No tienes permiso para rechazar esta solicitud.');

            if (! in_array($solicitud->estado, ['pendiente', 'en_entrevista'], true)) {
                return 'estado_invalido';
            }

            $solicitud->update(['estado' => 'rechazada', 'motivo_cierre' => $motivo]);

            $activas = $publicacion->solicitudes()
                ->whereIn('estado', ['pendiente', 'en_entrevista'])
                ->count();

            $publicacion->update(['estado' => $activas >= 3 ? 'completa' : 'activa']);

            return $solicitud;
        });

        if ($resultado instanceof Solicitud) {
            $resultado->loadMissing('adoptante.user');
            $resultado->adoptante?->user?->notify(new SolicitudStatusNotification(
                'rechazada',
                'Tu solicitud fue rechazada. Motivo: '.$motivo,
                $resultado->id,
                $resultado->publicacion_id,
            ));
        }

        return $resultado;
    }
}
