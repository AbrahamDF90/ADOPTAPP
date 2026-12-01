<?php

namespace App\Services;

use App\Models\Adoptante;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Patrón: Service Layer + Transaction Script.
 *
 * HU-51: reactiva una cuenta de adoptante dada de baja. Restaura el usuario y
 * el perfil, pero NO resucita solicitudes: las que se cancelaron al darse de
 * baja quedan como historial. Las adopciones nunca se borraron.
 */
class ReactivarAdoptanteService
{
    public function reactivar(Adoptante $adoptante): User
    {
        $user = User::withTrashed()->findOrFail($adoptante->user_id);

        DB::transaction(function () use ($user, $adoptante) {
            $user->restore();
            $adoptante->restore();
        });

        return $user->refresh();
    }
}
