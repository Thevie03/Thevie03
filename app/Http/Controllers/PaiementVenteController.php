<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Vente;
use App\Models\PaiementVente;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaiementVenteController extends Controller
{
    /**
     * Store a newly created paiement.
     */
    public function store(Request $request, Vente $vente)
    {
        $request->validate([
            'montant' => 'required|numeric|min:0.01',
            'mode_paiement' => 'required|in:especes,mobile_money,carte',
            'notes' => 'nullable|string|max:500'
        ]);

        DB::beginTransaction();
        try {
            // Verrouiller la vente pour éviter deux paiements concurrents dépassant le solde
            $vente = Vente::withoutGlobalScope('tenant')->lockForUpdate()->findOrFail($vente->id);

            // Vérifier que le montant n'excède pas le solde restant
            $soldeRestant = $vente->getSoldeRestant();

            if ($request->montant > $soldeRestant) {
                DB::rollBack();
                return back()->with('error', 'Le montant du paiement partiel ne peut pas dépasser le solde restant de ' . \App\Support\Montant::format($soldeRestant) . ' FCFA')->withInput();
            }

            // Créer le paiement
            $paiement = PaiementVente::create([
                'vente_id' => $vente->id,
                'montant' => $request->montant,
                'mode_paiement' => $request->mode_paiement,
                'notes' => $request->notes,
                'user_id' => auth()->id(),
            ]);

            // Mettre à jour le solde de la vente
            $montantTotalPaye = $vente->getMontantTotalPaye();
            $nouveauSolde = $vente->total_final - $montantTotalPaye;

            // Déterminer le statut
            $statut = 'complet';
            if ($nouveauSolde > 0) {
                $statut = 'partiel';
            }

            $vente->update([
                'montant_paye' => $montantTotalPaye,
                'solde_restant' => $nouveauSolde,
                'statut_paiement' => $statut
            ]);

            DB::commit();

            return redirect()->route('ventes.show', $vente)
                ->with('success', 'Paiement enregistré avec succès ! Solde restant : ' . \App\Support\Montant::format($nouveauSolde) . ' FCFA');

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Erreur lors de l\'enregistrement d\'un paiement', ['vente_id' => $vente->id, 'exception' => $e]);
            return back()->with('error', 'Erreur lors de l\'enregistrement du paiement.' . (config('app.debug') ? ' ' . $e->getMessage() : ''))->withInput();
        }
    }

    /**
     * Remove the specified paiement.
     */
    public function destroy(PaiementVente $paiementVente)
    {
        $user = auth()->user();
        $vente = Vente::withoutGlobalScope('tenant')->find($paiementVente->vente_id);

        // SÉCURITÉ : le paiement doit appartenir à une vente de la boutique de l'utilisateur (sauf super admin)
        if (!$vente || (!$user->isSuperAdmin() && (int) $vente->boutique_id !== (int) $user->boutique_id)) {
            abort(404);
        }

        // SÉCURITÉ : seuls le super admin et le propriétaire de la boutique peuvent supprimer un paiement
        if (!$user->isSuperAdmin() && !$user->isOwner()) {
            abort(403, 'Accès non autorisé. Seuls les propriétaires de boutique peuvent supprimer un paiement.');
        }

        DB::beginTransaction();
        try {
            // Verrouiller la vente pendant le recalcul des soldes
            $vente = Vente::withoutGlobalScope('tenant')->lockForUpdate()->findOrFail($vente->id);

            // Supprimer le paiement
            $paiementVente->delete();

            // Recalculer les soldes
            $montantTotalPaye = $vente->getMontantTotalPaye();
            $nouveauSolde = $vente->total_final - $montantTotalPaye;

            // Déterminer le statut (impayé si plus aucun paiement, sinon partiel ou complet)
            $statut = 'complet';
            if ($montantTotalPaye <= 0) {
                $statut = 'impaye';
            } elseif ($nouveauSolde > 0) {
                $statut = 'partiel';
            }

            $vente->update([
                'montant_paye' => $montantTotalPaye,
                'solde_restant' => $nouveauSolde,
                'statut_paiement' => $statut
            ]);

            DB::commit();

            return redirect()->route('ventes.show', $vente)
                ->with('success', 'Paiement supprimé avec succès !');

        } catch (\Exception $e) {
            DB::rollback();
            Log::error('Erreur lors de la suppression d\'un paiement', ['paiement_id' => $paiementVente->id, 'exception' => $e]);
            return back()->with('error', 'Erreur lors de la suppression du paiement.' . (config('app.debug') ? ' ' . $e->getMessage() : ''));
        }
    }
}
