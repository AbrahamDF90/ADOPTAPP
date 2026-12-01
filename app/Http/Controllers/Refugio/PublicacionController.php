<?php

namespace App\Http\Controllers\Refugio;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicacionRequest;
use App\Models\Especie;
use App\Models\Publicacion;
use App\Models\Raza;
use App\Services\BajaPublicacionService;
use App\Services\FotoPublicacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicacionController extends Controller
{
    public function __construct(private FotoPublicacionService $fotos, private BajaPublicacionService $bajas) {}

    /**
     * Muestra el formulario para subir una nueva mascota.
     *
     * Patrón: MVC. Los catálogos activos se pasan a la vista para los
     * selects dependientes de especie y raza (HU-50).
     */
    public function create(): View
    {
        return view('refugio.publicaciones.create', $this->datosFormulario(new Publicacion));
    }

    /**
     * Guarda la publicación con especie/raza del catálogo y edad en meses.
     *
     * Patrón: Active Record. La validación de pertenencia raza → especie
     * vive en `PublicacionRequest`.
     */
    public function store(PublicacionRequest $request): RedirectResponse
    {
        $rutaFoto = $this->fotos->guardar($request->file('foto'));

        Publicacion::create([
            'refugio_id' => auth()->user()->refugio->id,
            'foto' => $rutaFoto,
            'especie_id' => $request->input('especie_id'),
            'raza_id' => $request->input('raza_id'),
            'sexo' => $request->input('sexo'),
            'tamano' => $request->input('tamano'),
            'edad_meses' => $request->edadEnMeses(),
            'estado' => 'activa',
        ]);

        return redirect()->route('refugio.dashboard')->with('success', 'Mascota publicada con éxito.');
    }

    /**
     * Muestra el formulario de edición de una publicación propia.
     */
    public function edit(Publicacion $publicacion): View
    {
        $this->autorizarPertenencia($publicacion);

        return view('refugio.publicaciones.edit', $this->datosFormulario($publicacion));
    }

    /**
     * Actualiza los datos de la publicación.
     *
     * Patrones: Active Record y Storage Pattern (la foto es opcional).
     */
    public function update(PublicacionRequest $request, Publicacion $publicacion): RedirectResponse
    {
        $this->autorizarPertenencia($publicacion);

        if ($request->hasFile('foto')) {
            $publicacion->foto = $this->fotos->guardar($request->file('foto'), $publicacion->foto);
        }

        $publicacion->fill([
            'especie_id' => $request->input('especie_id'),
            'raza_id' => $request->input('raza_id'),
            'sexo' => $request->input('sexo'),
            'tamano' => $request->input('tamano'),
            'edad_meses' => $request->edadEnMeses(),
        ])->save();

        return redirect()->route('refugio.dashboard')->with('success', 'Publicación actualizada correctamente.');
    }

    /**
     * Da de baja lógica (SoftDelete) una publicación del refugio.
     *
     * Patrón: SoftDeletes + Transaction Script. `BajaPublicacionService`
     * cierra las solicitudes activas y da de baja la publicación en una
     * sola transacción para no dejar solicitudes huérfanas.
     */
    public function destroy(Request $request, Publicacion $publicacion): RedirectResponse
    {
        $this->autorizarPertenencia($publicacion);

        $request->validate([
            'motivo_baja' => ['required', 'string', 'max:255'],
        ]);

        $this->bajas->darDeBaja(
            $publicacion,
            $request->motivo_baja,
            'Publicación dada de baja por el refugio.',
        );

        return redirect()->route('refugio.dashboard')->with('success', 'Publicación dada de baja correctamente.');
    }

    private function autorizarPertenencia(Publicacion $publicacion): void
    {
        if ($publicacion->refugio_id !== auth()->user()->refugio->id) {
            abort(403, 'No tenés permiso para editar esta publicación.');
        }
    }

    /**
     * Catálogos para el formulario.
     *
     * Si la publicación ya tiene una especie/raza inactiva, se incluye al
     * final para que el refugio pueda conservarla al editar otro campo.
     *
     * @return array<string, mixed>
     */
    private function datosFormulario(Publicacion $publicacion): array
    {
        $especies = Especie::activas()->orderBy('nombre')->get();

        if ($publicacion->exists && $publicacion->especie && ! $especies->contains('id', $publicacion->especie_id)) {
            $especies->push($publicacion->especie);
        }

        $razas = Raza::with('especie')
            ->where('activo', true)
            ->whereIn('especie_id', $especies->pluck('id'))
            ->orderBy('nombre')
            ->get();

        if ($publicacion->exists && $publicacion->raza && ! $razas->contains('id', $publicacion->raza_id)) {
            $razas->push($publicacion->raza);
        }

        return compact('publicacion', 'especies', 'razas');
    }
}
