<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Depense;
use App\Models\Boutique;
use Illuminate\Support\Facades\DB;

class DepenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->autoriser('read');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        $baseQuery = Depense::with(['boutique', 'user']);

        // Filtrer par boutique
        // Les propriétaires et employés ne voient que les dépenses de leur boutique
        if ($user->isEmploye() || $user->isOwner()) {
            $baseQuery->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $baseQuery->where('boutique_id', $boutiqueId);
        }

        // Filtres
        if ($request->filled('search')) {
            $search = $request->search;
            $baseQuery->where(function($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                  ->orWhere('categorie', 'like', "%{$search}%");
            });
        }

        if ($request->filled('categorie')) {
            $baseQuery->where('categorie', $request->categorie);
        }

        if ($request->filled('date_debut')) {
            $baseQuery->whereDate('date_depense', '>=', $request->date_debut);
        }

        if ($request->filled('date_fin')) {
            $baseQuery->whereDate('date_depense', '<=', $request->date_fin);
        }

        if ($request->filled('montant_min')) {
            $baseQuery->where('montant', '>=', $request->montant_min);
        }

        if ($request->filled('montant_max')) {
            $baseQuery->where('montant', '<=', $request->montant_max);
        }

        $depenses = (clone $baseQuery)->orderBy('date_depense', 'desc')->paginate(20);

        // Statistiques
        $statsQuery = clone $baseQuery;
        $totalDepenses = (clone $statsQuery)->count();
        $montantTotal = (clone $statsQuery)->sum('montant');
        // Mois en cours de l'année en cours (sans whereYear, le même mois des années précédentes était inclus)
        $moyenneMensuelle = (clone $statsQuery)->whereMonth('date_depense', now()->month)
            ->whereYear('date_depense', now()->year)
            ->sum('montant');
        $stats = [
            'total_depenses' => $totalDepenses,
            'montant_total' => $montantTotal,
            'moyenne_mensuelle' => $moyenneMensuelle,
            'categorie_principale' => (clone $statsQuery)->select('categorie', DB::raw('SUM(montant) as total'))
                ->groupBy('categorie')
                ->orderBy('total', 'desc')
                ->first()
        ];

        // Catégories pour le filtre
        $categories = Depense::select('categorie')
            ->when($user->isEmploye() || $user->isOwner(), function($q) use ($user) {
                $q->where('boutique_id', $user->boutique_id);
            })
            ->when($boutiqueId, function($q) use ($boutiqueId) {
                $q->where('boutique_id', $boutiqueId);
            })
            ->distinct()
            ->orderBy('categorie')
            ->pluck('categorie');

        return view('depenses.index', compact('depenses', 'stats', 'categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriser('create');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Récupérer les boutiques disponibles
        // Seul le super admin peut choisir une autre boutique que la sienne
        if (!$user->isSuperAdmin()) {
            $boutiques = collect([$user->boutique]);
        } else {
            $boutiques = Boutique::where('actif', true)->get();
        }

        return view('depenses.create', compact('boutiques'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->autoriser('create');

        // SÉCURITÉ : seul le super admin peut choisir la boutique ; les autres utilisent toujours la leur
        if (!auth()->user()->isSuperAdmin()) {
            $request->merge(['boutique_id' => auth()->user()->boutique_id]);
        }

        $request->validate([
            'description' => 'required|string|max:255',
            'categorie' => 'required|string|max:100',
            'montant' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'boutique_id' => 'required|exists:boutiques,id',
            'justificatif' => 'nullable|string|max:500'
        ]);

        $user = auth()->user();
        // Seul le super admin choisit la boutique ; les autres utilisent toujours la leur
        $boutiqueId = !$user->isSuperAdmin() ? $user->boutique_id : $request->boutique_id;

        // Vérifier l'accès à la boutique
        if (!$user->isSuperAdmin() && $boutiqueId != $user->boutique_id) {
            return back()->with('error', 'Vous ne pouvez pas enregistrer de dépense pour cette boutique.');
        }

        Depense::create([
            'description' => $request->description,
            'categorie' => $request->categorie,
            'montant' => $request->montant,
            'date_depense' => $request->date,
            'boutique_id' => $boutiqueId,
            'user_id' => $user->id,
            'notes' => $request->justificatif,
        ]);

        return redirect()->route('depenses.index')
            ->with('success', 'Dépense enregistrée avec succès !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Depense $depense)
    {
        $this->autoriser('read');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Vérifier l'accès à la dépense
        if (($user->isEmploye() || $user->isOwner()) && $depense->boutique_id != $user->boutique_id) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }
        if ($user->isAdmin() && $depense->boutique_id != $boutiqueId) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }

        return view('depenses.show', compact('depense'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Depense $depense)
    {
        $this->autoriser('update');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Vérifier l'accès à la dépense
        if (($user->isEmploye() || $user->isOwner()) && $depense->boutique_id != $user->boutique_id) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }
        if ($user->isAdmin() && $depense->boutique_id != $boutiqueId) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }

        // Récupérer les boutiques disponibles
        // Seul le super admin peut choisir une autre boutique que la sienne
        if (!$user->isSuperAdmin()) {
            $boutiques = collect([$user->boutique]);
        } else {
            $boutiques = Boutique::where('actif', true)->get();
        }

        return view('depenses.edit', compact('depense', 'boutiques'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Depense $depense)
    {
        $this->autoriser('update');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // SÉCURITÉ : seul le super admin peut changer la boutique ; les autres utilisent toujours la leur
        if (!$user->isSuperAdmin()) {
            $request->merge(['boutique_id' => $user->boutique_id]);
        }

        // Vérifier l'accès à la dépense
        if (($user->isEmploye() || $user->isOwner()) && $depense->boutique_id != $user->boutique_id) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }
        if ($user->isAdmin() && $depense->boutique_id != $boutiqueId) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }

        $request->validate([
            'description' => 'required|string|max:255',
            'categorie' => 'required|string|max:100',
            'montant' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'boutique_id' => 'required|exists:boutiques,id',
            'justificatif' => 'nullable|string|max:500'
        ]);

        // Seul le super admin choisit la boutique ; les autres utilisent toujours la leur
        $newBoutiqueId = !$user->isSuperAdmin() ? $user->boutique_id : $request->boutique_id;

        // Vérifier l'accès à la nouvelle boutique
        if (!$user->isSuperAdmin() && $newBoutiqueId != $user->boutique_id) {
            return back()->with('error', 'Vous ne pouvez pas modifier la boutique de cette dépense.');
        }

        $depense->update([
            'description' => $request->description,
            'categorie' => $request->categorie,
            'montant' => $request->montant,
            'date_depense' => $request->date,
            'boutique_id' => $newBoutiqueId,
            'notes' => $request->justificatif,
        ]);

        return redirect()->route('depenses.index')
            ->with('success', 'Dépense modifiée avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Depense $depense)
    {
        $this->autoriser('delete');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Vérifier l'accès à la dépense
        if (($user->isEmploye() || $user->isOwner()) && $depense->boutique_id != $user->boutique_id) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }
        if ($user->isAdmin() && $depense->boutique_id != $boutiqueId) {
            abort(403, 'Accès non autorisé à cette dépense.');
        }

        $depense->delete();

        return redirect()->route('depenses.index')
            ->with('success', 'Dépense supprimée avec succès !');
    }

    /**
     * Statistiques des dépenses
     */
    public function statistiques(Request $request)
    {
        $this->autoriser('read');

        // La vue depenses.statistiques n'existe pas : éviter une erreur 500
        if (!view()->exists('depenses.statistiques')) {
            return redirect()->route('depenses.index');
        }

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        $query = Depense::query();

        // Filtrer par boutique
        // Les propriétaires et employés ne voient que les dépenses de leur boutique
        if ($user->isEmploye() || $user->isOwner()) {
            $query->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $query->where('boutique_id', $boutiqueId);
        }

        // Période par défaut : dernier mois
        // Convertir en Carbon (les valeurs reçues sont des chaînes : diffInDays() échouerait)
        try {
            $dateDebut = $request->filled('date_debut')
                ? \Carbon\Carbon::parse($request->get('date_debut'))->startOfDay()
                : now()->subMonth()->startOfMonth();
            $dateFin = $request->filled('date_fin')
                ? \Carbon\Carbon::parse($request->get('date_fin'))->endOfDay()
                : now()->endOfMonth();
        } catch (\Exception $e) {
            $dateDebut = now()->subMonth()->startOfMonth();
            $dateFin = now()->endOfMonth();
        }

        $query->whereBetween('date_depense', [$dateDebut, $dateFin]);

        // Statistiques générales
        $statsQuery = clone $query;
        $totalDepenses = (clone $statsQuery)->count();
        $montantTotal = (clone $statsQuery)->sum('montant');
        $stats = [
            'total_depenses' => $totalDepenses,
            'montant_total' => $montantTotal,
            'moyenne_journaliere' => $montantTotal / max(1, $dateDebut->diffInDays($dateFin)),
            'depense_max' => (clone $statsQuery)->max('montant'),
            'depense_min' => (clone $statsQuery)->min('montant')
        ];

        // Dépenses par catégorie
        $depensesParCategorie = (clone $query)->select('categorie', DB::raw('SUM(montant) as total'), DB::raw('COUNT(*) as nombre'))
            ->groupBy('categorie')
            ->orderBy('total', 'desc')
            ->get();

        // Dépenses par jour
        $depensesParJour = (clone $query)->select(DB::raw('DATE(date_depense) as jour'), DB::raw('SUM(montant) as total'))
            ->groupBy('jour')
            ->orderBy('jour')
            ->get();

        // Dépenses par boutique (pour le super admin uniquement)
        $depensesParBoutique = null;
        if ($user->isSuperAdmin()) {
            $depensesParBoutique = Depense::select('boutiques.nom', DB::raw('SUM(depenses.montant) as total'))
                ->join('boutiques', 'depenses.boutique_id', '=', 'boutiques.id')
                ->whereBetween('depenses.date_depense', [$dateDebut, $dateFin])
                ->groupBy('boutiques.id', 'boutiques.nom')
                ->orderBy('total', 'desc')
                ->get();
        }

        return view('depenses.statistiques', compact('stats', 'depensesParCategorie', 'depensesParJour', 'depensesParBoutique', 'dateDebut', 'dateFin'));
    }

    /**
     * Vérifier la permission de l'utilisateur sur le module dépenses
     * (le super admin et les propriétaires ont toutes les permissions via isAdmin())
     */
    protected function autoriser(string $action): void
    {
        $user = auth()->user();

        if ($action === 'read' && $user->canAccessSidebarItem('depenses')) {
            return;
        }

        if (!$user->canAccess('depenses', $action)) {
            abort(403, 'Vous n\'avez pas la permission d\'effectuer cette action sur les dépenses.');
        }
    }
}
