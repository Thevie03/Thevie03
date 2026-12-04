<?php

namespace App\Http\Controllers;

use App\Models\Vente;
use App\Models\Facture;
use App\Models\Boutique;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;

class FactureController extends Controller
{
    /**
     * Afficher la liste des ventes avec recherche et statistiques
     */
    public function index(Request $request)
    {
        $boutiqueActive = session('boutique_active');
        $user = auth()->user();

        // Construire la requête sur les ventes
        $query = Vente::with(['user', 'boutique', 'venteDetails.produit', 'client', 'facture']);

        // Filtrage par boutique
        // Les propriétaires et employés ne voient que les ventes de leur boutique
        if ($user->isEmploye() || $user->isOwner()) {
            $query->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueActive) {
            $query->where('boutique_id', $boutiqueActive);
        }

        // Filtres de recherche par dates (obligatoires pour les stats)
        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        } else {
            // Par défaut, dernier mois
            $query->whereDate('created_at', '>=', now()->subMonth());
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        // Filtres de recherche supplémentaires
        if ($request->filled('numero_vente')) {
            $query->where('numero_vente', 'like', '%' . $request->numero_vente . '%');
        }

        if ($request->filled('client')) {
            $query->whereHas('client', function($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->client . '%')
                  ->orWhere('prenom', 'like', '%' . $request->client . '%');
            });
        }

        if ($request->filled('boutique_id')) {
            $query->where('boutique_id', $request->boutique_id);
        }

        if ($request->filled('mode_paiement')) {
            $query->where('mode_paiement', $request->mode_paiement);
        }

        if ($request->filled('statut_paiement')) {
            $query->where('statut_paiement', $request->statut_paiement);
        }

        // Tri par défaut
        $query->orderBy('created_at', 'desc');

        $ventes = $query->paginate(20);

        // Statistiques
        $stats = $this->getStatistiques($request, $user, $boutiqueActive);

        // Boutiques pour le filtre (admin seulement)
        $boutiques = $user->isAdmin() ? Boutique::where('actif', true)->get() : collect();

