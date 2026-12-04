<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Boutique;
use Illuminate\Support\Str;

class BoutiqueController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $currentTheme = 'default';

        // SÉCURITÉ : seul le super admin voit la liste de toutes les boutiques.
        // Les propriétaires et employés ne voient que leur propre boutique.
        if (!$user->isSuperAdmin()) {
            $boutiques = Boutique::where('id', $user->boutique_id)->get();
            // Utiliser le thème de la boutique de l'utilisateur
            if ($user->boutique) {
                $currentTheme = $user->boutique->theme;
            }
        } else {
            // Pour le super admin, montrer toutes les boutiques actives (avec cache)
            $boutiques = \App\Services\CacheService::getActiveBoutiques();
            // Si une boutique est déjà sélectionnée en session, utiliser son thème
            $selectedBoutiqueId = session('boutique_active');
            if ($selectedBoutiqueId) {
                $selectedBoutique = \App\Services\CacheService::getBoutique($selectedBoutiqueId);
                if ($selectedBoutique) {
                    $currentTheme = $selectedBoutique->theme_color ?? 'default';
                }
            }
        }

        return view('boutiques.index', compact('boutiques', 'currentTheme'));
    }

    public function select($id)
    {
        $user = auth()->user();

        // SÉCURITÉ : un propriétaire ou un employé ne peut sélectionner que sa propre boutique
        if (!$user->isSuperAdmin() && (int) $id !== (int) $user->boutique_id) {
            abort(403, 'Vous ne pouvez accéder qu\'à votre propre boutique.');
        }

        $boutique = \App\Services\CacheService::getBoutique($id);
        if (!$boutique) {
            abort(404, 'Boutique introuvable');
        }
        session(['boutique_active' => $boutique->id]);

        return redirect()->route('dashboard')->with('success', 'Boutique sélectionnée avec succès');
    }

    /**
     * Vérifier que l'utilisateur peut modifier cette boutique :
     * le super admin, ou le propriétaire de la boutique uniquement (pas les employés).
     */
    protected function autoriserGestion(Boutique $boutique): void
    {
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return;
        }

        if ((int) $boutique->owner_id !== (int) $user->id) {
            abort(403, 'Vous ne pouvez modifier que votre propre boutique.');
        }
    }

    /**
     * Afficher le formulaire d'édition d'une boutique
     */
    public function edit(Boutique $boutique)
    {
        $this->autoriserGestion($boutique);

        return view('boutiques.edit', compact('boutique'));
    }

    /**
     * Mettre à jour une boutique
     */
    public function update(Request $request, Boutique $boutique)
    {
        $this->autoriserGestion($boutique);

        // Seuls les champs validés sont enregistrés (owner_id, actif... ne sont jamais modifiables ici)
        $data = $request->validate([
            'nom' => 'required|string|max:255',
            'description' => 'nullable|string',
            'adresse' => 'required|string|max:500',
            'telephone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'devise' => 'required|string|in:FCFA,EUR,USD,XOF',
            // SVG exclu : il peut contenir du JavaScript (XSS) une fois servi depuis public/
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'theme_color' => 'nullable|string|in:default,blue,green,purple,orange,abaya',
        ]);
        unset($data['logo']);

        // Gérer l'upload du logo
        if ($request->hasFile('logo')) {
            // Supprimer l'ancien logo s'il existe (valeur brute : l'accesseur renvoie une URL)
            $ancienLogo = $boutique->getRawOriginal('logo');
            if ($ancienLogo) {
                $ancienChemin = public_path('images/logos/' . basename($ancienLogo));
                if (is_file($ancienChemin)) {
                    @unlink($ancienChemin);
                }
            }

            $logo = $request->file('logo');
            // Extension déduite du contenu réel du fichier, pas du nom fourni par le client
            $logoName = Str::slug($boutique->nom) . '_' . time() . '.' . $logo->guessExtension();
            $logo->move(public_path('images/logos'), $logoName);
            $data['logo'] = $logoName;
        }

        $boutique->update($data);

        // Invalider le cache de la boutique
        \App\Services\CacheService::forgetBoutique($boutique->id);

        return redirect()->route('dashboard')
            ->with('success', 'Boutique mise à jour avec succès !');
    }
}
