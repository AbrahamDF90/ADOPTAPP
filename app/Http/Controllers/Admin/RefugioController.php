<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Provincia;
use App\Models\Refugio;
use App\Services\Refugios\CrearRefugioAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RefugioController extends Controller
{
    public function __construct(private CrearRefugioAction $crear) {}

    /**
     * Muestra el formulario para dar de alta un nuevo Refugio.
     *
     * Patrón de Diseño: MVC (Model-View-Controller) - Delega la vista.
     */
    public function create()
    {
        $provincias = Provincia::orderBy('nombre')->get();

        return view('admin.refugios.create', compact('provincias'));
    }

    /**
     * Procesa, valida y guarda los datos del nuevo Refugio.
     *
     * Patrones de Diseño:
     * 1. Active Record: Uso de los modelos User y Refugio para interactuar con la BD.
     * 2. Transaction Script: Uso de DB::transaction para garantizar atomicidad.
     */
    public function store(Request $request)
    {
        // Validación: Asegura que los datos cumplan las reglas antes de tocar la BD.
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'], // El email debe ser único
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'localidad_id' => ['required', 'integer', 'exists:localidades,id'],
            'direccion' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:50'],
        ]);

        // HU-48: la transacción y el alta viven en CrearRefugioAction.
        $this->crear->execute($request->only(['nombre', 'email', 'password', 'localidad_id', 'direccion', 'telefono']));

        // Redirección al panel con mensaje de éxito
        return redirect()->route('admin.dashboard')->with('success', 'Refugio creado con éxito.');
    }

    /**
     * Muestra el formulario para editar un refugio.
     */
    public function edit(Refugio $refugio)
    {
        $provincias = Provincia::orderBy('nombre')->get();

        return view('admin.refugios.edit', compact('refugio', 'provincias'));
    }

    /**
     * Actualiza los datos del refugio.
     *
     * Patrón: Active Record.
     */
    public function update(Request $request, Refugio $refugio)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'localidad_id' => ['required', 'integer', 'exists:localidades,id'],
            'direccion' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:50'],
        ]);

        $refugio->update($request->only('nombre', 'localidad_id', 'direccion', 'telefono'));

        return redirect()->route('admin.refugios.index')->with('success', 'Refugio actualizado correctamente.');
    }

    /**
     * Bloquea o desbloquea un refugio.
     *
     * Patrones de Diseño:
     * 1. Transaction Script: Al bloquear, también se dan de baja todas sus publicaciones activas.
     * 2. Active Record: Uso de update() en el refugio y en sus publicaciones.
     */
    public function toggleActivo(Refugio $refugio)
    {
        DB::transaction(function () use ($refugio) {
            // Invertimos el estado actual (si está activo, lo bloqueamos; si está bloqueado, lo activamos).
            $nuevoEstado = ! $refugio->activo;
            $refugio->update(['activo' => $nuevoEstado]);

            if (! $nuevoEstado) {
                // HU-36: bloquear despublica sus publicaciones activas y cierra
                // las solicitudes activas (misma regla que HU-37). Sin soft delete,
                // para poder reactivarlas al desbloquear.
                $refugio->publicaciones()->where('estado', 'activa')->get()->each(function ($publicacion) {
                    $publicacion->update([
                        'estado' => 'baja',
                        'motivo_baja' => 'Refugio bloqueado por el administrador.',
                    ]);

                    $publicacion->solicitudes()
                        ->whereIn('estado', ['pendiente', 'en_entrevista'])
                        ->update([
                            'estado' => 'cerrada',
                            'motivo_cierre' => 'Refugio bloqueado por el administrador.',
                        ]);
                });
            } else {
                // Desbloquear reactiva solo las publicaciones que se dieron de
                // baja por el bloqueo; las bajas legítimas conservan su motivo.
                $refugio->publicaciones()
                    ->where('estado', 'baja')
                    ->where('motivo_baja', 'Refugio bloqueado por el administrador.')
                    ->update(['estado' => 'activa', 'motivo_baja' => null]);
            }
        });

        $mensaje = $refugio->activo
            ? 'Refugio habilitado correctamente. Sus publicaciones fueron reactivadas.'
            : 'Refugio bloqueado y sus publicaciones dadas de baja.';

        return back()->with('success', $mensaje);
    }
}
