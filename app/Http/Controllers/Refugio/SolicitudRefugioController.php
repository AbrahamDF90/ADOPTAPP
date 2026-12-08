<?php

namespace App\Http\Controllers\Refugio;

use App\Http\Controllers\Controller;
use App\Models\Solicitud;
use App\Services\Solicitudes\AceptarSolicitudService;
use App\Services\Solicitudes\AgendarEntrevistaService;
use App\Services\Solicitudes\RechazarSolicitudService;
use App\Services\Solicitudes\RevertirAdopcionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * HU-19/20/21/40/44/45/48: el controlador valida/autoriza/redirige.
 * Las reglas de negocio y transacciones viven en los servicios de Solicitudes.
 */
class SolicitudRefugioController extends Controller
{
    public function __construct(
        private AceptarSolicitudService $aceptarService,
        private RevertirAdopcionService $revertirService,
        private RechazarSolicitudService $rechazarService,
        private AgendarEntrevistaService $agendarService,
    ) {}

    public function index(Request $request): View
    {
        $request->validate(['estado' => 'nullable|in:pendiente,en_entrevista,aceptada,cerrada,cancelada,rechazada']);

        $refugio = Auth::user()->refugio;

        $solicitudes = Solicitud::with(['publicacion.raza.especie', 'publicacion.raza', 'adoptante.user'])
            ->whereHas('publicacion', fn ($q) => $q->where('refugio_id', $refugio->id))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->input('estado')))
            ->latest()
            ->paginate(10);

        return view('refugio.solicitudes.index', compact('solicitudes'));
    }

    public function show(Solicitud $solicitud): View
    {
        $refugio = Auth::user()->refugio;

        if ($solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para ver esta solicitud.');
        }

        $solicitud->load(['publicacion.raza.especie', 'publicacion.raza', 'adoptante.user', 'adoptante.adopciones.publicacion.raza.especie']);

        return view('refugio.solicitudes.show', compact('solicitud'));
    }

    public function aceptar(Solicitud $solicitud): RedirectResponse
    {
        $refugio = Auth::user()->refugio;

        if (! $refugio || $solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para aceptar esta solicitud.');
        }

        $resultado = $this->aceptarService->execute($solicitud, $refugio);

        return match ($resultado) {
            'estado_invalido' => redirect()->route('refugio.solicitudes.show', $solicitud)->with('error', 'La solicitud no está en un estado válido para aceptarse.'),
            'no_disponible' => redirect()->route('refugio.solicitudes.show', $solicitud)->with('error', 'La publicación ya no está disponible para adopción.'),
            'ya_adoptada' => redirect()->route('refugio.solicitudes.show', $solicitud)->with('error', 'La publicación ya tiene una adopción activa.'),
            default => redirect()->route('refugio.solicitudes.index')->with('success', 'Solicitud aceptada. La mascota fue marcada como adoptada.'),
        };
    }

    public function revertir(Solicitud $solicitud): RedirectResponse
    {
        $refugio = Auth::user()->refugio;

        if (! $refugio || $solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para revertir esta adopción.');
        }

        if ($this->revertirService->execute($solicitud, $refugio) === 'sin_adopcion') {
            return redirect()->route('refugio.solicitudes.show', $solicitud)->with('error', 'No hay una adopción activa para revertir.');
        }

        return redirect()->route('refugio.solicitudes.index')->with('success', 'Adopción revertida. La publicación volvió a estar disponible.');
    }

    public function rechazar(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $refugio = Auth::user()->refugio;

        if (! $refugio || $solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para rechazar esta solicitud.');
        }

        $request->validate(['motivo_cierre' => ['required', 'string', 'max:255']]);

        if ($this->rechazarService->execute($solicitud, $refugio, $request->motivo_cierre) === 'estado_invalido') {
            abort(422, 'La solicitud no está en un estado válido para rechazarse.');
        }

        return redirect()->route('refugio.solicitudes.index')->with('success', 'Solicitud rechazada. El adoptante recibió el motivo.');
    }

    public function agendarEntrevista(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $refugio = Auth::user()->refugio;

        if (! $refugio || $solicitud->publicacion->refugio_id !== $refugio->id) {
            abort(403, 'No tienes permiso para agendar esta entrevista.');
        }

        $request->validate(['fecha_entrevista' => ['required', 'date', 'after_or_equal:today']]);

        if ($this->agendarService->execute($solicitud, $refugio, $request->fecha_entrevista) === 'estado_invalido') {
            abort(422, 'La solicitud no está en un estado válido para agendar la entrevista.');
        }

        return redirect()->route('refugio.solicitudes.show', $solicitud)->with('success', 'Entrevista agendada correctamente.');
    }
}
