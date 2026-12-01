<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Especie;
use App\Models\Raza;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * HU-50: CRUD de razas dependientes de la especie.
 *
 * Patrón: MVC + Active Record. Una raza en uso no puede cambiar de especie;
 * se desactiva en lugar de borrarse.
 */
class RazaController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'especie_id' => ['nullable', 'integer', 'exists:especies,id'],
        ]);

        $especies = Especie::orderBy('nombre')->get();

        $razas = Raza::with('especie')
            ->when($request->filled('especie_id'), function ($query) use ($request) {
                $query->where('especie_id', $request->input('especie_id'));
            })
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        return view('admin.razas.index', compact('razas', 'especies'));
    }

    public function create(Request $request): View
    {
        $especies = Especie::orderBy('nombre')->get();
        $especieSeleccionada = $request->integer('especie_id');

        return view('admin.razas.create', compact('especies', 'especieSeleccionada'));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'especie_id' => ['required', 'integer', 'exists:especies,id'],
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('razas', 'nombre')->where(
                    fn ($query) => $query->where('especie_id', $request->input('especie_id'))
                ),
            ],
        ]);

        Raza::create([
            'especie_id' => $request->input('especie_id'),
            'nombre' => $request->input('nombre'),
            'activo' => true,
        ]);

        return redirect()->route('admin.razas.index')->with('success', 'Raza creada correctamente.');
    }

    public function edit(Raza $raza): View
    {
        $especies = Especie::orderBy('nombre')->get();

        return view('admin.razas.edit', compact('raza', 'especies'));
    }

    public function update(Request $request, Raza $raza): RedirectResponse
    {
        $request->validate([
            'especie_id' => ['required', 'integer', 'exists:especies,id'],
            'nombre' => [
                'required',
                'string',
                'max:100',
                Rule::unique('razas', 'nombre')
                    ->where(fn ($query) => $query->where('especie_id', $request->input('especie_id')))
                    ->ignore($raza->id),
            ],
        ]);

        if ($raza->publicaciones()->withTrashed()->exists() && (int) $request->input('especie_id') !== $raza->especie_id) {
            return back()
                ->withErrors(['especie_id' => 'No se puede cambiar la especie de una raza que ya está en uso.'])
                ->withInput();
        }

        $raza->update([
            'especie_id' => $request->input('especie_id'),
            'nombre' => $request->input('nombre'),
        ]);

        return redirect()->route('admin.razas.index')->with('success', 'Raza actualizada correctamente.');
    }

    public function toggleActivo(Raza $raza): RedirectResponse
    {
        $raza->update(['activo' => ! $raza->activo]);

        $mensaje = $raza->activo
            ? 'Raza activada correctamente.'
            : 'Raza desactivada. No se ofrecerá en nuevas publicaciones, pero las existentes la conservan.';

        return back()->with('success', $mensaje);
    }
}
