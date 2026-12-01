<?php

namespace App\Services\Solicitudes;

use App\Models\Adopcion;
use App\Models\Refugio;
use App\Models\Solicitud;
use App\Notifications\SolicitudStatusNotification;
use Illuminate\Support\Facades\DB;

/**
 * HU-21/38/48: revierte una adopción y recalcula el estado de la publicación.
 */
class RevertirAdopcionService
{
    public function execute(Solicitud $solicitud, Refugio $refugio): string
    {
        $resultado = DB::transaction(function () use ($solicitud, $refugio) {
            $solicitud = Solicitud::whereKey($solicitud->id)->lockForUpdate()->firstOrFail();
            $publicacion = $solicitud->publicacion()->lockForUpdate()->firstOrFail();

            abort_if($publicacion->refugio_id !== $refugio->id, 403, 'No tienes permiso para revertir esta adopción.');

            $adopcion = Adopcion::where('publicacion_id', $publicacion->id)
                ->where('adoptante_id', $solicitud->adoptante_id)
                ->where('estado_adopcion', 'activa')
                ->first();

            if (! $adopcion) {
                return 'sin_adopcion';
            }

            $adopcion->update([
                'estado_adopcion' => 'cancelada',
                'motivo_cancelacion' => 'Adopción no concretada.',
            ]);

            $solicitud->update(['estado' => 'pendiente']);

            $otraActiva = Adopcion::where('publicacion_id', $publicacion->id)
                ->where('id', '!=', $adopcion->id)
                ->where('estado_adopcion', 'activa')
                ->exists();

            if (! $otraActiva) {
                $activas = $publicacion->solicitudes()
                    ->whereIn('estado', ['pendiente', 'en_entrevista'])
                    ->count();

                $publicacion->update(['estado' => $activas >= 3 ? 'completa' : 'activa']);
            }

            return 'ok';
        });

        if ($resultado === 'ok') {
            $solicitud->refresh();
            $solicitud->loadMissing('adoptante.user');
            $solicitud->adoptante?->user?->notify(new SolicitudStatusNotification(
                'revertida',
                'Tu adopción fue revertida. La solicitud volvió a estado pendiente.',
                $solicitud->id,
                $solicitud->publicacion_id,
            ));
        }

        return $resultado;
    }
}
