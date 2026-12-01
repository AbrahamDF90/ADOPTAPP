<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Publicacion;
use App\Services\BajaPublicacionService;
use Illuminate\Support\Facades\DB;

/**
 * HU-27 / HU-35: supervisión de publicaciones desde el panel admin.
 *
 * Patrones: MVC + SoftDeletes + Transaction Script.
 * El listado incluye activas y dadas de baja con `withTrashed()`; restaurar
 * no es solo limpiar `deleted_at`: si la publicación venía en `baja`, vuelve
 * a `activa` (visible), pero una adopción se conserva.
 */
class PublicacionController extends Controller
{
    /**
     * Listado de publicaciones activas y dadas de baja.
     *
     * Patrones: Active Record + Eager Loading (refugio, especie y raza) +
     * SoftDeletes (`withTrashed`).
     */
    public function index()
    {
        $publicaciones = Publicacion::with(['refugio', 'especie', 'raza'])
            ->withTrashed()
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('admin.publicaciones.index', compact('publicaciones'));
    }

    /**
     * Baja administrativa: guarda el motivo, cierra solicitudes activas y
     * aplica SoftDelete.
     *
     * Patrón: Service Layer + Transaction Script (`BajaPublicacionService`).
     */
    public function destroy(Publicacion $publicacion, BajaPublicacionService $bajas)
    {
        $bajas->darDeBaja(
            $publicacion,
            'Baja administrativa',
            'Publicación dada de baja por el administrador.',
        );

        return back()->with('success', 'Publicación dada de baja correctamente.');
    }

    /**
     * Restaura una publicación eliminada lógicamente.
     *
     * Regla: si venía en `baja`, vuelve a `activa` y se limpia el motivo.
     * Si estaba `adoptada`, conserva ese estado.
     */
    public function restore($id)
    {
        $publicacion = Publicacion::withTrashed()->findOrFail($id);

        DB::transaction(function () use ($publicacion) {
            $publicacion->restore();

            if ($publicacion->estado === 'baja') {
                $publicacion->update([
                    'estado' => 'activa',
                    'motivo_baja' => null,
                ]);
            }
        });

        return back()->with('success', 'Publicación restaurada correctamente.');
    }
}
