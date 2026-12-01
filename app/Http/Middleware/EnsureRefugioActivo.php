<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HU-36: un refugio bloqueado no puede usar ninguna ruta /refugio/*, aunque
 * tenga una sesión abierta. La autenticación ya ocurrió en `auth`; acá se
 * valida el estado del perfil (defensa en profundidad con el login).
 */
class EnsureRefugioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->role === 'refugio' && ! $user->refugio?->activo) {
            abort(403, 'Tu cuenta de refugio está bloqueada. Contactá al administrador.');
        }

        return $next($request);
    }
}
