<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;

class SetTenantContext
{
    public function __construct(private TenantContext $tenantContext)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        // SÉCURITÉ : un compte suspendu pendant qu'il est connecté perd immédiatement sa session
        if ($user && $user->actif === false) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Votre compte est désactivé. Contactez l\'administrateur.',
            ]);
        }

        $this->tenantContext->setFromUser($user);

        if ($user) {
            if ($user->isSuperAdmin()) {
                // Seul le super admin peut travailler sur une boutique choisie en session
                $this->tenantContext->setBoutiqueId(session('boutique_active') ? (int) session('boutique_active') : null);
            } else {
                // SÉCURITÉ : pour les propriétaires et employés, la boutique active est toujours
                // leur propre boutique. On écrase la session pour qu'aucune valeur forgée
                // (ex. /boutiques/select/{id}) ne donne accès aux données d'une autre boutique.
                if ((int) session('boutique_active') !== (int) $user->boutique_id) {
                    if ($user->boutique_id) {
                        session(['boutique_active' => $user->boutique_id]);
                    } else {
                        session()->forget('boutique_active');
                    }
                }
                $this->tenantContext->setBoutiqueId($user->boutique_id);
            }
        }

        return $next($request);
    }
}
