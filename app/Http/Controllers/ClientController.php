<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->autoriser();

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        $query = Client::query();

        // Filtrer par boutique
        // Les propriétaires et employés ne voient que les clients de leur boutique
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

        $clients = $query->orderBy('prenom')->orderBy('nom')->paginate(20);

        // Statistiques (filtrées par boutique)
        $statsQuery = Client::query();
        if ($user->isEmploye() || $user->isOwner()) {
            $statsQuery->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $statsQuery->where('boutique_id', $boutiqueId);
        }

        $stats = [
            'total_clients' => (clone $statsQuery)->count(),
            'clients_actifs' => (clone $statsQuery)->where('actif', true)->count(),
            'clients_inactifs' => (clone $statsQuery)->where('actif', false)->count(),
        ];

        return view('clients.index', compact('clients', 'stats'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $this->autoriser();

        return view('clients.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->autoriser();

        $request->validate([
            'nom' => 'nullable|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'nullable|email|unique:clients,email',
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'ville' => 'nullable|string|max:100',
            'code_postal' => 'nullable|string|max:10',
            'pays' => 'nullable|string|max:100',
            'date_naissance' => 'nullable|date',
            'sexe' => 'nullable|in:M,F',
            'notes' => 'nullable|string',
        ]);

        Client::create($request->only([
            'nom', 'prenom', 'email', 'telephone', 'adresse', 'ville',
            'code_postal', 'pays', 'date_naissance', 'sexe', 'notes'
        ]));

        return redirect()->route('clients.index')
            ->with('success', 'Client créé avec succès !');
    }

    /**
     * Display the specified resource.
     */
    public function show(Client $client)
    {
        $this->autoriser($client);

        // Optimisation : Charger uniquement les ventes récentes avec eager loading
        $client->load(['ventes' => function($query) {
            $query->with(['venteDetails.produit', 'boutique'])->latest()->limit(10);
        }]);

        // Optimisation : Calculer les statistiques en une seule requête
        $statsData = $client->ventes()
            ->selectRaw('
                COUNT(*) as total_ventes,
                COALESCE(SUM(total_final), 0) as chiffre_affaires
            ')
            ->first();

        $stats = [
            'total_ventes' => $statsData->total_ventes ?? 0,
            'chiffre_affaires' => $statsData->chiffre_affaires ?? 0,
            'derniere_vente' => $client->ventes()->latest()->first(),
        ];

        return view('clients.show', compact('client', 'stats'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Client $client)
    {
        $this->autoriser($client);

        return view('clients.edit', compact('client'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Client $client)
    {
        $this->autoriser($client);

        $request->validate([
            'nom' => 'nullable|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'nullable|email|unique:clients,email,' . $client->id,
            'telephone' => 'nullable|string|max:20',
            'adresse' => 'nullable|string|max:255',
            'ville' => 'nullable|string|max:100',
            'code_postal' => 'nullable|string|max:10',
            'pays' => 'nullable|string|max:100',
            'date_naissance' => 'nullable|date',
            'sexe' => 'nullable|in:M,F',
            'notes' => 'nullable|string',
            'actif' => 'boolean',
        ]);

        $data = $request->only([
            'nom', 'prenom', 'email', 'telephone', 'adresse', 'ville',
            'code_postal', 'pays', 'date_naissance', 'sexe', 'notes',
        ]);
        // Une case décochée n'est pas envoyée : sans cette ligne, impossible de désactiver un client
        $data['actif'] = $request->boolean('actif');

        $client->update($data);

        return redirect()->route('clients.index')
            ->with('success', 'Client modifié avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Client $client)
    {
        $this->autoriser($client);

        // Vérifier si le client a des ventes
        if ($client->ventes()->count() > 0) {
            return back()->with('error', 'Impossible de supprimer ce client car il a des ventes associées.');
        }

        $client->delete();

        return redirect()->route('clients.index')
            ->with('success', 'Client supprimé avec succès !');
    }

    /**
     * Toggle le statut actif/inactif
     */
    public function toggle(Client $client)
    {
        $this->autoriser($client);

        $client->update(['actif' => !$client->actif]);

        $status = $client->actif ? 'activé' : 'désactivé';
        return back()->with('success', "Client {$status} avec succès !");
    }

    /**
     * Vérifier l'accès au module clients et, le cas échéant, que le client
     * appartient à la boutique de l'utilisateur (sauf super admin)
     */
    protected function autoriser(?Client $client = null): void
    {
        $user = auth()->user();

        // Pas de permissions de module "clients" : on s'appuie sur la permission d'onglet
        if (!$user->canAccessSidebarItem('clients')) {
            abort(403, 'Vous n\'avez pas accès aux clients.');
        }

        if ($client && !$user->isSuperAdmin() && (int) $client->boutique_id !== (int) $user->boutique_id) {
            abort(403, 'Accès non autorisé à ce client.');
        }
    }
}
