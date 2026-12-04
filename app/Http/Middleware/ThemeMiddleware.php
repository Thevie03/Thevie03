<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ThemeMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Optimisation : Utiliser le cache pour éviter les requêtes répétées
        $boutiqueActiveId = session('boutique_active');
        $theme = 'default';
        $logo = null;
        $boutique = null;

        if ($boutiqueActiveId) {
            // Cache de 5 minutes pour les informations de boutique
            $boutique = \Illuminate\Support\Facades\Cache::remember(
                "boutique_theme_{$boutiqueActiveId}",
                300, // 5 minutes
                function () use ($boutiqueActiveId) {
                    return \App\Models\Boutique::select('id', 'nom', 'theme_color', 'logo')
                        ->find($boutiqueActiveId);
                }
            );

            if ($boutique) {
                $theme = $boutique->theme_color ?? 'default';
                $logo = $boutique->logo;
            }
        } else {
            // Si pas de boutique en session, utiliser la boutique de l'utilisateur
            $user = $request->user();
            if ($user && ($user->isOwner() || $user->isEmploye()) && $user->boutique_id) {
                // Utiliser le cache pour éviter les requêtes répétées
                $userBoutiqueCacheKey = "user_boutique_theme_{$user->id}";
                $userBoutique = \Illuminate\Support\Facades\Cache::remember($userBoutiqueCacheKey, 300, function () use ($user) {
                    if (!$user->relationLoaded('boutique')) {
                        $user->load(['boutique' => function($query) {
                            $query->select('id', 'nom', 'theme_color', 'logo');
                        }]);
                    }
                    return $user->boutique;
                });

                if ($userBoutique) {
                    $boutique = $userBoutique;
                    $theme = $boutique->theme_color ?? 'default';
                    $logo = $boutique->logo;
                }
            }
        }

        // Partager le thème et le logo avec toutes les vues
        view()->share('theme', $theme);
        view()->share('logo', $logo);
        view()->share('boutiqueActive', $boutique);

        return $next($request);
    }
}
