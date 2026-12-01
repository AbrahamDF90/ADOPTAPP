<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Adoptante;
use App\Models\Refugio;
use App\Services\ReactivarAdoptanteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Patrón: MVC (Model-View-Controller).
 *
 * Controlador de solo lectura para el panel Admin (HU-26).
 * Lista adoptantes y refugios con Eager Loading para evitar N+1.
 *
 * No modifica ni depende de Admin\RefugioController (HU-09): solo lectura.
 *
 * Deuda Técnica: si se agregan filtros complejos (búsqueda, orden,
 * exportaciones) o el controlador supera las 50 líneas, extraer a
 * Admin\UsuarioService (Service Layer, ver docs/ARQUITECTURA.md sección 2).
 */
class UsuarioController extends Controller
{
    /**
     * Lista los adoptantes registrados con su usuario asociado.
     *
     * Patrón: Active Record + Eager Loading (with) para evitar N+1.
     *
     * @return View
     */
    public function adoptantes()
    {
        $adoptantes = Adoptante::with('user')
            ->latest()
            ->paginate(15);

        return view('admin.usuarios.adoptantes', compact('adoptantes'));
    }

    /**
     * HU-51: lista los adoptantes dados de baja con su historial de adopciones.
     *
     * Patrón: Active Record + Eager Loading con `onlyTrashed()` en el adoptante
     * y `withTrashed()` en el usuario y en la publicación de cada adopción.
     *
     * @return View
     */
    public function adoptantesBaja()
    {
        $adoptantes = Adoptante::onlyTrashed()
            ->with([
                'user' => fn ($query) => $query->withTrashed(),
                'adopciones' => fn ($query) => $query->with([
                    'publicacion' => fn ($publicacion) => $publicacion->withTrashed(),
                ]),
            ])
            ->latest('deleted_at')
            ->paginate(15);

        return view('admin.usuarios.adoptantes-baja', compact('adoptantes'));
    }

    /**
     * HU-51: reactiva una cuenta de adoptante dada de baja.
     *
     * La restauración de usuario y perfil vive en `ReactivarAdoptanteService`;
     * las solicitudes canceladas y las adopciones se conservan.
     */
    public function reactivar(int $id, ReactivarAdoptanteService $reactivador): RedirectResponse
    {
        $adoptante = Adoptante::onlyTrashed()->findOrFail($id);

        $reactivador->reactivar($adoptante);

        return back()->with('success', 'Adoptante reactivado. Su historial se conserva.');
    }

    /**
     * Lista los refugios registrados con su usuario y estado activo.
     *
     * Patrón: Active Record + Eager Loading.
     *
     * @return View
     */
    public function refugios()
    {
        $refugios = Refugio::with('user')
            ->latest()
            ->paginate(15);

        return view('admin.usuarios.refugios', compact('refugios'));
    }
}
