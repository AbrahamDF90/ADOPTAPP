<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\BajaAdoptanteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     *
     * HU-51: ambos caminos de baja usan `BajaAdoptanteService`. Para un
     * adoptante, además del soft delete del usuario, se da de baja el perfil
     * y se cancelan las solicitudes activas. Para refugio/admin solo se da de
     * baja la cuenta; la ficha del refugio queda como deuda (HU-36/48).
     *
     * El logout va después de la transacción: si la baja falla, la sesión
     * sigue abierta; con SoftDeletes no hay resurrección de la fila.
     */
    public function destroy(Request $request, BajaAdoptanteService $bajas): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $bajas->darDeBaja($request->user());

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
