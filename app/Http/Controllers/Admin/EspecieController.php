<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Especie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * HU-50: CRUD de tipos de animal.
 *
 * Patrón: MVC + Active Record. Solo el admin accede (middleware role:admin).
 * No se borra: se desactiva para no romper las publicaciones históricas.
 */
class EspecieController extends Controller
{
    public function index(): View
    {
        $especies = Especie::withCount('razas')
            ->orderBy('nombre')
            ->paginate(15);

        return view('admin.especies.index', compact('especies'));
    }

    public function create(): View
    {
        return view('admin.especies.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:especies,nombre'],
        ]);

        Especie::create([
            'nombre' => $request->input('nombre'),
            'activo' => true,
        ]);

        return redirect()->route('admin.especies.index')->with('success', 'Especie creada correctamente.');
    }

    public function edit(Especie $especie): View
    {
        return view('admin.especies.edit', compact('especie'));
    }

    public function update(Request $request, Especie $especie): RedirectResponse
    {
        $request->validate([
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('especies', 'nombre')->ignore($especie->id),
            ],
        ]);

        $especie->update(['nombre' => $request->input('nombre')]);

        return redirect()->route('admin.especies.index')->with('success', 'Especie actualizada correctamente.');
    }

    public function toggleActivo(Especie $especie): RedirectResponse
    {
        $especie->update(['activo' => ! $especie->activo]);

        $mensaje = $especie->activo
            ? 'Especie activada correctamente.'
            : 'Especie desactivada. Sus razas no se ofrecerán en nuevas publicaciones.';

        return back()->with('success', $mensaje);
    }
}
