<?php

namespace App\Services;

use App\Exceptions\VenteHorsLigneRefusee;
use App\Models\Boutique;
use App\Models\Caisse;
use App\Models\Client;
use App\Models\PaiementVente;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use App\Models\VenteDetail;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Enregistrement d'une vente faite hors connexion puis envoyée au serveur.
 *
 * Règle : une vente hors ligne n'est jamais refusée pour une raison métier (stock, prix,
 * produit ou client désactivé, caisse fermée, ancienneté). Elle est enregistrée, marquée
 * « à vérifier » avec un motif, et le propriétaire de la boutique est notifié.
 * Seuls les cas de sécurité lèvent VenteHorsLigneRefusee.
 */
class VenteHorsLigneService
{
    /**
     * @param array $donnees uuid, numero_provisoire, vendu_le, client_id, remise, notes,
     *                       lignes[{produit_id, nom, prix_unitaire, quantite}], paiements[{mode, montant}]
     */
    public function enregistrer(User $vendeur, array $donnees): Vente
    {
        $existante = $this->venteExistante($vendeur, $donnees['uuid']);
        if ($existante) {
            return $existante;
        }

        $boutiqueId = $vendeur->boutique_id;
        if (!$boutiqueId) {
            throw new VenteHorsLigneRefusee('Aucune boutique associée au vendeur');
        }

        try {
            return DB::transaction(fn () => $this->creerVente($vendeur, (int) $boutiqueId, $donnees));
        } catch (QueryException $e) {
            // Envoi concurrent du même uuid : la contrainte d'unicité a joué, on renvoie la vente déjà créée
            $existante = $this->venteExistante($vendeur, $donnees['uuid']);
            if ($existante) {
                return $existante;
            }
            throw $e;
        }
    }

    /**
     * Idempotence : une vente déjà reçue avec ce uuid est renvoyée telle quelle,
     * uniquement à son propre vendeur.
     */
    private function venteExistante(User $vendeur, string $uuid): ?Vente
    {
        $vente = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $uuid)->first();

        if ($vente && (int) $vente->user_id !== (int) $vendeur->id) {
            throw new VenteHorsLigneRefusee('Vente envoyée par un autre utilisateur que son vendeur');
        }

