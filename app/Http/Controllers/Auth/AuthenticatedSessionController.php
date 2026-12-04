<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = auth()->user();

        // Enregistrer la dernière connexion
        $user->update(['last_login_at' => now()]);

        // Redirection selon le rôle
        // IMPORTANT : Vérifier d'abord si c'est un propriétaire de boutique
        // Un propriétaire de boutique (même avec rôle 'admin') doit TOUJOURS voir son dashboard de boutique
        // Seul le super admin unique (thevie06@gmail.com) doit voir le dashboard admin

        // Recharger l'utilisateur avec la relation boutique pour s'assurer que tout est à jour
        $user->refresh();

        // Charger la relation boutique avec owner_id pour vérifier isOwner()
        // Vérifier d'abord si la boutique existe avant de charger
        if ($user->boutique_id) {
            if (!$user->relationLoaded('boutique')) {
                $user->load(['boutique' => function($query) {
                    $query->select('id', 'nom', 'owner_id', 'actif', 'devise', 'theme_color', 'logo');
                }]);
            }

            // Si la boutique n'existe plus (supprimée), nettoyer le boutique_id
            if (!$user->boutique) {
                $user->update(['boutique_id' => null]);
            }
        }

        // PRIORITÉ 1 : Vérifier si c'est un propriétaire de boutique
        // Un propriétaire de boutique (même avec rôle 'admin') doit TOUJOURS voir son dashboard de boutique
        // Cette vérification doit être faite EN PREMIER pour éviter qu'un propriétaire soit traité comme super admin
        if ($user->boutique_id && $user->isOwner()) {
            session(['boutique_active' => $user->boutique_id]);
            return redirect()->route('dashboard');
        }

        // PRIORITÉ 2 : Vérifier si c'est le super admin unique (thevie06@gmail.com)
        // Seul cet utilisateur peut accéder au dashboard admin
        if ($user->isSuperAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        // PRIORITÉ 3 : Pour tous les autres (employés ou autres admins avec boutique), rediriger vers le dashboard de boutique
        if ($user->boutique_id) {
            session(['boutique_active' => $user->boutique_id]);
            return redirect()->route('dashboard');
        }

        // Si aucun cas ne correspond, rediriger vers le dashboard par défaut
        return redirect()->route('dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
