<?php

namespace App\Http\Controllers;

use App\Models\Especie;
use App\Models\Localidad;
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
            'especie_id' => ['nullable', 'integer', 'exists:especies,id'],
            'sexo' => ['nullable', 'string', 'in:macho,hembra'],
        ]);

        // Alcance actual: Formosa (Formosa). La ubicación sigue normalizada en
        // provincias/localidades (4FN + georef) y lista para escalar a nivel
        // nacional cuando se habilite el filtro por zona.
        $formosa = Localidad::whereHas('provincia', fn ($p) => $p->where('nombre', 'Formosa'))
            ->where('nombre', 'Formosa')
            ->first();

        $publicaciones = Publicacion::with(['refugio.localidad', 'raza.especie'])
            ->where('estado', 'activa')
            ->when($formosa, fn ($q) => $q->whereHas('refugio', fn ($r) => $r->where('localidad_id', $formosa->id)))
            ->when($request->filled('especie_id'), fn ($q) => $q->whereHas('raza', fn ($r) => $r->where('especie_id', $request->input('especie_id'))))
            ->when($request->filled('sexo'), fn ($q) => $q->where('sexo', $request->input('sexo')))
            ->orderBy('created_at', 'asc')
            ->paginate(12)->withQueryString();

        $especies = Especie::orderBy('nombre')->get();

        return view('welcome', compact('publicaciones', 'especies'));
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