        return $vente;
    }

    private function creerVente(User $vendeur, int $boutiqueId, array $donnees): Vente
    {
        $venduLe = Carbon::parse($donnees['vendu_le'])->setTimezone(config('app.timezone'));
        if ($venduLe->isFuture()) {
            $venduLe = now();
        }

        // 1. Résoudre les produits (sécurité d'abord : rien n'est écrit si un produit est étranger).
        // Verrous pris par id croissant : deux envois simultanés ne peuvent pas s'interbloquer
        $ids = array_values(array_unique(array_map(fn ($l) => (int) $l['produit_id'], $donnees['lignes'])));
        sort($ids);
        $produitsVerrouilles = [];
        foreach ($ids as $id) {
            $produitsVerrouilles[$id] = Produit::withoutGlobalScopes()->lockForUpdate()->find($id);
        }

        $lignes = [];
        foreach ($donnees['lignes'] as $ligne) {
            $produit = $produitsVerrouilles[(int) $ligne['produit_id']];

            if ($produit && (int) $produit->boutique_id !== $boutiqueId) {
                throw new VenteHorsLigneRefusee('Produit d\'une autre boutique');
            }

            $quantite = (int) $ligne['quantite'];
            $prixUnitaire = (int) $ligne['prix_unitaire'];

            $lignes[] = [
                'produit' => $produit,
                'nom' => $produit ? $produit->nom : $ligne['nom'],
                'quantite' => $quantite,
                'prix_unitaire' => $prixUnitaire,
                'sous_total' => $prixUnitaire * $quantite,
            ];
        }

        // 2. Totaux à partir des prix pratiqués au moment de la vente
        $total = array_sum(array_column($lignes, 'sous_total'));
        $remise = min(max((int) ($donnees['remise'] ?? 0), 0), $total);
        $totalFinal = $total - $remise;

        // 3. Paiements (même logique que VenteController::store, trop-perçu plafonné au total)
        $paiementsSaisis = collect($donnees['paiements'] ?? [])
            ->map(fn ($p) => ['mode' => $p['mode'] ?? null, 'montant' => (int) round((float) ($p['montant'] ?? 0))])
            ->filter(fn ($p) => $p['mode'] !== null && $p['montant'] > 0)
            ->values();

        $modeParDefaut = collect($donnees['paiements'] ?? [])->first()['mode'] ?? 'especes';

        if ($paiementsSaisis->isEmpty()) {
            $paiementsSaisis = collect([['mode' => $modeParDefaut, 'montant' => $totalFinal]]);
        }

        $resteAPlacer = $totalFinal;
        $paiements = $paiementsSaisis->map(function ($p) use (&$resteAPlacer) {
            $montant = min($p['montant'], $resteAPlacer);
            $resteAPlacer -= $montant;

            return ['mode' => $p['mode'], 'montant' => $montant];
        });

        $montantPaye = $paiements->sum('montant');
        $soldeRestant = max($totalFinal - $montantPaye, 0);
        $statutPaiement = $soldeRestant > 0 ? 'partiel' : 'complet';
        $modePrincipal = $paiementsSaisis->first()['mode'] ?? $modeParDefaut;

        // 4. Client : introuvable ou désactivé => vente sans client, à vérifier
        $motifs = [];
        $clientId = null;
        if (!empty($donnees['client_id'])) {
            $client = Client::withoutGlobalScopes()
                ->where('boutique_id', $boutiqueId)
                ->find((int) $donnees['client_id']);

            if ($client && $client->actif) {
                $clientId = $client->id;
            } else {
                $motifs[] = 'Client introuvable ou désactivé';
            }
        }

        // 5. Notes : les articles supprimés du catalogue y sont inscrits
        $notes = $donnees['notes'] ?? null;
        foreach ($lignes as $ligne) {
            if (!$ligne['produit']) {
                $mention = "Article supprimé du catalogue : {$ligne['nom']} × {$ligne['quantite']} à {$ligne['prix_unitaire']} FCFA";
                $notes = $notes ? $notes . "\n" . $mention : $mention;
            }
        }

        // 6. Création de la vente à son heure réelle (created_at n'est pas mass-assignable)
        $vente = new Vente([
            'user_id' => $vendeur->id,
            'boutique_id' => $boutiqueId,
            'client_id' => $clientId,
            'total' => $total,
            'remise' => $remise,
            'total_final' => $totalFinal,
            'montant_paye' => $montantPaye,
            'solde_restant' => $soldeRestant,
            'statut_paiement' => $statutPaiement,
            'mode_paiement' => $modePrincipal,
            'numero_vente' => '', // Généré par le modèle d'après created_at
            'notes' => $notes,
            'uuid_hors_ligne' => $donnees['uuid'],
            'numero_provisoire' => $donnees['numero_provisoire'],
            'a_verifier' => false,
        ]);
        $vente->created_at = $venduLe;
        $vente->save();

        foreach ($paiements->values() as $index => $paiement) {
            if ($paiement['montant'] <= 0) {
                continue;
            }

            PaiementVente::create([
                'vente_id' => $vente->id,
                'montant' => $paiement['montant'],
                'mode_paiement' => $paiement['mode'],
                'notes' => 'Paiement hors ligne #' . ($index + 1),
                'user_id' => $vendeur->id,
            ]);
        }

        // 7. Lignes, stock (décrémenté sans contrôle) et mouvements
        $produitsTouches = [];
        foreach ($lignes as $ligne) {
            $produit = $ligne['produit'];

            if (!$produit) {
                $motifs[] = "Produit supprimé : {$ligne['nom']}";
                continue;
            }

            $prixActuel = (int) round((float) $produit->prix_vente);
            if ($ligne['prix_unitaire'] !== $prixActuel) {
                $motifs[] = "Prix modifié pour {$produit->nom} : vendu {$ligne['prix_unitaire']} FCFA, prix actuel {$prixActuel} FCFA";
            }

            if (!$produit->actif) {
                $motifs[] = "Produit désactivé : {$produit->nom}";
            }

            VenteDetail::create([
                'vente_id' => $vente->id,
                'produit_id' => $produit->id,
                'quantite' => $ligne['quantite'],
                'prix_unitaire' => $ligne['prix_unitaire'],
                'sous_total' => $ligne['sous_total'],
            ]);

            $produit->decrement('quantite_stock', $ligne['quantite']);

            $mouvement = $produit->mouvementsStock()->create([
                'type' => 'sortie',
                'quantite' => $ligne['quantite'],
                'motif' => 'Vente #' . $vente->numero_vente . ' (hors ligne ' . $vente->numero_provisoire . ')',
                'user_id' => $vendeur->id,
                'boutique_id' => $boutiqueId,
            ]);

            NotificationService::notifierMouvementStock($mouvement, $produit, $vendeur);

            $produitsTouches[$produit->id] = $produit;
        }

        // 8. Caisse du jour réel déjà fermée
        $caisseFermee = Caisse::withoutGlobalScopes()
            ->where('boutique_id', $boutiqueId)
            ->whereDate('date', $venduLe->toDateString())
            ->whereNotNull('solde_fermeture')
            ->exists();
        if ($caisseFermee) {
            $motifs[] = 'Caisse du ' . $venduLe->format('d/m/Y') . ' déjà fermée : écart à prévoir';
        }

        // 9. Vente ancienne
        if ($venduLe->lt(now()->subDays(7))) {
            $motifs[] = 'Vente de plus de 7 jours';
        }

        foreach ($motifs as $motif) {
            $this->signaler($vente, $motif, $vendeur);
        }

        // 10. Stock négatif : on marque la vente hors ligne la plus tardive (heure réelle) de ce produit.
        // Les ventes en ligne du point de vente portent aussi un uuid (anti-doublon) mais jamais de
        // numéro provisoire : c'est lui qui désigne une vente réellement faite hors ligne
        foreach ($produitsTouches as $produit) {
            $produit->refresh();
            if ($produit->quantite_stock >= 0) {
                continue;
            }

            $plusTardive = Vente::withoutGlobalScopes()
                ->where('boutique_id', $boutiqueId)
                ->whereNotNull('numero_provisoire')
                ->where(function ($q) use ($vente) {
                    $q->where('created_at', '>=', now()->subDays(7))
                        ->orWhere('id', $vente->id);
                })
                ->whereHas('venteDetails', fn ($q) => $q->where('produit_id', $produit->id))
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first();

            $this->signaler($plusTardive ?? $vente, "Stock insuffisant pour {$produit->nom}", $vendeur);
        }

        return $vente->fresh();
    }

    /**
     * Ajoute un motif (sans doublon) et notifie le propriétaire de la boutique.
     */
    private function signaler(Vente $vente, string $motif, User $vendeur): void
    {
        if (in_array($motif, $vente->motifs_verification ?? [], true)) {
            return;
        }

        $vente->ajouterMotifVerification($motif);

        $ownerId = Boutique::whereKey($vente->boutique_id)->value('owner_id');
        if (!$ownerId) {
            return;
        }

        $auteur = (int) $vente->user_id === (int) $vendeur->id
            ? $vendeur
            : User::find($vente->user_id);

        NotificationService::notifierUser(
            $ownerId,
            'Vente à vérifier',
            "Vente {$vente->numero_provisoire} de " . ($auteur->name ?? 'vendeur inconnu') . " : {$motif}",
            'warning',
            'haute',
            'ventes',
            ['vente_id' => $vente->id]
        );
    }
}
