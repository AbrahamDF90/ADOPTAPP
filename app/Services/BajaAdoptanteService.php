<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Patrón: Service Layer + Transaction Script.
 *
 * HU-34 / HU-51: centraliza la baja de una cuenta. Si el usuario tiene perfil
 * de adoptante, cancela sus solicitudes activas y hace soft delete del perfil
 * y del usuario dentro de la misma transacción. Así la baja desde
 * `Adoptante\PerfilController` y desde el `ProfileController` de Breeze no
 * dejan fichas a medias.
 */
class BajaAdoptanteService
{
    public function darDeBaja(User $user): void
    {
        $adoptante = $user->adoptante;

        DB::transaction(function () use ($user, $adoptante) {
            if ($adoptante) {
                $adoptante->solicitudes()
                    ->whereIn('estado', ['pendiente', 'en_entrevista'])
                    ->update([
                        'estado' => 'cancelada',
                        'motivo_cierre' => 'Cuenta del adoptante dada de baja.',
                    ]);

                $adoptante->delete();
            }

            $user->delete();
        });
    }
}
