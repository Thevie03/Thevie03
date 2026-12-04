<?php

namespace App\Http\Controllers;

use App\Models\Boutique;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->autoriser('read');

        $user = auth()->user();
        // Seul le super admin peut voir d'autres boutiques ; les autres voient uniquement la leur
        $boutiqueId = !$user->isSuperAdmin()
            ? $user->boutique_id
            : session('boutique_active');

        // Seul le super admin peut sélectionner une autre boutique
        if ($user->isSuperAdmin()) {
            if ($request->has('boutique_id')) {
                $boutiqueId = $request->input('boutique_id') ?: null;
            }
        }

        // Le comptage des produits doit se limiter à la boutique de la catégorie
        // (la relation produits() n'applique pas ce filtre en withCount/whereHas)
        $memeBoutique = function ($query) {
            $query->where(function ($q) {
                $q->whereColumn('produits.boutique_id', 'categories.boutique_id')
                    ->orWhereNull('categories.boutique_id');
            });
        };

        $categoriesQuery = Category::with(['boutique'])
            ->withCount(['produits' => $memeBoutique])
            ->orderBy('nom');

        // SÉCURITÉ : Category n'a pas de scope tenant -> filtre obligatoire hors super admin
        if ($boutiqueId || !$user->isSuperAdmin()) {
            $categoriesQuery->where('boutique_id', $boutiqueId);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $categoriesQuery->where(function($query) use ($search) {
                $query->where('nom', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $categoriesQuery->paginate(20);

        $statsQuery = Category::query();

        if ($boutiqueId || !$user->isSuperAdmin()) {
            $statsQuery->where('boutique_id', $boutiqueId);
        }

        $stats = [
            'total' => (clone $statsQuery)->count(),
            'actives' => (clone $statsQuery)->active()->count(),
            'avec_produits' => (clone $statsQuery)->whereHas('produits', $memeBoutique)->count(),
        ];

        // Seul le super admin peut filtrer par boutique (isAdmin() est vrai aussi pour les propriétaires)
        $boutiques = $user->isSuperAdmin()
            ? Boutique::where('actif', true)->orderBy('nom')->get()
            : collect();

        return view('categories.index', compact('categories', 'stats', 'boutiques', 'boutiqueId'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriser('create');

        $user = auth()->user();

        $icones = [
            'fas fa-tag' => 'Tag',
            'fas fa-palette' => 'Palette',
            'fas fa-tshirt' => 'T-shirt',
            'fas fa-gem' => 'Gemme',
            'fas fa-spa' => 'Spa',
            'fas fa-paint-brush' => 'Pinceau',
            'fas fa-wind' => 'Vent',
            'fas fa-shoe-prints' => 'Chaussures',
            'fas fa-ring' => 'Bague',
            'fas fa-laptop' => 'Laptop',
            'fas fa-home' => 'Maison',
            'fas fa-dumbbell' => 'Haltère',
            'fas fa-book' => 'Livre',
            'fas fa-utensils' => 'Couverts',
            'fas fa-heart' => 'Cœur',
            'fas fa-baby' => 'Bébé',
            'fas fa-box' => 'Boîte',
            'fas fa-star' => 'Étoile',
            'fas fa-crown' => 'Couronne',
            'fas fa-gift' => 'Cadeau',
        ];

        $couleurs = [
            'primary' => 'Bleu',
            'success' => 'Vert',
            'info' => 'Cyan',
            'warning' => 'Orange',
            'danger' => 'Rouge',
            'secondary' => 'Gris',
            'dark' => 'Noir',
            'light' => 'Blanc',
        ];

        // Seul le super admin peut choisir la boutique
        $boutiques = Boutique::where('actif', true)
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('id', $user->boutique_id))
            ->orderBy('nom')->get();
        // Les propriétaires et employés utilisent toujours leur boutique
        $boutiqueId = !$user->isSuperAdmin()
            ? $user->boutique_id
            : (session('boutique_active') ?? null);

        return view('categories.create', compact('icones', 'couleurs', 'boutiques', 'boutiqueId', 'user'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->autoriser('create');

        $user = $request->user();

        // SÉCURITÉ : seul le super admin peut choisir la boutique ; les autres utilisent toujours la leur
        $boutiqueId = !$user->isSuperAdmin()
            ? $user->boutique_id
            : $request->input('boutique_id', session('boutique_active'));

        if (!$boutiqueId) {
            return back()
                ->withInput()
                ->withErrors(['boutique_id' => 'Veuillez sélectionner une boutique pour cette catégorie.']);
        }

        $request->validate([
            'nom' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories')->where(fn($query) => $query->where('boutique_id', $boutiqueId)),
            ],
            // Utilisés comme classes CSS : caractères restreints
            'icone' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9 \-]+$/i'],
            'couleur' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9\-]+$/i'],
            'description' => 'nullable|string',
            'boutique_id' => [
                'nullable',
                'exists:boutiques,id',
            ],
        ]);

        Category::create([
            'nom' => $request->nom,
            'icone' => $request->icone,
            'couleur' => $request->couleur,
            'description' => $request->description,
            'boutique_id' => $boutiqueId,
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Catégorie créée avec succès !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Category $category)
    {
        $this->autoriser('read');
        $this->authorizeBoutique($category);

        // Charger uniquement les produits de la boutique de la catégorie
        // (le filtre de la relation n'est pas appliqué en eager loading)
        $category->load(['produits' => function ($query) use ($category) {
            if ($category->boutique_id) {
                $query->where('produits.boutique_id', $category->boutique_id);
            }
            $query->with('boutique');
        }]);

        $stats = [
            'total_produits' => $category->produits->count(),
            'stock_total' => $category->produits->sum('quantite_stock'),
            'valeur_stock' => $category->produits->sum(function($produit) {
                return $produit->quantite_stock * $produit->prix_achat;
            }),
        ];

        return view('categories.show', compact('category', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Category $category)
    {
        $this->autoriser('update');
        $this->authorizeBoutique($category);

        $icones = [
            'fas fa-tag' => 'Tag',
            'fas fa-palette' => 'Palette',
            'fas fa-tshirt' => 'T-shirt',
            'fas fa-gem' => 'Gemme',
            'fas fa-spa' => 'Spa',
            'fas fa-paint-brush' => 'Pinceau',
            'fas fa-wind' => 'Vent',
            'fas fa-shoe-prints' => 'Chaussures',
            'fas fa-ring' => 'Bague',
            'fas fa-laptop' => 'Laptop',
            'fas fa-home' => 'Maison',
            'fas fa-dumbbell' => 'Haltère',
            'fas fa-book' => 'Livre',
            'fas fa-utensils' => 'Couverts',
            'fas fa-heart' => 'Cœur',
            'fas fa-baby' => 'Bébé',
            'fas fa-box' => 'Boîte',
            'fas fa-star' => 'Étoile',
            'fas fa-crown' => 'Couronne',
            'fas fa-gift' => 'Cadeau',
        ];

        $couleurs = [
            'primary' => 'Bleu',
            'success' => 'Vert',
            'info' => 'Cyan',
            'warning' => 'Orange',
            'danger' => 'Rouge',
            'secondary' => 'Gris',
            'dark' => 'Noir',
            'light' => 'Blanc',
        ];

        $user = auth()->user();
        // Seul le super admin peut choisir la boutique
        $boutiques = Boutique::where('actif', true)
            ->when(!$user->isSuperAdmin(), fn($q) => $q->where('id', $user->boutique_id))
            ->orderBy('nom')->get();

        return view('categories.edit', compact('category', 'icones', 'couleurs', 'boutiques', 'user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Category $category)
    {
        $this->autoriser('update');
        $this->authorizeBoutique($category);

        $user = $request->user();

        // SÉCURITÉ : seul le super admin peut changer la boutique ; les autres utilisent toujours la leur
        $boutiqueId = !$user->isSuperAdmin()
            ? $user->boutique_id
            : $request->input('boutique_id', $category->boutique_id);

        if (!$boutiqueId) {
            return back()
                ->withInput()
                ->withErrors(['boutique_id' => 'Veuillez sélectionner une boutique pour cette catégorie.']);
        }

        $request->validate([
            'nom' => [
                'required',
                'string',
                'max:255',
                Rule::unique('categories')
                    ->where(fn($query) => $query->where('boutique_id', $boutiqueId))
                    ->ignore($category->id),
            ],
            // Utilisés comme classes CSS : caractères restreints
            'icone' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9 \-]+$/i'],
            'couleur' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9\-]+$/i'],
            'description' => 'nullable|string',
            'active' => 'boolean',
            'boutique_id' => [
                'nullable',
                'exists:boutiques,id',
            ],
        ]);

        $category->update([
            'nom' => $request->nom,
            'icone' => $request->icone,
            'couleur' => $request->couleur,
            'description' => $request->description,
            'active' => $request->boolean('active'),
            'boutique_id' => $boutiqueId,
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Catégorie mise à jour avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category)
    {
        $this->autoriser('delete');
        $this->authorizeBoutique($category);

        if ($category->produits()->count() > 0) {
            return back()->with('error', 'Impossible de supprimer cette catégorie car elle contient des produits.');
        }

        $category->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Catégorie supprimée avec succès !');
    }

    /**
     * Toggle active status
     */
    public function toggle(Category $category)
    {
        $this->autoriser('update');
        $this->authorizeBoutique($category);

        $category->update(['active' => !$category->active]);

        $status = $category->active ? 'activée' : 'désactivée';

        return back()->with('success', "Catégorie {$status} avec succès !");
    }

    /**
     * Vérifie que l'utilisateur a accès à la boutique liée.
     */
    protected function authorizeBoutique(Category $category): void
    {
        $user = auth()->user();

        // Seul le super admin accède aux catégories de toutes les boutiques.
        // Comparaison en entiers (les ID peuvent être des chaînes selon le driver / la session)
        if (!$user->isSuperAdmin() && (int) $user->boutique_id !== (int) $category->boutique_id) {
            abort(403);
        }
    }

    /**
     * Vérifier la permission de l'utilisateur sur le module catégories
     * (le super admin et les propriétaires ont toutes les permissions via isAdmin())
     */
    protected function autoriser(string $action): void
    {
        $user = auth()->user();

        if ($action === 'read' && $user->canAccessSidebarItem('categories')) {
            return;
        }

        if (!$user->canAccess('categories', $action)) {
            abort(403, 'Vous n\'avez pas la permission d\'effectuer cette action sur les catégories.');
        }
    }
}