        return view('factures.index', compact('ventes', 'stats', 'boutiques'));
    }

    /**
     * Afficher les détails d'une facture
     */
    public function show(Facture $facture)
    {
        $this->verifierAccesFacture($facture);

        $facture->loadMissing(['vente.user', 'vente.boutique', 'vente.details.produit']);

        return view('factures.show', compact('facture'));
    }

    /**
     * Générer et télécharger une facture PDF
     */
    public function telecharger(Facture $facture)
    {
        $this->verifierAccesFacture($facture);

        $facture->loadMissing(['vente.user', 'vente.boutique:id,nom,theme_color,logo,adresse,telephone,email', 'vente.details.produit', 'vente.paiements']);

        // Récupérer la boutique et son thème
        $boutique = $facture->vente->boutique;
        // S'assurer que theme_color est chargé
        if ($boutique && !isset($boutique->theme_color)) {
            $boutique = Boutique::select('id', 'nom', 'theme_color', 'logo', 'adresse', 'telephone', 'email')->find($boutique->id);
        }
        $themeColor = $boutique ? ($boutique->theme_color ?? '#475569') : '#475569';

        $pdf = Pdf::loadView('factures.pdf', compact('facture', 'boutique', 'themeColor'))
            ->setPaper('a4', 'portrait')
            ->setOptions(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true]);

        $filename = 'Facture_' . $facture->numero_facture . '_' . date('Y-m-d') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Afficher une facture dans le navigateur
     */
    public function afficher(Facture $facture)
    {
        $this->verifierAccesFacture($facture);

        $facture->loadMissing(['vente.user', 'vente.boutique:id,nom,theme_color,logo,adresse,telephone,email', 'vente.details.produit', 'vente.paiements']);

        // Ajouter le logo de la boutique
        $logo = $facture->vente->boutique->logo ?? null;
        
        // Récupérer la boutique et son thème
        $boutique = $facture->vente->boutique;
        // S'assurer que theme_color est chargé
        if ($boutique && !isset($boutique->theme_color)) {
            $boutique = Boutique::select('id', 'nom', 'theme_color', 'logo', 'adresse', 'telephone', 'email')->find($boutique->id);
        }
        $themeColor = $boutique ? ($boutique->theme_color ?? '#475569') : '#475569';

        return view('factures.pdf', compact('facture', 'logo', 'boutique', 'themeColor'));
    }

    /**
     * Générer le prochain numéro de facture
     */
    public function genererNumeroFacture($boutiqueId = null)
    {
        $prefixe = 'FAC';
        $annee = date('Y');
        $mois = date('m');

        // Compter les factures de ce mois
        $query = Vente::whereYear('created_at', $annee)
                     ->whereMonth('created_at', $mois);

        if ($boutiqueId) {
            $query->where('boutique_id', $boutiqueId);
        }

        $nombre = $query->count() + 1;

        return $prefixe . $annee . $mois . str_pad($nombre, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Obtenir les statistiques des ventes
     */
    private function getStatistiques($request, $user, $boutiqueActive)
    {
        $query = Vente::query();

        // Filtrage par boutique
        if ($user->isEmploye()) {
            $query->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueActive) {
            $query->where('boutique_id', $boutiqueActive);
        }

        // Filtres de date
        if ($request->filled('date_debut')) {
            $query->whereDate('created_at', '>=', $request->date_debut);
        } else {
            $query->whereDate('created_at', '>=', now()->subMonth());
        }

        if ($request->filled('date_fin')) {
            $query->whereDate('created_at', '<=', $request->date_fin);
        }

        // Appliquer les mêmes filtres que pour la liste
        if ($request->filled('numero_vente')) {
            $query->where('numero_vente', 'like', '%' . $request->numero_vente . '%');
        }

        if ($request->filled('client')) {
            $query->whereHas('client', function($q) use ($request) {
                $q->where('nom', 'like', '%' . $request->client . '%')
                  ->orWhere('prenom', 'like', '%' . $request->client . '%');
            });
        }

        if ($request->filled('boutique_id')) {
            $query->where('boutique_id', $request->boutique_id);
        }

        if ($request->filled('mode_paiement')) {
            $query->where('mode_paiement', $request->mode_paiement);
        }

        if ($request->filled('statut_paiement')) {
            $query->where('statut_paiement', $request->statut_paiement);
        }

        // Optimisation : Calculer toutes les statistiques en une seule requête au lieu de charger toutes les ventes
        $statsData = (clone $query)
            ->selectRaw('
                COUNT(*) as total_ventes,
                COALESCE(SUM(total_final), 0) as chiffre_affaires,
                COALESCE(SUM(CASE WHEN mode_paiement = "especes" THEN total_final ELSE 0 END), 0) as especes,
                COALESCE(SUM(CASE WHEN mode_paiement = "mobile_money" THEN total_final ELSE 0 END), 0) as mobile_money,
                COALESCE(SUM(CASE WHEN mode_paiement = "carte" THEN total_final ELSE 0 END), 0) as carte,
                COALESCE(SUM(CASE WHEN statut_paiement = "complet" THEN total_final ELSE 0 END), 0) as soldes,
                COALESCE(SUM(CASE WHEN statut_paiement = "partiel" THEN total_final ELSE 0 END), 0) as partiels,
                COALESCE(SUM(CASE WHEN statut_paiement = "impaye" THEN total_final ELSE 0 END), 0) as impayes
            ')
            ->first();

        // Calculer le nombre de produits vendus (optimisé avec une sous-requête)
        $produitsVendus = DB::table('vente_details')
            ->join('ventes', 'vente_details.vente_id', '=', 'ventes.id')
            ->when($user->isEmploye(), function($q) use ($user) {
                $q->where('ventes.boutique_id', $user->boutique_id);
            })
            ->when($boutiqueActive && !$user->isEmploye(), function($q) use ($boutiqueActive) {
                $q->where('ventes.boutique_id', $boutiqueActive);
            })
            ->when($request->filled('date_debut'), function($q) use ($request) {
                $q->whereDate('ventes.created_at', '>=', $request->date_debut);
            })
            ->when($request->filled('date_fin'), function($q) use ($request) {
                $q->whereDate('ventes.created_at', '<=', $request->date_fin);
            })
            ->sum('vente_details.quantite');

        // Statistiques aujourd'hui (optimisé)
        $queryAujourdhui = Vente::query();
        if ($user->isEmploye()) {
            $queryAujourdhui->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueActive) {
            $queryAujourdhui->where('boutique_id', $boutiqueActive);
        }
        $statsAujourdhui = $queryAujourdhui
            ->whereDate('created_at', today())
            ->selectRaw('
                COUNT(*) as total_ventes_aujourd_hui,
                COALESCE(SUM(total_final), 0) as chiffre_affaires_aujourd_hui
            ')
            ->first();

        $totalVentes = $statsData->total_ventes ?? 0;
        $chiffreAffaires = $statsData->chiffre_affaires ?? 0;
        $moyenneVente = $totalVentes > 0 ? $chiffreAffaires / $totalVentes : 0;
        $totalVentesAujourdhui = $statsAujourdhui->total_ventes_aujourd_hui ?? 0;
        $chiffreAffairesAujourdhui = $statsAujourdhui->chiffre_affaires_aujourd_hui ?? 0;

        $stats = [
            'total_ventes' => $totalVentes,
            'chiffre_affaires' => $chiffreAffaires,
            'moyenne_vente' => $moyenneVente,
            'total_ventes_aujourd_hui' => $totalVentesAujourdhui,
            'chiffre_affaires_aujourd_hui' => $chiffreAffairesAujourdhui,
            'especes' => $statsData->especes ?? 0,
            'mobile_money' => $statsData->mobile_money ?? 0,
            'carte' => $statsData->carte ?? 0,
            'soldes' => $statsData->soldes ?? 0,
            'partiels' => $statsData->partiels ?? 0,
            'impayes' => $statsData->impayes ?? 0,
            'produits_vendus' => $produitsVendus,
        ];

        return $stats;
    }

    /**
     * Afficher le formulaire de modification (Admin seulement)
     */
    public function edit(Facture $facture)
    {
        // Vérifier que seul le super admin ou le propriétaire de la boutique peut modifier une facture
        $user = auth()->user();
        $this->verifierAccesFacture($facture, true);

        $facture->loadMissing(['vente.user', 'vente.boutique', 'vente.details.produit', 'vente.client']);
        
        // Récupérer les clients actifs de la boutique
        $boutiqueId = session('boutique_active') ?? $facture->vente->boutique_id;
        $clientsQuery = \App\Models\Client::where('actif', true);
        if ($user->isEmploye() || $user->isOwner()) {
            $clientsQuery->where('boutique_id', $user->boutique_id);
        } elseif ($boutiqueId) {
            $clientsQuery->where('boutique_id', $boutiqueId);
        }
        $clients = $clientsQuery->orderBy('nom')->get();

        return view('factures.edit', compact('facture', 'clients'));
    }

    /**
     * Mettre à jour une facture (Admin seulement)
     */
    public function update(Request $request, Facture $facture)
    {
        // Vérifier que seul le super admin ou le propriétaire de la boutique peut modifier une facture
        $user = auth()->user();
        $vente = $this->verifierAccesFacture($facture, true);

        $request->validate([
            // SÉCURITÉ : le client doit appartenir à la boutique de la vente
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('boutique_id', $vente->boutique_id)],
            'remise' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'mode_paiement' => 'required|in:especes,mobile_money,carte',
            'statut_paiement' => 'required|in:complet,partiel,impaye',
        ]);

        DB::beginTransaction();
        try {
            // Calculer le nouveau total final si la remise change
            $remise = round($request->remise ?? 0);
            $totalSansRemise = round((float) $vente->details()->sum('sous_total'));

            // La remise ne peut pas dépasser le total de la vente
            if ($remise > $totalSansRemise) {
                DB::rollBack();
                return back()->with('error', 'La remise ne peut pas dépasser le total de la vente (' . number_format($totalSansRemise, 0, ',', ' ') . ' FCFA).')->withInput();
            }

            $nouveauTotalFinal = $totalSansRemise - $remise;

            // Mettre à jour la vente
            $vente->update([
                'client_id' => $request->client_id,
                'remise' => $remise,
                'total' => $totalSansRemise,
                'total_final' => $nouveauTotalFinal,
                'mode_paiement' => $request->mode_paiement,
                'statut_paiement' => $request->statut_paiement,
                'notes' => $request->notes,
            ]);

            // Recalculer le solde restant selon le statut de paiement
            $montantTotalPaye = $vente->paiements()->sum('montant');

            if ($request->statut_paiement === 'complet') {
                $vente->montant_paye = $nouveauTotalFinal;
                $vente->solde_restant = 0;
            } elseif ($request->statut_paiement === 'partiel') {
                // Conserver les paiements existants ou utiliser le montant payé actuel
                $vente->montant_paye = $montantTotalPaye > 0 ? $montantTotalPaye : ($nouveauTotalFinal / 2);
                // Le solde restant ne peut pas être négatif
                $vente->solde_restant = max($nouveauTotalFinal - $vente->montant_paye, 0);
            } else {
                // impaye
                $vente->montant_paye = 0;
                $vente->solde_restant = $nouveauTotalFinal;
            }

            $vente->save();

            DB::commit();

            return redirect()->route('factures.show', $facture)
                ->with('success', 'Facture modifiée avec succès.');
        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Erreur lors de la modification d\'une facture', ['facture_id' => $facture->id, 'exception' => $e]);
            return back()->with('error', 'Erreur lors de la modification de la facture.' . (config('app.debug') ? ' ' . $e->getMessage() : ''))->withInput();
        }
    }

    /**
     * Supprimer une facture (Admin seulement)
     */
    public function destroy(Facture $facture)
    {
        // Vérifier que seul le super admin ou le propriétaire de la boutique peut supprimer une facture
        $user = auth()->user();
        $vente = $this->verifierAccesFacture($facture, true);

        DB::beginTransaction();
        try {
            // Restaurer le stock des produits vendus (comme lors de la suppression d'une vente)
            foreach ($vente->details()->get() as $detail) {
                $produit = Produit::withoutGlobalScope('tenant')->lockForUpdate()->find($detail->produit_id);
                if ($produit) {
                    $produit->increment('quantite_stock', $detail->quantite);

                    $produit->mouvementsStock()->create([
                        'type' => 'ajustement',
                        'quantite' => $detail->quantite,
                        'motif' => 'Restauration stock - Suppression facture ' . $facture->numero_facture . ' (vente #' . $vente->numero_vente . ')',
                        'user_id' => $user->id,
                        'boutique_id' => $vente->boutique_id,
                    ]);
                }
            }

            // Supprimer les paiements
            $vente->paiements()->delete();

            // Supprimer les détails de vente
            $vente->details()->delete();

            // Supprimer la facture (avant la vente, à cause de la clé étrangère)
            $facture->delete();

            // Supprimer la vente
            $vente->delete();

            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Erreur lors de la suppression d\'une facture', ['facture_id' => $facture->id, 'exception' => $e]);
            return redirect()->route('factures.index')
                ->with('error', 'Erreur lors de la suppression de la facture.');
        }

        return redirect()->route('factures.index')
            ->with('success', 'Facture supprimée avec succès.');
    }

    /**
     * SÉCURITÉ : vérifier que la facture appartient à la boutique de l'utilisateur (sauf super admin).
     * Si $gestion est vrai, seuls le super admin et le propriétaire de la boutique sont autorisés.
     * Retourne la vente associée.
     */
    private function verifierAccesFacture(Facture $facture, bool $gestion = false): Vente
    {
        $user = auth()->user();
        $vente = Vente::withoutGlobalScope('tenant')->find($facture->vente_id);

        if (!$vente) {
            abort(404);
        }

        if (!$user->isSuperAdmin()) {
            if (!$user->boutique_id || (int) $vente->boutique_id !== (int) $user->boutique_id) {
                abort(404);
            }

            if ($gestion && !$user->isOwner()) {
                abort(403, 'Accès non autorisé. Seuls les propriétaires de boutique peuvent modifier ou supprimer une facture.');
            }
        }

        $facture->setRelation('vente', $vente);

        return $vente;
    }
}
