<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Caisse;
use App\Models\Vente;
use App\Models\PaiementVente;
use Illuminate\Support\Facades\DB;

class CaisseController extends Controller
{
    /**
     * Afficher l'état de la caisse
     */
    public function index()
    {
        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Déterminer la boutique ID (propriétaires et employés voient leur boutique)
        $activeBoutiqueId = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;

        // Récupérer la caisse du jour
        $caisse = Caisse::where('boutique_id', $activeBoutiqueId)
            ->where('date', date('Y-m-d'))
            ->first();

        // Statistiques des ventes du jour
        $ventesQuery = Vente::where('boutique_id', $activeBoutiqueId)
            ->whereDate('created_at', date('Y-m-d'));

        $paiementsQuery = PaiementVente::whereHas('vente', function ($query) use ($activeBoutiqueId) {
            $query->where('boutique_id', $activeBoutiqueId)
                ->whereDate('created_at', date('Y-m-d'));
        });

        $stats = [
            'total_ventes' => (clone $ventesQuery)->count(),
            'chiffre_affaires' => (clone $ventesQuery)->sum('total_final'),
            'ventes_especes' => (clone $paiementsQuery)->where('mode_paiement', 'especes')->sum('montant'),
            'ventes_mobile' => (clone $paiementsQuery)->where('mode_paiement', 'mobile_money')->sum('montant'),
            'ventes_carte' => (clone $paiementsQuery)->where('mode_paiement', 'carte')->sum('montant'),
        ];

        return view('caisse.index', compact('caisse', 'stats'));
    }

    /**
     * Ouvrir la caisse - DÉSACTIVÉ
     */
    public function ouvrir(Request $request)
    {
        // Fonctionnalité désactivée
        return back()->with('error', 'La gestion de caisse est désactivée.');

        $request->validate([
            'solde_ouverture' => 'required|numeric|min:0'
        ]);

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Vérifier si la caisse est déjà ouverte
        $activeBoutiqueId = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;
        $caisseExistante = Caisse::where('boutique_id', $activeBoutiqueId)
            ->where('date', date('Y-m-d'))
            ->whereNull('solde_fermeture')
            ->first();

        if ($caisseExistante) {
            return back()->with('error', 'La caisse est déjà ouverte pour aujourd\'hui.');
        }

        // Créer l'ouverture de caisse
        Caisse::create([
            'boutique_id' => ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId,
            'user_id' => $user->id,
            'solde_ouverture' => $request->solde_ouverture,
            'date' => date('Y-m-d'),
        ]);

        return redirect()->route('caisse.index')
            ->with('success', 'Caisse ouverte avec succès !');
    }

    /**
     * Fermer la caisse
     */
    public function fermer(Request $request)
    {
        // Fonctionnalité désactivée
        return back()->with('error', 'La gestion de caisse est désactivée.');

        $request->validate([
            'solde_fermeture' => 'required|numeric|min:0'
        ]);

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Récupérer la caisse du jour
        $activeBoutiqueId = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;
        $caisse = Caisse::where('boutique_id', $activeBoutiqueId)
            ->where('date', date('Y-m-d'))
            ->whereNull('solde_fermeture')
            ->first();

        if (!$caisse) {
            return back()->with('error', 'Aucune caisse ouverte trouvée pour aujourd\'hui.');
        }

        // Calculer le solde théorique
        $ventes = PaiementVente::where('mode_paiement', 'especes')
            ->whereHas('vente', function ($query) use ($caisse) {
                $query->where('boutique_id', $caisse->boutique_id)
                    ->whereDate('created_at', date('Y-m-d'));
            })
            ->sum('montant');

        $soldeTheorique = $caisse->solde_ouverture + $ventes;
        $ecart = $request->solde_fermeture - $soldeTheorique;

        // Fermer la caisse
        $caisse->update([
            'solde_fermeture' => $request->solde_fermeture,
            'statut' => 'fermee',
        ]);

        return redirect()->route('caisse.index')
            ->with('success', 'Caisse fermée avec succès !')
            ->with('info', $ecart != 0 ? "Écart détecté : {$ecart} FCFA" : 'Aucun écart détecté.');
    }

    /**
     * Rouvrir la caisse
     */
    public function rouvrir(Request $request)
    {
        // Fonctionnalité désactivée
        return back()->with('error', 'La gestion de caisse est désactivée.');

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        // Récupérer la caisse fermée du jour
        $activeBoutiqueId = ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId;
        $caisse = Caisse::where('boutique_id', $activeBoutiqueId)
            ->where('date', date('Y-m-d'))
            ->where('statut', 'fermee')
            ->first();

        if (!$caisse) {
            return back()->with('error', 'Aucune caisse fermée trouvée pour aujourd\'hui.');
        }

        // Vérifier si la caisse peut être rouverte
        if (!$caisse->canBeReopened()) {
            return back()->with('error', 'Cette caisse ne peut pas être rouverte.');
        }

        // Rouvrir la caisse
        $caisse->update([
            'solde_fermeture' => null,
            'statut' => 'ouverte',
        ]);

        return redirect()->route('caisse.index')
            ->with('success', 'Caisse rouverte avec succès !');
    }

    /**
     * Historique des caisses
     */
    public function historique(Request $request)
    {
        // La vue caisse.historique n'existe pas : éviter une erreur 500
        if (!view()->exists('caisse.historique')) {
            return redirect()->route('caisse.index')
                ->with('info', 'L\'historique des caisses n\'est pas disponible.');
        }

        $user = auth()->user();
        $boutiqueId = session('boutique_active');

        $query = Caisse::with(['user', 'boutique'])
            ->where('boutique_id', ($user->isEmploye() || $user->isOwner()) ? $user->boutique_id : $boutiqueId);

        // Filtres
        if ($request->filled('date_debut')) {
            $query->whereDate('date', '>=', $request->date_debut);
        }
        if ($request->filled('date_fin')) {
            $query->whereDate('date', '<=', $request->date_fin);
        }

        $caisses = $query->orderBy('date', 'desc')->paginate(20);

        return view('caisse.historique', compact('caisses'));
    }
}
