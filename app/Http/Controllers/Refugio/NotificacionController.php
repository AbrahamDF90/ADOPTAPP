<?php

namespace App\Http\Controllers\Refugio;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * HU-42: bandeja de notificaciones del refugio.
 *
 * Patrón: MVC + Active Record (relaciones polimórficas de Laravel).
 * `$request->user()->notifications()` solo devuelve las notificaciones del
 * usuario logueado; `findOrFail` evita leer o marcar las de otro refugio.
 */
class NotificacionController extends Controller
{
    /**
     * Lista las notificaciones del refugio, paginadas, con el contador de no leídas.
     */
    public function index(Request $request): View
    {
        $notificaciones = $request->user()->notifications()->paginate(10);
        $noLeidas = $request->user()->unreadNotifications()->count();

        return view('refugio.notificaciones.index', compact('notificaciones', 'noLeidas'));
    }

    /**
     * Marca como leída una notificación propia.
     */
    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $notificacion = $request->user()->notifications()->findOrFail($id);
        $notificacion->markAsRead();

        return back()->with('success', 'Notificación marcada como leída.');
    }
}
