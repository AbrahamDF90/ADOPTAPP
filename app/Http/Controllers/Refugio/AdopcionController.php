<?php

namespace App\Http\Controllers\Refugio;

use App\Http\Controllers\Controller;
use App\Models\Adopcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * Patrón: MVC (Model-View-Controller)
 * Patrón: Active Record (Eloquent)
 *
 * HU-22: Refugio marca estado de mascota post-adopción.
 */
class AdopcionController extends Controller
{
    /**
     * HU-47: lista las adopciones de las publicaciones del refugio.
     *
     * Patrón: MVC + Eager Loading (`publicacion`, `adoptante.user`) + paginación.
     */
    public function index()
    {
        $refugio = Auth::user()->refugio;

        $adopciones = Adopcion::query()
            ->whereHas('publicacion', fn ($query) => $query->where('refugio_id', $refugio->id))
            ->with(['publicacion.raza.especie', 'publicacion.raza', 'adoptante.user'])
            ->latest()
            ->paginate(10);

        return view('refugio.adopciones.index', compact('adopciones'));
    }

    /**
     * Actualiza el estado de la mascota en una adopción.
     *
     * @return RedirectResponse
     */
    public function updateEstado(Request $request, Adopcion $adopcion)
    {
        $refugio = Auth::user()->refugio;

        // Seguridad: Validar que la adopción pertenezca a este refugio
        if ($adopcion->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para modificar esta adopción.');
        }

        // HU-47: solo se modifica una adopción activa; las canceladas son historial.
        if ($adopcion->estado_adopcion !== 'activa') {
            return back()->with('error', 'Solo se puede cambiar el estado de una adopción activa.');
        }

        // Validación estricta de los estados permitidos
        $request->validate([
            'estado_mascota' => ['required', Rule::in(['adoptada', 'fallecida', 'robada', 'perdida'])],
        ]);

        // TODO: Integrar este flujo con el evento de la HU-20 cuando esté finalizada.
        // Active Record: Actualizamos el estado
        $adopcion->update([
            'estado_mascota' => $request->input('estado_mascota'),
        ]);

        return redirect()->back()->with('success', 'Estado de la mascota actualizado correctamente.');
    }
}
