<?php

namespace App\Services\Solicitudes;

use App\Models\Adoptante;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Notifications\NuevaSolicitudRecibida;
use Illuminate\Support\Facades\DB;

/**
 * HU-16/39/46/48: crea una solicitud con lock, cupo y re-solicitud por estado activo.
 */
class RegistrarSolicitudService
{
    public function execute(Publicacion $publicacion, Adoptante $adoptante): Solicitud|string
    {
        $resultado = DB::transaction(function () use ($publicacion, $adoptante) {
            $publicacion = Publicacion::whereKey($publicacion->id)->lockForUpdate()->firstOrFail();

            if ($publicacion->estado !== 'activa') {
                return 'no_disponible';
            }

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

        if ($resultado instanceof Solicitud) {
            $publicacion->refugio->user?->notify(new NuevaSolicitudRecibida($resultado));
        }

        return $resultado;
    }
}
