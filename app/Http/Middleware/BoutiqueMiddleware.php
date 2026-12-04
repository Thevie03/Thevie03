<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class BoutiqueMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        // Optimisation : Utiliser le cache pour éviter les requêtes répétées
        // Cache de 5 minutes pour les informations utilisateur avec boutique
        $userCacheKey = "user_boutique_{$user->id}";
        $userBoutique = \Illuminate\Support\Facades\Cache::remember($userCacheKey, 300, function () use ($user) {
            if ($user->boutique_id && !$user->relationLoaded('boutique')) {
                $user->load(['boutique' => function($query) {
                    $query->select('id', 'nom', 'owner_id', 'actif', 'devise', 'theme_color', 'logo');
                }]);
            }
            return $user->boutique;
        });

        // Si la boutique n'existe plus (supprimée), nettoyer le boutique_id
        if ($user->boutique_id && !$userBoutique) {
            $user->update(['boutique_id' => null]);
            \Illuminate\Support\Facades\Cache::forget($userCacheKey);
        }

        // Si c'est un utilisateur normal (USER/employe), vérifier qu'il a une boutique assignée
        if ($user->isEmploye() && !$user->boutique_id) {
            abort(403, 'Aucune boutique assignée. Contactez l\'administrateur.');
        }

        // Si c'est un utilisateur normal avec une boutique, définir automatiquement la session
        if ($user->isEmploye() && $user->boutique_id && !session('boutique_active')) {
            session(['boutique_active' => $user->boutique_id]);
        }

        // Si c'est un propriétaire de boutique, définir automatiquement sa boutique dans la session
        // IMPORTANT : Même avec une acquisition définitive, un propriétaire reste un propriétaire
        // et doit voir son dashboard de boutique, pas le dashboard du super admin
        if ($user->isOwner() && $user->boutique_id && !session('boutique_active')) {
            session(['boutique_active' => $user->boutique_id]);
        }

        // Si c'est le super admin unique (thevie06@gmail.com)
        // Seul cet utilisateur peut accéder au dashboard admin
        if ($user->isSuperAdmin()) {
            // Si le super admin accède à une route admin, laisser passer sans vérifier la boutique
            if ($request->routeIs('admin.*')) {
                return $next($request);
            }

            // Pour les autres routes, vérifier qu'il a sélectionné une boutique
            if (!session('boutique_active')) {
                // Si le super admin n'a pas de boutique active, rediriger vers la sélection
                return redirect()->route('boutiques.index');
            }
        }

        return $next($request);
    }
}
