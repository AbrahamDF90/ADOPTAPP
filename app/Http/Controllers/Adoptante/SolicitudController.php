<?php

namespace App\Http\Controllers\Adoptante;

use App\Http\Controllers\Controller;
use App\Models\Publicacion;
use App\Models\Solicitud;
use App\Services\Solicitudes\RegistrarSolicitudService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * HU-16/39/46/48: el controlador valida/autoriza/redirige; la regla de cupo,
 * lock, re-solicitud y notificación viven en RegistrarSolicitudService.
 */
class SolicitudController extends Controller
{
    public function __construct(private RegistrarSolicitudService $registrar) {}

    public function store(Request $request, Publicacion $publicacion)
    {
        $adoptante = auth()->user()->adoptante;
        $resultado = $this->registrar->execute($publicacion, $adoptante);

        return match ($resultado) {
            'no_disponible' => back()->with('error', 'Esta mascota ya no está disponible para adopción.'),
            'duplicada' => back()->with('error', 'Ya enviaste una solicitud para esta mascota.'),
            'lleno' => back()->with('error', 'Esta publicación ya alcanzó el máximo de 3 solicitudes.'),
            default => redirect()->route('publicaciones.show', $publicacion)->with('success', '¡Solicitud enviada con éxito! El refugio se contactará con vos.'),
        };
    }

    public function cancelar(Solicitud $solicitud)
    {
        if ($solicitud->adoptante_id !== auth()->user()->adoptante->id) {
            abort(403, 'No tenés permiso para cancelar esta solicitud.');
        }

        if ($solicitud->estado !== 'pendiente') {
            return back()->with('error', 'Solo podés cancelar solicitudes en estado pendiente.');
        }

        DB::transaction(function () use ($solicitud) {
            $solicitud->update(['estado' => 'cancelada', 'motivo_cierre' => 'Cancelada por el adoptante.']);

            if ($solicitud->publicacion->estado === 'completa') {
                $solicitud->publicacion->update(['estado' => 'activa']);
            }
        });

        return back()->with('success', 'Solicitud cancelada correctamente.');
    }
}
