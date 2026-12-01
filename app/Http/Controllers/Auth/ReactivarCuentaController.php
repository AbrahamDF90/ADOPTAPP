<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Adoptante;
use App\Models\User;
use App\Services\ReactivarAdoptanteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * HU-51: reactivación autoservicio de una cuenta de adoptante dada de baja.
 *
 * No se puede usar el login normal porque el guard ignora los soft-deleted.
 * Acá se busca con `withTrashed`, se verifica la contraseña y se restauran
 * usuario y perfil. El historial (solicitudes canceladas y adopciones) queda
 * intacto; no se resucitan solicitudes.
 */
class ReactivarCuentaController extends Controller
{
    public function __construct(private ReactivarAdoptanteService $reactivador) {}

    public function create(): View
    {
        return view('auth.reactivar-cuenta');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::withTrashed()->where('email', $request->input('email'))->first();

        if (! $user || ! $user->trashed() || ! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales no coinciden o la cuenta no está dada de baja.',
            ]);
        }

        $adoptante = Adoptante::withTrashed()->where('user_id', $user->id)->first();

        if (! $adoptante) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales no coinciden o la cuenta no está dada de baja.',
            ]);
        }

        $user = $this->reactivador->reactivar($adoptante);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('adoptante.dashboard')
            ->with('success', 'Tu cuenta fue reactivada. Tu historial de adopciones sigue acá.');
    }
}
