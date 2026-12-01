<?php

namespace App\Services\Solicitudes;

use App\Models\Refugio;
use App\Models\Solicitud;
use App\Notifications\SolicitudStatusNotification;
use Illuminate\Support\Facades\DB;

/**
 * HU-45/48: agenda o reprograma la entrevista con fecha.
 */
class AgendarEntrevistaService
{
    public function execute(Solicitud $solicitud, Refugio $refugio, string $fecha): Solicitud|string
    {
        $resultado = DB::transaction(function () use ($solicitud, $refugio, $fecha) {
            $solicitud = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $publicacion = $solicitud->publicacion()->lockForUpdate()->firstOrFail();

            abort_if($publicacion->refugio_id !== $refugio->id, 403, 'No tienes permiso para agendar esta entrevista.');

            if (! in_array($solicitud->estado, ['pendiente', 'en_entrevista'], true)) {
                return 'estado_invalido';
            }

            $solicitud->update(['estado' => 'en_entrevista', 'fecha_entrevista' => $fecha]);

            return $solicitud;
        });

        if ($resultado instanceof Solicitud) {
            $resultado->loadMissing('adoptante.user');
            $resultado->adoptante?->user?->notify(new SolicitudStatusNotification(
                'en_entrevista',
                'Tu entrevista fue agendada para el '.$resultado->fecha_entrevista->format('d/m/Y H:i').'.',
                $resultado->id,
                $resultado->publicacion_id,
            ));
        }

        return $resultado;
    }
}
