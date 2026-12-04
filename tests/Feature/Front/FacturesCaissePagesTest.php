<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Caisse;
use App\Models\Client;
use App\Models\Facture;
use App\Models\HistoriqueModificationVente;
use App\Models\PaiementVente;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use App\Models\VenteDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class FacturesCaissePagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;
    private Vente $vente;
    private Facture $facture;
    private VenteDetail $detail;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa Diallo']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $produit = Produit::factory()->create(['boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id,
            'nom' => 'Pagne <i>Wax</i>', 'categorie' => 'Tissus', 'prix_vente' => 15000, 'quantite_stock' => 50]);
        $client = Client::create(['nom' => 'Koné <b>X</b>', 'prenom' => 'Ali', 'email' => 'ali@test.local',
            'boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'actif' => true]);

        $this->vente = Vente::create(['user_id' => $this->owner->id, 'boutique_id' => $this->boutique->id, 'client_id' => $client->id,
            'total' => 30000, 'remise' => 0, 'total_final' => 30000, 'montant_paye' => 10000, 'solde_restant' => 20000,
            'statut_paiement' => 'partiel', 'mode_paiement' => 'especes']);
        $this->detail = VenteDetail::create(['vente_id' => $this->vente->id, 'produit_id' => $produit->id, 'quantite' => 2,
            'prix_unitaire' => 15000, 'sous_total' => 30000]);
        PaiementVente::create(['vente_id' => $this->vente->id, 'montant' => 10000, 'mode_paiement' => 'especes', 'user_id' => $this->owner->id]);

        $this->facture = Facture::create(['vente_id' => $this->vente->id, 'numero_facture' => 'FAC-2026-0001']);
    }

    private function employe(): User
    {
        return User::factory()->create(['role' => 'employe', 'boutique_id' => $this->owner->boutique_id]);
    }

    private function superAdmin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);
    }

    private function sansBootstrap($reponse)
    {
        return $reponse->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('fas fa-', false)
            ->assertDontSee('bootstrap.', false)
            ->assertDontSee('form-control', false);
    }

    private function erreurs(array $messages): array
    {
        return ['errors' => (new ViewErrorBag())->put('default', new MessageBag($messages))];
    }

    // ---------------------------------------------------------------- Récapitulatif (factures.index)

    public function test_recapitulatif_nouveau_gabarit_et_echappement(): void
    {
        $this->sansBootstrap($this->actingAs($this->owner)->get(route('factures.index')))
            ->assertSee('Récapitulatif des ventes')
            ->assertSee("Chiffre d'affaires")
            ->assertSee($this->vente->numero_vente)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee('30 000')
            ->assertSee('Reste 20 000')
            ->assertSee(route('factures.show', $this->facture), false);
    }

    public function test_recapitulatif_filtres_conserves(): void
    {
        $this->actingAs($this->owner)->get(route('factures.index', [
            'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31', 'numero_vente' => 'V-2026',
            'client' => 'Koné', 'mode_paiement' => 'mobile_money', 'statut_paiement' => 'partiel',
        ]))
            ->assertOk()
            ->assertSee('name="date_debut"', false)
            ->assertSee('value="2026-01-01"', false)
            ->assertSee('value="2026-12-31"', false)
            ->assertSee('value="V-2026"', false)
            ->assertSee('value="Koné"', false)
            ->assertSee('value="mobile_money" selected', false)
            ->assertSee('value="partiel" selected', false);
    }

    public function test_recapitulatif_actions_reservees(): void
    {
        $this->actingAs($this->owner)->get(route('factures.index'))
            ->assertSee(route('ventes.edit', $this->vente), false)
            ->assertSee("open-modal', 'supprimer-vente'", false)
            ->assertSee(route('ventes.imprimer', $this->vente), false)
            // Filtre boutique réservé au super admin
            ->assertDontSee('name="boutique_id"', false);

        $this->actingAs($this->employe())->get(route('factures.index'))
            ->assertOk()
            ->assertSee($this->vente->numero_vente)
            ->assertDontSee(route('ventes.edit', $this->vente), false)
            ->assertDontSee("open-modal', 'supprimer-vente'", false);
    }

    public function test_recapitulatif_super_admin_voit_le_filtre_boutique(): void
    {
        $this->actingAs($this->superAdmin())->get(route('factures.index'))
            ->assertOk()
            ->assertSee('name="boutique_id"', false);
    }

    // ---------------------------------------------------------------- Détail facture

    public function test_detail_facture(): void
    {
        $this->sansBootstrap($this->actingAs($this->owner)->get(route('factures.show', $this->facture)))
            ->assertSee('FAC-2026-0001')
            ->assertSee('Pagne &lt;i&gt;Wax&lt;/i&gt;', false)
            ->assertDontSee('Pagne <i>Wax</i>', false)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertSee('30 000')
            ->assertSee(route('factures.afficher', $this->facture), false)
            ->assertSee(route('factures.telecharger', $this->facture), false)
            ->assertSee('rel="noopener"', false)
            ->assertSee(route('factures.edit', $this->facture), false)
            ->assertSee('action="' . route('factures.destroy', $this->facture) . '"', false);
    }

    public function test_detail_facture_sans_gestion_pour_employe(): void
    {
        $this->actingAs($this->employe())->get(route('factures.show', $this->facture))
            ->assertOk()
            ->assertSee(route('factures.telecharger', $this->facture), false)
            ->assertDontSee(route('factures.edit', $this->facture), false)
            ->assertDontSee('action="' . route('factures.destroy', $this->facture) . '"', false);
    }

    // ---------------------------------------------------------------- Modification facture

    public function test_modification_facture_formulaire(): void
    {
        $this->sansBootstrap($this->actingAs($this->owner)->get(route('factures.edit', $this->facture)))
            ->assertSee('action="' . route('factures.update', $this->facture) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="client_id"', false)
            ->assertSee('name="remise"', false)
            ->assertSee('name="notes"', false)
            ->assertSee('name="mode_paiement"', false)
            ->assertSee('name="statut_paiement"', false)
            ->assertSee('value="especes" selected', false)
            ->assertSee('value="partiel" selected', false)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false);
    }

    public function test_modification_facture_erreurs_et_old(): void
    {
        $this->actingAs($this->owner)
            ->withSession($this->erreurs(['remise' => 'La remise est invalide.']) + ['_old_input' => ['remise' => '777', 'mode_paiement' => 'carte']])
            ->get(route('factures.edit', $this->facture))
            ->assertOk()
            ->assertSee('La remise est invalide.')
            ->assertSee('value="777"', false)
            ->assertSee('value="carte" selected', false);
    }

    public function test_modification_facture_interdite_a_un_employe(): void
    {
        $this->actingAs($this->employe())->get(route('factures.edit', $this->facture))->assertForbidden();
    }

    // ---------------------------------------------------------------- Historique des modifications

    private function historiques(): array
    {
        $modif = HistoriqueModificationVente::create([
            'type_action' => 'modification', 'vente_id' => $this->vente->id, 'numero_vente' => $this->vente->numero_vente,
            'user_id' => $this->owner->id, 'boutique_id' => $this->boutique->id,
            'donnees_avant' => ['client_nom' => 'Avant <b>A</b>', 'total_final' => 30000, 'remise' => 0, 'mode_paiement' => 'especes', 'statut_paiement' => 'partiel',
                'produits' => [['produit_nom' => 'Pagne <i>Wax</i>', 'quantite' => 2, 'prix_unitaire' => 15000, 'sous_total' => 30000]]],
            'donnees_apres' => ['client_nom' => 'Après', 'total_final' => 25000, 'remise' => 5000, 'mode_paiement' => 'mobile_money', 'statut_paiement' => 'complet'],
            'changements' => 'Remise <script>alert(1)</script> modifiée',
            'produits_modifies' => [['produit_nom' => 'Pagne <i>Wax</i>', 'ancienne_quantite' => 2, 'nouvelle_quantite' => 3,
                'ancien_prix' => 15000, 'nouveau_prix' => 14000, 'ancien_sous_total' => 30000, 'nouveau_sous_total' => 42000]],
        ]);
        $suppr = HistoriqueModificationVente::create([
            'type_action' => 'suppression', 'vente_id' => null, 'numero_vente' => 'V-SUPPR-0001',
            'user_id' => $this->owner->id, 'boutique_id' => $this->boutique->id,
            'donnees_avant' => ['client_nom' => 'Anonyme', 'total_final' => 12000, 'mode_paiement' => 'carte', 'statut_paiement' => 'complet',
                'montant_paye' => 12000, 'solde_restant' => 0,
                'produits' => [['produit_nom' => 'Bazin', 'quantite' => 1, 'prix_unitaire' => 12000, 'sous_total' => 12000]]],
            'changements' => 'Vente supprimée',
        ]);

        return [$modif, $suppr];
    }

    public function test_historique_liste(): void
    {
        [$modif] = $this->historiques();

        $this->sansBootstrap($this->actingAs($this->owner)->get(route('historique.ventes.index')))
            ->assertSee('V-SUPPR-0001')
            ->assertSee('Modification')
            ->assertSee('Suppression')
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee(route('historique.ventes.show', $modif), false);
    }

    public function test_historique_filtres_conserves(): void
    {
        $this->historiques();

        $this->actingAs($this->owner)->get(route('historique.ventes.index', [
            'type_action' => 'suppression', 'date_debut' => '2026-01-01', 'date_fin' => '2026-12-31',
            'user_id' => $this->owner->id, 'numero_vente' => 'V-SUPPR', 'recherche' => 'Awa',
        ]))
            ->assertOk()
            ->assertSee('value="suppression" selected', false)
            ->assertSee('value="2026-01-01"', false)
            ->assertSee('value="2026-12-31"', false)
            ->assertSee('value="' . $this->owner->id . '" selected', false)
            ->assertSee('value="V-SUPPR"', false)
            ->assertSee('value="Awa"', false);
    }

    public function test_historique_interdit_a_un_employe(): void
    {
        [$modif] = $this->historiques();

        $this->actingAs($this->employe())->get(route('historique.ventes.index'))->assertForbidden();
        $this->actingAs($this->employe())->get(route('historique.ventes.show', $modif))->assertForbidden();
    }

    public function test_historique_detail_modification(): void
    {
        [$modif] = $this->historiques();

        $this->sansBootstrap($this->actingAs($this->owner)->get(route('historique.ventes.show', $modif)))
            ->assertSee($this->vente->numero_vente)
            ->assertSee('Avant modification')
            ->assertSee('Après modification')
            ->assertSee('Avant &lt;b&gt;A&lt;/b&gt;', false)
            ->assertSee('Pagne &lt;i&gt;Wax&lt;/i&gt;', false)
            ->assertDontSee('Pagne <i>Wax</i>', false)
            ->assertSee('42 000')
            ->assertSee('Mobile Money');
    }

    public function test_historique_detail_suppression(): void
    {
        [, $suppr] = $this->historiques();

        $this->sansBootstrap($this->actingAs($this->owner)->get(route('historique.ventes.show', $suppr)))
            ->assertSee('V-SUPPR-0001')
            ->assertSee('Vente supprimée')
            ->assertSee('Bazin')
            ->assertSee('12 000');
    }

    // ---------------------------------------------------------------- Modification d'une vente

    public function test_modification_vente_formulaire_et_script(): void
    {
        $this->sansBootstrap($this->actingAs($this->owner)->get(route('ventes.edit', $this->vente)))
            ->assertSee('action="' . route('ventes.update', $this->vente) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('id="form-modifier-vente"', false)
            ->assertSee('name="details[0][id]" value="' . $this->detail->id . '"', false)
            ->assertSee('name="details[0][produit_id]"', false)
            ->assertSee('name="details[0][quantite]"', false)
            ->assertSee('name="details[0][prix_unitaire]"', false)
            ->assertSee('name="details[0][sous_total]"', false)
            ->assertSee('name="total_sous_total"', false)
            ->assertSee('name="client_id"', false)
            ->assertSee('name="remise"', false)
            ->assertSee('name="mode_paiement"', false)
            ->assertSee('name="statut_paiement"', false)
            ->assertSee('name="notes"', false)
            ->assertSee('data-stock="52"', false)
            ->assertSee('quantite-input', false)
            ->assertSee('Pagne &lt;i&gt;Wax&lt;/i&gt;', false)
            ->assertDontSee('Pagne <i>Wax</i>', false)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false);
    }

    public function test_modification_vente_erreur_de_ligne_affichee(): void
    {
        $this->actingAs($this->owner)
            ->withSession($this->erreurs(['details.0.quantite' => 'Quantité invalide.']))
            ->get(route('ventes.edit', $this->vente))
            ->assertOk()
            ->assertSee('Quantité invalide.');
    }

    public function test_modification_vente_interdite_a_un_employe(): void
    {
        $this->actingAs($this->employe())->get(route('ventes.edit', $this->vente))->assertForbidden();
    }

    // ---------------------------------------------------------------- Caisse

    public function test_caisse_sans_caisse_du_jour(): void
    {
        $this->sansBootstrap($this->actingAs($this->owner)->get(route('caisse.index')))
            ->assertSee('Caisse')
            ->assertSee('Ventes du jour')
            ->assertSee('30 000')
            ->assertSee('10 000')
            ->assertSee('Gestion de caisse désactivée')
            ->assertDontSee('/caisse/ouvrir', false)
            ->assertDontSee('/caisse/fermer', false)
            ->assertDontSee('/caisse/rouvrir', false);
    }

    public function test_caisse_fermee_du_jour(): void
    {
        // Insertion brute : sous SQLite, le cast « date » stockerait « Y-m-d 00:00:00 » (une colonne DATE MySQL non)
        \Illuminate\Support\Facades\DB::table((new Caisse())->getTable())->insert([
            'boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'solde_ouverture' => 5000,
            'solde_fermeture' => 45000, 'date' => now()->toDateString(), 'statut' => 'fermee',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->sansBootstrap($this->actingAs($this->employe())->get(route('caisse.index')))
            ->assertSee('Awa Diallo')
            ->assertSee('45 000')
            ->assertSee('Fermée')
            ->assertDontSee('/caisse/rouvrir', false);
    }
}
