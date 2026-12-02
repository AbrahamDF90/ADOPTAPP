<?php

namespace App\Http\Controllers;

use App\Models\Provincia;
use App\Models\Publicacion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Muestra la galería pública de mascotas en adopción.
     *
     * Patrones de Diseño aplicados:
     * 1. MVC (Model-View-Controller): Delega la presentación a la vista 'welcome'.
     * 2. Active Record: Utiliza el modelo Publicacion para consultar la BD.
     * 3. Eager Loading (Carga Ansiosa): Uso de 'with("refugio")' para evitar el problema de consultas N+1.
     */
    public function index(Request $request)
    {
        $request->validate([
            'provincia_id' => ['nullable', 'integer', 'exists:provincias,id'],
            'localidad_id' => ['nullable', 'integer', 'exists:localidades,id'],
        ]);

        $publicaciones = Publicacion::with(['refugio.localidad', 'raza.especie'])
            ->where('estado', 'activa')
            ->when($request->filled('provincia_id'), function ($q) use ($request) {
                $q->whereHas('refugio.localidad', fn ($l) => $l->where('provincia_id', $request->input('provincia_id')));
            })
            ->when($request->filled('localidad_id'), function ($q) use ($request) {
                $q->whereHas('refugio', fn ($r) => $r->where('localidad_id', $request->input('localidad_id')));
            })
            ->orderBy('created_at', 'asc')
            ->paginate(12);

        $provincias = Provincia::orderBy('nombre')->get();

        return view('welcome', compact('publicaciones', 'provincias'));
    }

    /**
     * Muestra el detalle de una publicación específica.
     *
     * Patrón de Diseño: Route Model Binding (Laravel inyecta el modelo automáticamente).
     * Patrón: MVC (Retorna la vista de detalle).
     *
     * @return View
     */
    public function show(Publicacion $publicacion)
    {
        // Validación de seguridad: Si la publicación no está activa, no se puede ver.
        if ($publicacion->estado !== 'activa') {
            abort(404, 'Esta publicación no está disponible.');
        }

        return view('publicaciones.show', compact('publicacion'));
    }
}
