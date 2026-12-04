<?php

namespace App\Http\Controllers;

use App\Models\Fournisseur;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FournisseurController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->autoriser();

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        $query = Fournisseur::query();

        // Filtrer par boutique
        // Les propriétaires et employés ne voient que les fournisseurs de leur boutique
        if ($user->isEmploye() || $user->isOwner()) {
            $query->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $query->where('boutique_id', $boutiqueId);
        }

        // Filtres
        if ($request->filled('search')) {
            $query->recherche($request->search);
        }

        if ($request->filled('statut')) {
            $query->where('actif', $request->statut === 'actif');
        }

        $fournisseurs = $query->orderBy('nom')->paginate(20);

        // Statistiques (filtrées par boutique)
        $statsQuery = Fournisseur::query();
        if ($user->isEmploye() || $user->isOwner()) {
            $statsQuery->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $statsQuery->where('boutique_id', $boutiqueId);
        }

        $stats = [
            'total_fournisseurs' => (clone $statsQuery)->count(),
            'fournisseurs_actifs' => (clone $statsQuery)->where('actif', true)->count(),
            'fournisseurs_inactifs' => (clone $statsQuery)->where('actif', false)->count(),
        ];

        return view('fournisseurs.index', compact('fournisseurs', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriser();

        return view('fournisseurs.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->autoriser();

        $request->validate([
            'nom' => 'required|string|max:255',
            'contact_nom' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:fournisseurs,email',
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'ville' => 'nullable|string|max:100',
            'code_postal' => 'nullable|string|max:10',
            'pays' => 'nullable|string|max:100',
            'site_web' => 'nullable|url',
            'notes' => 'nullable|string',
        ]);

        // SÉCURITÉ : pas de $request->all() (mass assignment de boutique_id, user_id, solde_compte...)
        // boutique_id et user_id sont attribués automatiquement par le trait BelongsToTenant
        Fournisseur::create($request->only([
            'nom', 'contact_nom', 'email', 'telephone', 'adresse', 'ville',
            'code_postal', 'pays', 'site_web', 'notes',
        ]));

        return redirect()->route('fournisseurs.index')
            ->with('success', 'Fournisseur créé avec succès !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Fournisseur $fournisseur)
    {
        $this->autoriser($fournisseur);

        // La vue fournisseurs.show n'existe pas (et la relation Produit::category non plus) :
        // on redirige vers la fiche de modification pour éviter une erreur 500.
        return redirect()->route('fournisseurs.edit', $fournisseur);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Fournisseur $fournisseur)
    {
        $this->autoriser($fournisseur);

        return view('fournisseurs.edit', compact('fournisseur'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Fournisseur $fournisseur)
    {
        $this->autoriser($fournisseur);

        $request->validate([
            'nom' => 'required|string|max:255',
            'contact_nom' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:fournisseurs,email,' . $fournisseur->id,
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'ville' => 'nullable|string|max:100',
            'code_postal' => 'nullable|string|max:10',
            'pays' => 'nullable|string|max:100',
            'site_web' => 'nullable|url',
            'notes' => 'nullable|string',
            'actif' => 'boolean',
        ]);

        // SÉCURITÉ : pas de $request->all() (mass assignment de boutique_id, user_id, solde_compte...)
        $data = $request->only([
            'nom', 'contact_nom', 'email', 'telephone', 'adresse', 'ville',
            'code_postal', 'pays', 'site_web', 'notes',
        ]);
        // La case "actif" décochée n'est pas envoyée par le navigateur
        $data['actif'] = $request->boolean('actif');

        $fournisseur->update($data);

        return redirect()->route('fournisseurs.index')
            ->with('success', 'Fournisseur modifié avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Fournisseur $fournisseur)
    {
        $this->autoriser($fournisseur);

        // Vérifier si le fournisseur a des produits
        if ($fournisseur->produits()->count() > 0) {
            return back()->with('error', 'Impossible de supprimer ce fournisseur car il a des produits associés.');
        }

        $fournisseur->delete();

        return redirect()->route('fournisseurs.index')
            ->with('success', 'Fournisseur supprimé avec succès !');
    }

    /**
     * Toggle le statut actif/inactif
     */
    public function toggle(Fournisseur $fournisseur)
    {
        $this->autoriser($fournisseur);

        $fournisseur->update(['actif' => !$fournisseur->actif]);

        $status = $fournisseur->actif ? 'activé' : 'désactivé';
        return back()->with('success', "Fournisseur {$status} avec succès !");
    }

    /**
     * Vérifier l'accès au module fournisseurs et, le cas échéant, que le fournisseur
     * appartient à la boutique de l'utilisateur (sauf super admin)
     */
    protected function autoriser(?Fournisseur $fournisseur = null): void
    {
        $user = auth()->user();

        // Pas de permissions de module "fournisseurs" : on s'appuie sur la permission d'onglet
        if (!$user->canAccessSidebarItem('fournisseurs')) {
            abort(403, 'Vous n\'avez pas accès aux fournisseurs.');
        }

        if ($fournisseur && !$user->isSuperAdmin() && (int) $fournisseur->boutique_id !== (int) $user->boutique_id) {
            abort(403, 'Accès non autorisé à ce fournisseur.');
        }
    }
}
