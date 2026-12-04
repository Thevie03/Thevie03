<?php

namespace Tests\Feature;

use App\Exceptions\VenteHorsLigneRefusee;
use App\Models\Boutique;
use App\Models\Caisse;
use App\Models\Client;
use App\Models\MouvementStock;
use App\Models\Notification;
use App\Models\PaiementVente;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use App\Models\VenteDetail;
use App\Services\VenteHorsLigneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class VenteHorsLigneServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;
    private User $vendeur;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-11-11 12:00:00');

        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->vendeur = User::factory()->create([
            'role' => 'employe',
            'name' => 'Moussa',
            'boutique_id' => $this->boutique->id,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function produit(array $attributs = []): Produit
    {
        return Produit::factory()->create(array_merge([
            'nom' => 'Pagne Wax',
            'prix_vente' => 5000,
            'quantite_stock' => 10,
            'boutique_id' => $this->boutique->id,
            'user_id' => $this->owner->id,
            'actif' => true,
        ], $attributs));
    }

    private function donnees(Produit $produit, array $surcharges = []): array
    {
        return array_merge([
            'uuid' => (string) Str::uuid(),
            'numero_provisoire' => 'HL-0003',
            'vendu_le' => '2026-11-10T10:00:00+00:00',
            'client_id' => null,
            'remise' => 0,
            'notes' => null,
            'lignes' => [[
                'produit_id' => $produit->id,
                'nom' => $produit->nom,
                'prix_unitaire' => 5000,
                'quantite' => 2,
            ]],
            'paiements' => [['mode' => 'especes', 'montant' => 10000]],
        ], $surcharges);
    }

    private function service(): VenteHorsLigneService
    {
        return app(VenteHorsLigneService::class);
    }

    private function notificationsOwner()
    {
        return Notification::where('user_id', $this->owner->id)->get();
    }

    public function test_enregistre_avec_heure_et_prix_reels(): void
    {
        $produit = $this->produit(['prix_vente' => 5000, 'quantite_stock' => 10]);
        $donnees = $this->donnees($produit, [
            'lignes' => [[
                'produit_id' => $produit->id,
                'nom' => 'Pagne Wax',
                'prix_unitaire' => 4500,
                'quantite' => 2,
            ]],
            'paiements' => [['mode' => 'mobile_money', 'montant' => 9000]],
        ]);

        $vente = $this->service()->enregistrer($this->vendeur, $donnees)->fresh();

        $this->assertSame('2026-11-10 10:00:00', $vente->created_at->format('Y-m-d H:i:s'));
        $this->assertStringStartsWith('V-20261110-', $vente->numero_vente);
        $this->assertSame('HL-0003', $vente->numero_provisoire);
        $this->assertSame($donnees['uuid'], $vente->uuid_hors_ligne);
        $this->assertSame($this->vendeur->id, (int) $vente->user_id);
        $this->assertSame($this->boutique->id, (int) $vente->boutique_id);
        $this->assertEquals(9000, $vente->total);
        $this->assertEquals(9000, $vente->total_final);
        $this->assertEquals(9000, $vente->montant_paye);
        $this->assertSame('complet', $vente->statut_paiement);
        $this->assertSame('mobile_money', $vente->mode_paiement);

        $detail = VenteDetail::where('vente_id', $vente->id)->sole();
        $this->assertEquals(4500, $detail->prix_unitaire);
        $this->assertEquals(9000, $detail->sous_total);
        $this->assertSame(2, (int) $detail->quantite);

        $this->assertSame(8, (int) $produit->fresh()->quantite_stock);
        $this->assertSame(1, PaiementVente::where('vente_id', $vente->id)->count());

        $mouvement = MouvementStock::withoutGlobalScopes()->where('produit_id', $produit->id)->sole();
        $this->assertSame('Vente #' . $vente->numero_vente . ' (hors ligne HL-0003)', $mouvement->motif);
        $this->assertSame('sortie', $mouvement->type);
    }

    public function test_paiement_partiel_et_trop_percu_plafonne(): void
    {
        $produit = $this->produit();

        $partielle = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'remise' => 1000,
            'paiements' => [['mode' => 'especes', 'montant' => 4000]],
        ]))->fresh();

        $this->assertEquals(10000, $partielle->total);
        $this->assertEquals(9000, $partielle->total_final);
        $this->assertEquals(4000, $partielle->montant_paye);
        $this->assertEquals(5000, $partielle->solde_restant);
        $this->assertSame('partiel', $partielle->statut_paiement);

        $tropPercue = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'paiements' => [['mode' => 'carte', 'montant' => 8000], ['mode' => 'especes', 'montant' => 5000]],
        ]))->fresh();

        $this->assertEquals(10000, $tropPercue->montant_paye);
        $this->assertEquals(0, $tropPercue->solde_restant);
        $this->assertSame('complet', $tropPercue->statut_paiement);
        $this->assertSame('carte', $tropPercue->mode_paiement);
        $this->assertEquals(10000, PaiementVente::where('vente_id', $tropPercue->id)->sum('montant'));
    }

    public function test_renvoi_meme_uuid_ne_cree_pas_de_doublon(): void
    {
        $produit = $this->produit(['quantite_stock' => 10]);
        $donnees = $this->donnees($produit);

        $premiere = $this->service()->enregistrer($this->vendeur, $donnees);
        $seconde = $this->service()->enregistrer($this->vendeur, $donnees);

        $this->assertSame($premiere->id, $seconde->id);
        $this->assertSame(1, Vente::withoutGlobalScopes()->count());
        $this->assertSame(8, (int) $produit->fresh()->quantite_stock);
        $this->assertSame(1, VenteDetail::count());
    }

    public function test_stock_insuffisant_est_enregistre_et_marque(): void
    {
        $produit = $this->produit(['quantite_stock' => 1]);

        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit))->fresh();

        $this->assertSame(-1, (int) $produit->fresh()->quantite_stock);
        $this->assertTrue($vente->a_verifier);
        $this->assertSame(['Stock insuffisant pour Pagne Wax'], $vente->motifs_verification);

        $notifications = $this->notificationsOwner();
        $this->assertCount(1, $notifications);
        $notification = $notifications->first();
        $this->assertSame('Vente à vérifier', $notification->titre);
        $this->assertSame('Vente HL-0003 de Moussa : Stock insuffisant pour Pagne Wax', $notification->message);
        $this->assertSame('warning', $notification->type);
        $this->assertSame('ventes', $notification->module);
        $this->assertSame(['vente_id' => $vente->id], $notification->data);
    }

    public function test_conflit_stock_marque_la_vente_la_plus_tardive_meme_arrivee_avant(): void
    {
        $produit = $this->produit(['quantite_stock' => 1]);
        $ligne = [['produit_id' => $produit->id, 'nom' => 'Pagne Wax', 'prix_unitaire' => 5000, 'quantite' => 1]];
        $paiements = [['mode' => 'especes', 'montant' => 5000]];

        $venteB = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'numero_provisoire' => 'HL-0002',
            'vendu_le' => '2026-11-10T10:05:00+00:00',
            'lignes' => $ligne,
            'paiements' => $paiements,
        ]));
        $venteA = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'numero_provisoire' => 'HL-0001',
            'vendu_le' => '2026-11-10T10:00:00+00:00',
            'lignes' => $ligne,
            'paiements' => $paiements,
        ]));

        $this->assertSame(-1, (int) $produit->fresh()->quantite_stock);
        $this->assertTrue($venteB->fresh()->a_verifier);
        $this->assertSame(['Stock insuffisant pour Pagne Wax'], $venteB->fresh()->motifs_verification);
        $this->assertFalse((bool) $venteA->fresh()->a_verifier);
        $this->assertEmpty($venteA->fresh()->motifs_verification ?? []);

        $notifications = $this->notificationsOwner();
        $this->assertCount(1, $notifications);
        $this->assertSame('Vente HL-0002 de Moussa : Stock insuffisant pour Pagne Wax', $notifications->first()->message);
        $this->assertSame(['vente_id' => $venteB->id], $notifications->first()->data);
    }

    public function test_conflit_stock_ne_marque_pas_une_vente_en_ligne_portant_un_uuid(): void
    {
        // Les ventes en ligne du point de vente portent aussi un uuid (anti-doublon) : seule une
        // vente réellement faite hors ligne (numéro provisoire) peut être marquée « à vérifier »
        $produit = $this->produit(['quantite_stock' => 1]);
        $enLigne = Vente::factory()->create([
            'boutique_id' => $this->boutique->id,
            'user_id' => $this->vendeur->id,
            'uuid_hors_ligne' => (string) Str::uuid(),
            'numero_provisoire' => null,
        ]);
        $enLigne->created_at = Carbon::parse('2026-11-11 11:00:00');
        $enLigne->save();
        VenteDetail::create(['vente_id' => $enLigne->id, 'produit_id' => $produit->id, 'quantite' => 1,
            'prix_unitaire' => 5000, 'sous_total' => 5000]);

        $horsLigne = $this->service()->enregistrer($this->vendeur, $this->donnees($produit));

        $this->assertSame(-1, (int) $produit->fresh()->quantite_stock);
        $this->assertTrue($horsLigne->fresh()->a_verifier);
        $this->assertSame(['Stock insuffisant pour Pagne Wax'], $horsLigne->fresh()->motifs_verification);
        $this->assertFalse((bool) $enLigne->fresh()->a_verifier);
    }

    public function test_prix_modifie_produit_inactif_client_inactif_vieille_vente_caisse_fermee(): void
    {
        // Prix modifié
        $produit = $this->produit(['prix_vente' => 5000, 'quantite_stock' => 100]);
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'lignes' => [['produit_id' => $produit->id, 'nom' => 'Pagne Wax', 'prix_unitaire' => 4500, 'quantite' => 1]],
            'paiements' => [['mode' => 'especes', 'montant' => 4500]],
        ]))->fresh();
        $this->assertTrue($vente->a_verifier);
        $this->assertSame(['Prix modifié pour Pagne Wax : vendu 4500 FCFA, prix actuel 5000 FCFA'], $vente->motifs_verification);
        $this->assertSame(
            'Vente HL-0003 de Moussa : Prix modifié pour Pagne Wax : vendu 4500 FCFA, prix actuel 5000 FCFA',
            $this->notificationsOwner()->last()->message
        );

        // Produit désactivé
        $inactif = $this->produit(['nom' => 'Bazin', 'actif' => false]);
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($inactif))->fresh();
        $this->assertSame(['Produit désactivé : Bazin'], $vente->motifs_verification);
        $this->assertSame(8, (int) $inactif->fresh()->quantite_stock);

        // Client désactivé
        $client = Client::create(['nom' => 'Koné', 'prenom' => 'Ali', 'email' => 'ali@test.local',
            'boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'actif' => false]);
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, ['client_id' => $client->id]))->fresh();
        $this->assertNull($vente->client_id);
        $this->assertSame(['Client introuvable ou désactivé'], $vente->motifs_verification);

        // Client introuvable
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, ['client_id' => 999999]))->fresh();
        $this->assertNull($vente->client_id);
        $this->assertSame(['Client introuvable ou désactivé'], $vente->motifs_verification);

        // Client actif : conservé, aucun motif
        $clientActif = Client::create(['nom' => 'Traoré', 'prenom' => 'Awa', 'email' => 'awa@test.local',
            'boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'actif' => true]);
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, ['client_id' => $clientActif->id]))->fresh();
        $this->assertSame($clientActif->id, (int) $vente->client_id);
        $this->assertFalse((bool) $vente->a_verifier);

        // Vente de plus de 7 jours
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'vendu_le' => '2026-11-01T09:00:00+00:00',
        ]))->fresh();
        $this->assertSame(['Vente de plus de 7 jours'], $vente->motifs_verification);
        $this->assertSame('2026-11-01 09:00:00', $vente->created_at->format('Y-m-d H:i:s'));

        // Caisse du jour déjà fermée
        Caisse::create([
            'boutique_id' => $this->boutique->id,
            'date' => '2026-11-09',
            'solde_ouverture' => 0,
            'solde_fermeture' => 50000,
            'user_id' => $this->owner->id,
            'statut' => 'fermee',
        ]);
        $caisseClosStock = (int) $produit->fresh()->quantite_stock;
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'vendu_le' => '2026-11-09T15:00:00+00:00',
        ]))->fresh();
        $this->assertSame(['Caisse du 09/11/2026 déjà fermée : écart à prévoir'], $vente->motifs_verification);
        $this->assertSame($caisseClosStock - 2, (int) $produit->fresh()->quantite_stock);

        // Caisse ouverte (non fermée) : aucun motif
        Caisse::create([
            'boutique_id' => $this->boutique->id,
            'date' => '2026-11-10',
            'solde_ouverture' => 0,
            'user_id' => $this->owner->id,
            'statut' => 'ouverte',
        ]);
        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit))->fresh();
        $this->assertFalse((bool) $vente->a_verifier);
    }

    public function test_aucune_notification_sans_proprietaire(): void
    {
        $this->boutique->update(['owner_id' => null]);
        $produit = $this->produit(['quantite_stock' => 1]);

        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit))->fresh();

        $this->assertSame(['Stock insuffisant pour Pagne Wax'], $vente->motifs_verification);
        $this->assertSame(0, Notification::where('module', 'ventes')->count());
    }

    public function test_produit_supprime_est_note_sans_ligne(): void
    {
        $produit = $this->produit(['quantite_stock' => 10]);
        $donnees = $this->donnees($produit, [
            'notes' => 'Client pressé',
            'lignes' => [
                ['produit_id' => $produit->id, 'nom' => 'Pagne Wax', 'prix_unitaire' => 5000, 'quantite' => 1],
                ['produit_id' => 999999, 'nom' => 'Sac raphia', 'prix_unitaire' => 3000, 'quantite' => 2],
            ],
            'paiements' => [['mode' => 'especes', 'montant' => 11000]],
        ]);

        $vente = $this->service()->enregistrer($this->vendeur, $donnees)->fresh();

        $this->assertEquals(11000, $vente->total);
        $this->assertEquals(11000, $vente->total_final);
        $this->assertSame('complet', $vente->statut_paiement);
        $this->assertStringContainsString('Client pressé', $vente->notes);
        $this->assertStringContainsString('Article supprimé du catalogue : Sac raphia × 2 à 3000 FCFA', $vente->notes);
        $this->assertSame(['Produit supprimé : Sac raphia'], $vente->motifs_verification);
        $this->assertSame(1, VenteDetail::where('vente_id', $vente->id)->count());
        $this->assertSame(0, VenteDetail::where('produit_id', 999999)->count());
        $this->assertSame(9, (int) $produit->fresh()->quantite_stock);
    }

    public function test_produit_d_une_autre_boutique_est_refuse(): void
    {
        $autreBoutique = Boutique::factory()->create();
        $etranger = Produit::factory()->create([
            'boutique_id' => $autreBoutique->id,
            'quantite_stock' => 10,
        ]);
        $produit = $this->produit();

        $donnees = $this->donnees($produit, [
            'lignes' => [
                ['produit_id' => $produit->id, 'nom' => 'Pagne Wax', 'prix_unitaire' => 5000, 'quantite' => 1],
                ['produit_id' => $etranger->id, 'nom' => $etranger->nom, 'prix_unitaire' => 5000, 'quantite' => 1],
            ],
        ]);

        try {
            $this->service()->enregistrer($this->vendeur, $donnees);
            $this->fail('Une VenteHorsLigneRefusee était attendue');
        } catch (VenteHorsLigneRefusee $e) {
            $this->assertSame('Produit d\'une autre boutique', $e->getMessage());
        }

        $this->assertSame(0, Vente::withoutGlobalScopes()->count());
        $this->assertSame(10, (int) $produit->fresh()->quantite_stock);
        $this->assertSame(10, (int) $etranger->fresh()->quantite_stock);

        $this->expectException(VenteHorsLigneRefusee::class);
        $this->service()->enregistrer($this->vendeur, $donnees);
    }

    public function test_renvoi_d_un_uuid_d_un_autre_vendeur_est_refuse(): void
    {
        $produit = $this->produit();
        $donnees = $this->donnees($produit);
        $this->service()->enregistrer($this->vendeur, $donnees);

        $autre = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id]);

        $this->expectException(VenteHorsLigneRefusee::class);
        $this->service()->enregistrer($autre, $donnees);
    }

    public function test_vendu_le_futur_ramene_a_maintenant(): void
    {
        $produit = $this->produit();

        $vente = $this->service()->enregistrer($this->vendeur, $this->donnees($produit, [
            'vendu_le' => '2026-11-12T08:00:00+00:00',
        ]))->fresh();

        $this->assertSame('2026-11-11 12:00:00', $vente->created_at->format('Y-m-d H:i:s'));
        $this->assertStringStartsWith('V-20261111-', $vente->numero_vente);
        $this->assertFalse((bool) $vente->a_verifier);
    }
}
