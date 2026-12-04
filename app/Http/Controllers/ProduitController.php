<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;
use App\Models\Produit;
use App\Models\Boutique;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProduitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->autoriser('read');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Construire la requête
        $baseQuery = Produit::with('boutique');

        // Filtrer par boutique
        // Les propriétaires et employés ne voient que les produits de leur boutique
        if ($user->isEmploye() || $user->isOwner()) {
            $baseQuery->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $baseQuery->where('boutique_id', $boutiqueId);
        }

        // Recherche
        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->where(function($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                  ->orWhere('categorie', 'like', "%{$search}%")
                  ->orWhere('code_produit', 'like', "%{$search}%");
            });
        }

        // Filtre par catégorie
        if ($request->filled('categorie')) {
            $baseQuery->where('categorie', $request->categorie);
        }

        // Filtre par statut de stock
        if ($request->filled('stock_status')) {
            switch ($request->stock_status) {
                case 'faible':
                    $baseQuery->whereRaw('quantite_stock <= stock_minimum');
                    break;
                case 'rupture':
                    $baseQuery->where('quantite_stock', 0);
                    break;
                case 'disponible':
                    $baseQuery->where('quantite_stock', '>', 0);
                    break;
            }
        }

        // Optimisation : Select uniquement les colonnes nécessaires
        $produits = (clone $baseQuery)
            ->select('produits.id', 'produits.nom', 'produits.code_produit', 'produits.categorie',
                     'produits.prix_achat', 'produits.prix_vente', 'produits.quantite_stock', 'produits.stock_minimum',
                     'produits.boutique_id', 'produits.image', 'produits.created_at')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        // Optimisation : Calculer toutes les statistiques en une seule requête
        $statsQuery = clone $baseQuery;
        $statsData = $statsQuery
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN quantite_stock <= stock_minimum THEN 1 ELSE 0 END) as stock_faible,
                SUM(CASE WHEN quantite_stock = 0 THEN 1 ELSE 0 END) as rupture,
                COALESCE(SUM(quantite_stock * prix_achat), 0) as valeur_stock
            ')
            ->first();

        $stats = [
            'total' => $statsData->total ?? 0,
            'stock_faible' => $statsData->stock_faible ?? 0,
            'rupture' => $statsData->rupture ?? 0,
            'valeur_stock' => $statsData->valeur_stock ?? 0,
        ];

        // Statistiques par catégorie
        $statsParCategorie = Produit::select('categorie',
                DB::raw('COUNT(*) as total_produits'),
                DB::raw('SUM(quantite_stock) as total_stock'),
                DB::raw('SUM(quantite_stock * prix_achat) as valeur_stock'),
                DB::raw('SUM(CASE WHEN quantite_stock <= stock_minimum THEN 1 ELSE 0 END) as stock_faible'),
                DB::raw('SUM(CASE WHEN quantite_stock = 0 THEN 1 ELSE 0 END) as rupture')
            )
            ->when($user->isEmploye() || $user->isOwner(), function($q) use ($user) {
                $q->where('boutique_id', $user->boutique_id);
            })
            ->when($boutiqueId, function($q) use ($boutiqueId) {
                $q->where('boutique_id', $boutiqueId);
            })
            ->groupBy('categorie')
            ->orderBy('total_produits', 'desc')
            ->get();

        // Catégories pour le filtre avec icônes
        $categories = Produit::select('categorie')
            ->when($user->isEmploye() || $user->isOwner(), function($q) use ($user) {
                $q->where('boutique_id', $user->boutique_id);
            })
            ->when($boutiqueId, function($q) use ($boutiqueId) {
                $q->where('boutique_id', $boutiqueId);
            })
            ->distinct()
            ->pluck('categorie')
            ->filter();

        // La liste paginée et les raccourcis de catégorie remplacent l'ancien affichage
        // « tous les produits groupés par catégorie » (non paginé, coûteux)
        return view('produits.index', compact('produits', 'stats', 'categories', 'statsParCategorie'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriser('create');

        $user = auth()->user();

        $boutiquesQuery = Boutique::where('actif', true)->orderBy('nom');

        // Seul le super admin peut choisir une boutique ; les autres ne voient que la leur
        if (!$user->isSuperAdmin()) {
            $boutiques = $boutiquesQuery->where('id', $user->boutique_id)->get();
        } else {
            $boutiques = $boutiquesQuery->get();
        }

        $boutiqueId = !$user->isSuperAdmin()
            ? $user->boutique_id
            : (session('boutique_active') ?? $boutiques->first()->id ?? null);

        // SÉCURITÉ : Category n'a pas de scope tenant -> ne pas exposer les catégories des autres boutiques
        $categoriesParBoutique = Category::active()
            ->when(!$user->isSuperAdmin(), function ($q) use ($user) {
                $q->where('boutique_id', $user->boutique_id);
            })
            ->orderBy('nom')
            ->get()
            ->groupBy('boutique_id')
            ->map(function($categories) {
                return $categories->map(fn($categorie) => [
                    'id' => $categorie->id,
                    'nom' => $categorie->nom,
                ]);
            })
            ->mapWithKeys(function($categories, $key) {
                return [(string) ($key ?? '') => $categories];
            });

        $categories = $boutiqueId
            ? $categoriesParBoutique->get((string) $boutiqueId, collect())
            : collect();

        // Récupérer les fournisseurs actifs de la boutique
        $fournisseursQuery = \App\Models\Fournisseur::where('actif', true);
        if (!$user->isSuperAdmin()) {
            $fournisseursQuery->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $fournisseursQuery->where('boutique_id', $boutiqueId);
        }
        $fournisseurs = $fournisseursQuery->orderBy('nom')->get();

        return view('produits.create', compact(
            'boutiques',
            'categories',
            'categoriesParBoutique',
            'fournisseurs',
            'boutiqueId',
            'user'
        ));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->autoriser('create');

        $user = auth()->user();

        // SÉCURITÉ : seul le super admin peut choisir la boutique ; les autres utilisent toujours la leur
        if (!$user->isSuperAdmin()) {
            $request->merge(['boutique_id' => $user->boutique_id]);
        }

        try {
            $request->validate([
                'nom' => 'required|string|max:255',
                'categorie' => 'required|string|max:255',
                'description' => 'nullable|string',
                'prix_achat' => 'nullable|numeric|min:0',
                'prix_vente' => 'required|numeric|min:0',
                'quantite_stock' => 'required|integer|min:0',
                'stock_minimum' => 'required|integer|min:0',
                'boutique_id' => 'required|exists:boutiques,id',
                // Le fournisseur doit appartenir à la même boutique
                'fournisseur_id' => [
                    'nullable',
                    \Illuminate\Validation\Rule::exists('fournisseurs', 'id')
                        ->where(fn($q) => $q->where('boutique_id', $request->input('boutique_id'))),
                ],
                'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
                'code_produit' => $this->regleCodeBarre(),
            ], $this->messagesCodeBarre());
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur de validation',
                    'errors' => $e->errors()
                ], 422);
            }
            throw $e;
        }

        // SÉCURITÉ : pas de $request->all() (mass assignment : user_id, image, code_produit...)
        $data = $request->only([
            'nom', 'categorie', 'description', 'prix_achat', 'prix_vente',
            'quantite_stock', 'stock_minimum', 'boutique_id', 'fournisseur_id',
        ]);
        $data['user_id'] = $user->id;

        // Code-barres : celui scanné/saisi (code fabricant), sinon un EAN-13 interne généré
        $data['code_produit'] = $request->filled('code_produit')
            ? $request->input('code_produit')
            : \App\Support\CodeBarre::generer();

        // Si le prix d'achat n'est pas renseigné, le mettre à 0
        if (empty($data['prix_achat'])) {
            $data['prix_achat'] = 0;
        }

        // Gérer l'upload d'image
        if ($request->hasFile('image')) {
            $data['image'] = $this->enregistrerImage($request->file('image'));
        }

        // Création du produit et du mouvement initial dans une même transaction
        [$produit, $mouvement] = DB::transaction(function () use ($data, $request) {
            $produit = Produit::create($data);

            // Créer un mouvement de stock pour l'ajout initial
            $mouvement = $produit->mouvementsStock()->create([
                'type' => 'entree',
                'quantite' => $request->quantite_stock,
                'motif' => 'Stock initial',
                'user_id' => auth()->id(),
                'boutique_id' => $produit->boutique_id
            ]);

            return [$produit, $mouvement];
        });

        // Déclencher la notification
        NotificationService::notifierMouvementStock($mouvement, $produit, auth()->user());

        // Si c'est une requête AJAX (depuis le POS), retourner JSON
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Produit créé avec succès !',
                'produit' => [
                    'id' => $produit->id,
                    'nom' => $produit->nom,
                    'prix_vente' => $produit->prix_vente,
                    'quantite_stock' => $produit->quantite_stock
                ]
            ]);
        }

        return redirect()->route('produits.index')
            ->with('success', 'Produit créé avec succès !');
    }

    /**
     * Display the specified resource.
     */
    /**
     * Planche d'étiquettes code-barres à imprimer (1 à 200 étiquettes)
     */
    public function etiquettes(Request $request, Produit $produit)
    {
        $this->autoriser('read');
        $this->verifierBoutique($produit);

        if (empty($produit->code_produit)) {
            $produit->update(['code_produit' => \App\Support\CodeBarre::generer()]);
        }

        $quantite = max(1, min(200, (int) $request->query('quantite', 24)));

        return view('produits.etiquettes', compact('produit', 'quantite'));
    }

    public function show(Produit $produit)
    {
        $this->autoriser('read');
        $this->verifierBoutique($produit);

        $produit->load(['boutique', 'mouvementsStock.user']);

        // Statistiques du produit
        $stats = [
            'ventes_total' => $produit->venteDetails()->sum('quantite'),
            'chiffre_affaires' => $produit->venteDetails()->sum(DB::raw('quantite * prix_unitaire')),
            'derniere_vente' => $produit->venteDetails()
                ->join('ventes', 'vente_details.vente_id', '=', 'ventes.id')
                ->orderBy('ventes.created_at', 'desc')
                ->first()
        ];

        return view('produits.show', compact('produit', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Produit $produit)
    {
        $this->autoriser('update');
        $this->verifierBoutique($produit);

        $user = auth()->user();

        $boutiquesQuery = Boutique::where('actif', true)->orderBy('nom');

        // Seul le super admin peut choisir une boutique ; les autres ne voient que la leur
        if (!$user->isSuperAdmin()) {
            $boutiques = $boutiquesQuery->where('id', $user->boutique_id)->get();
        } else {
            $boutiques = $boutiquesQuery->get();
        }

        // SÉCURITÉ : Category n'a pas de scope tenant -> ne pas exposer les catégories des autres boutiques
        $categoriesParBoutique = Category::active()
            ->when(!$user->isSuperAdmin(), function ($q) use ($user) {
                $q->where('boutique_id', $user->boutique_id);
            })
            ->orderBy('nom')
            ->get()
            ->groupBy('boutique_id')
            ->map(function($categories) {
                return $categories->map(fn($categorie) => [
                    'id' => $categorie->id,
                    'nom' => $categorie->nom,
                ]);
            })
            ->mapWithKeys(function($categories, $key) {
                return [(string) ($key ?? '') => $categories];
            });

        $categories = $categoriesParBoutique->get((string) $produit->boutique_id, collect());

        return view('produits.edit', compact(
            'produit',
            'boutiques',
            'categories',
            'categoriesParBoutique',
            'user'
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Produit $produit)
    {
        $this->autoriser('update');
        $this->verifierBoutique($produit);

        $user = auth()->user();

        // SÉCURITÉ : seul le super admin peut déplacer un produit vers une autre boutique
        if (!$user->isSuperAdmin()) {
            $request->merge(['boutique_id' => $produit->boutique_id]);
        }

        $request->validate([
            'nom' => 'required|string|max:255',
            'categorie' => 'required|string|max:255',
            'description' => 'nullable|string',
            'prix_achat' => 'nullable|numeric|min:0',
            'prix_vente' => 'required|numeric|min:0',
            'quantite_stock' => 'required|integer|min:0',
            'stock_minimum' => 'required|integer|min:0',
            'boutique_id' => 'required|exists:boutiques,id',
            // Le fournisseur doit appartenir à la même boutique
            'fournisseur_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('fournisseurs', 'id')
                    ->where(fn($q) => $q->where('boutique_id', $request->input('boutique_id'))),
            ],
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'code_produit' => $this->regleCodeBarre($produit),
        ], $this->messagesCodeBarre());

        // SÉCURITÉ : pas de $request->all() (mass assignment : user_id, image, code_produit...)
        $data = $request->only([
            'nom', 'categorie', 'description', 'prix_achat', 'prix_vente',
            'quantite_stock', 'stock_minimum', 'boutique_id',
        ]);
        // Code-barres modifiable ; vidé => on garde l'existant (ou on en génère un) : jamais de produit sans code
        if ($request->filled('code_produit')) {
            $data['code_produit'] = $request->input('code_produit');
        } elseif (empty($produit->code_produit)) {
            $data['code_produit'] = \App\Support\CodeBarre::generer();
        }
        if ($request->has('fournisseur_id')) {
            $data['fournisseur_id'] = $request->input('fournisseur_id');
        }
        // La case "Produit actif" décochée n'est pas envoyée par le navigateur
        $data['actif'] = $request->boolean('actif');

        // Si le prix d'achat n'est pas renseigné, le mettre à 0
        if (empty($data['prix_achat'])) {
            $data['prix_achat'] = 0;
        }

        // Gérer l'upload d'image
        if ($request->hasFile('image')) {
            // Supprimer l'ancienne image
            $this->supprimerImage($produit->image);

            $data['image'] = $this->enregistrerImage($request->file('image'));
        }

        $produit->update($data);

        return redirect()->route('produits.index')
            ->with('success', 'Produit modifié avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Produit $produit)
    {
        $this->autoriser('delete');
        $this->verifierBoutique($produit);

        // Vérifier si le produit a des ventes
        if ($produit->venteDetails()->exists()) {
            return redirect()->route('produits.index')
                ->with('error', 'Impossible de supprimer ce produit car il a des ventes associées.');
        }

        // Supprimer l'image si elle existe
        $this->supprimerImage($produit->image);

        $produit->delete();

        return redirect()->route('produits.index')
            ->with('success', 'Produit supprimé avec succès !');
    }

    /**
     * Ajuster le stock d'un produit
     */
    public function ajusterStock(Request $request, Produit $produit)
    {
        $this->autoriserStock();
        $this->verifierBoutique($produit);

        $request->validate([
            'type' => 'required|in:entree,sortie',
            'quantite' => 'required|integer|min:1',
            'motif' => 'required|string|max:255'
        ]);

        $quantite = $request->type === 'entree' ? (int) $request->quantite : -(int) $request->quantite;

        // Mise à jour du stock et mouvement dans une transaction, avec verrou sur la ligne produit
        $mouvement = DB::transaction(function () use ($request, $produit, $quantite) {
            $produitVerrouille = Produit::whereKey($produit->id)->lockForUpdate()->first();

            // Empêcher un stock négatif
            if ($request->type === 'sortie' && $produitVerrouille->quantite_stock < (int) $request->quantite) {
                return null;
            }

            // Mettre à jour le stock
            $produitVerrouille->increment('quantite_stock', $quantite);

            // Créer un mouvement de stock
            return $produitVerrouille->mouvementsStock()->create([
                'type' => $request->type,
                'quantite' => $request->quantite,
                'motif' => $request->motif,
                'user_id' => auth()->id(),
                'boutique_id' => $produitVerrouille->boutique_id
            ]);
        });

        if (!$mouvement) {
            return redirect()->route('produits.show', $produit)
                ->with('error', "Stock insuffisant. Stock disponible : {$produit->quantite_stock}");
        }

        // Déclencher la notification
        NotificationService::notifierMouvementStock($mouvement, $produit, auth()->user());

        return redirect()->route('produits.show', $produit)
            ->with('success', 'Stock ajusté avec succès !');
    }

    /**
     * Code-barres : facultatif, lettres/chiffres/tiret/point (pas d'espaces), unique toutes boutiques
     * (la colonne code_produit est unique en base).
     */
    protected function regleCodeBarre(?Produit $produit = null): array
    {
        return [
            'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9.\-]+$/',
            \Illuminate\Validation\Rule::unique('produits', 'code_produit')->ignore($produit?->id),
        ];
    }

    protected function messagesCodeBarre(): array
    {
        return [
            'code_produit.max' => 'Le code-barres ne peut pas dépasser 64 caractères.',
            'code_produit.regex' => 'Le code-barres ne peut contenir que des lettres, des chiffres, des tirets et des points (sans espaces).',
            'code_produit.unique' => 'Ce code-barres est déjà attribué à un autre produit.',
        ];
    }

    /**
     * Vérifier la permission de l'utilisateur sur le module produits
     * (le super admin et les propriétaires ont toutes les permissions via isAdmin())
     */
    protected function autoriser(string $action): void
    {
        $user = auth()->user();

        if ($action === 'read' && $user->canAccessSidebarItem('produits')) {
            return;
        }

        if (!$user->canAccess('produits', $action)) {
            abort(403, 'Vous n\'avez pas la permission d\'effectuer cette action sur les produits.');
        }
    }

    /**
     * L'ajustement de stock relève du module stock (ou de la modification de produit)
     */
    protected function autoriserStock(): void
    {
        $user = auth()->user();

        if (!$user->canAccess('stock', 'create') && !$user->canAccess('stock', 'update') && !$user->canAccess('produits', 'update')) {
            abort(403, 'Vous n\'avez pas la permission d\'ajuster le stock.');
        }
    }

    /**
     * Vérifier que le produit appartient à la boutique de l'utilisateur (sauf super admin)
     */
    protected function verifierBoutique(Produit $produit): void
    {
        $user = auth()->user();

        if (!$user->isSuperAdmin() && (int) $produit->boutique_id !== (int) $user->boutique_id) {
            abort(403, 'Accès non autorisé à ce produit.');
        }
    }

    /**
     * Enregistrer une image de produit de façon sûre :
     * extension déduite du contenu réel (jamais celle fournie par le client) et nom aléatoire.
     */
    protected function enregistrerImage($image): string
    {
        $extension = strtolower($image->extension() ?: 'jpg');
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif'], true)) {
            $extension = 'jpg';
        }

        $imageName = time() . '_' . Str::random(16) . '.' . $extension;
        $image->move(public_path('images/produits'), $imageName);

        return 'images/produits/' . $imageName;
    }

    /**
     * Supprimer une image de produit uniquement si elle se trouve dans images/produits
     */
    protected function supprimerImage(?string $chemin): void
    {
        if (!$chemin) {
            return;
        }

        $chemin = 'images/produits/' . basename($chemin);
        if (is_file(public_path($chemin))) {
            @unlink(public_path($chemin));
        }
    }
}
