<?php

namespace App\Services;

use App\Models\Publicacion;
use Illuminate\Support\Facades\DB;

/**
 * Patrón: Service Layer + Transaction Script.
 *
 * HU-37: la baja de una publicación cierra sus solicitudes activas antes del
 * soft delete. Se usa un `update()` masivo a propósito: no hay eventos por
 * fila que necesitemos disparar y así la operación es atómica y barata.
 */
class BajaPublicacionService
{
    public function darDeBaja(Publicacion $publicacion, string $motivoBaja, string $motivoSolicitudes): void
    {
        DB::transaction(function () use ($publicacion, $motivoBaja, $motivoSolicitudes) {
            $publicacion->solicitudes()
                ->whereIn('estado', ['pendiente', 'en_entrevista'])
                ->update([
                    'estado' => 'cerrada',
                    'motivo_cierre' => $motivoSolicitudes,
                ]);

            $publicacion->update([
                'estado' => 'baja',
                'motivo_baja' => $motivoBaja,
            ]);

            $publicacion->delete();
        });
    }
}
