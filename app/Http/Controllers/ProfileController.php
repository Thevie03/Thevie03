<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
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
        $user = $request->user();
        $boutiqueActive = null;

        // Récupérer la boutique active
        if ($user->isAdmin()) {
            $selectedBoutiqueId = session('boutique_active');
            if ($selectedBoutiqueId) {
                $boutiqueActive = \App\Models\Boutique::find($selectedBoutiqueId);
            }
        } elseif ($user->isOwner() || $user->isEmploye()) {
            $boutiqueActive = $user->boutique;
        }

        return view('profile.edit', [
            'user' => $user,
            'boutiqueActive' => $boutiqueActive,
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

        return Redirect::route('dashboard')
            ->with('status', 'profile-updated')
            ->with('success', 'Profil mis à jour avec succès !');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current-password'],
        ]);

        $user = $request->user();

        // SÉCURITÉ / intégrité : les suppressions en cascade (ventes, dépenses, caisses, contrats…)
        // détruiraient les données de la boutique. Le super admin et les propriétaires ne peuvent
        // pas supprimer leur compte ici ; un employé ayant des ventes non plus.
        if ($user->isSuperAdmin() || $user->isOwner()
            || \App\Models\Boutique::where('owner_id', $user->id)->exists()
            || \App\Models\Vente::withoutGlobalScopes()->where('user_id', $user->id)->exists()) {
            return Redirect::route('profile.edit')
                ->with('error', 'La suppression de ce compte n\'est pas autorisée depuis le profil. Contactez l\'administrateur.');
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
