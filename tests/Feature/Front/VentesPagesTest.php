<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Client;
use App\Models\PaiementVente;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use App\Models\VenteDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VentesPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Vente $partielle;
    private Vente $payee;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa Diallo']);
        $boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $produit = Produit::factory()->create(['boutique_id' => $boutique->id, 'user_id' => $this->owner->id,
            'nom' => 'Pagne <i>Wax</i>', 'categorie' => 'Tissus', 'prix_vente' => 15000, 'quantite_stock' => 50]);
        $client = Client::create(['nom' => 'Koné <b>X</b>', 'prenom' => 'Ali', 'email' => 'ali@test.local', 'boutique_id' => $boutique->id, 'user_id' => $this->owner->id, 'actif' => true]);

        $this->partielle = Vente::create(['user_id' => $this->owner->id, 'boutique_id' => $boutique->id, 'client_id' => $client->id,
            'total' => 30000, 'remise' => 0, 'total_final' => 30000, 'montant_paye' => 10000, 'solde_restant' => 20000,
            'statut_paiement' => 'partiel', 'mode_paiement' => 'especes']);
        VenteDetail::create(['vente_id' => $this->partielle->id, 'produit_id' => $produit->id, 'quantite' => 2, 'prix_unitaire' => 15000, 'sous_total' => 30000]);
        PaiementVente::create(['vente_id' => $this->partielle->id, 'montant' => 10000, 'mode_paiement' => 'especes', 'user_id' => $this->owner->id]);

        $this->payee = Vente::create(['user_id' => $this->owner->id, 'boutique_id' => $boutique->id,
            'total' => 15000, 'remise' => 1000, 'total_final' => 14000, 'montant_paye' => 14000, 'solde_restant' => 0,
            'statut_paiement' => 'complet', 'mode_paiement' => 'mobile_money']);
        VenteDetail::create(['vente_id' => $this->payee->id, 'produit_id' => $produit->id, 'quantite' => 1, 'prix_unitaire' => 15000, 'sous_total' => 15000]);
        PaiementVente::create(['vente_id' => $this->payee->id, 'montant' => 14000, 'mode_paiement' => 'mobile_money', 'user_id' => $this->owner->id]);
    }

    private function employe(): User
    {
        return User::factory()->create(['role' => 'employe', 'boutique_id' => $this->owner->boutique_id]);
    }

    public function test_liste_nouveau_gabarit_statuts_et_echappement(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.index'))
            ->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertSee("Chiffre d'affaires")
            ->assertSee($this->partielle->numero_vente)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee('Partiel')
            ->assertSee('Reste 20 000')
            ->assertSee('Payée')
            ->assertSee('Mobile Money')
            ->assertDontSee('>Boutique</th>', false);
    }

    public function test_liste_filtres_conserves(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.index', ['recherche' => 'Koné', 'date_debut' => '2026-01-01', 'mode_paiement' => 'especes']))
            ->assertOk()
            ->assertSee('value="Koné"', false)
            ->assertSee('value="2026-01-01"', false)
            ->assertSee('value="especes" selected', false);
    }

    public function test_liste_actions_de_gestion_reservees_au_proprietaire(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.index'))
            ->assertSee(route('ventes.edit', $this->partielle), false)
            ->assertSee("open-modal', 'supprimer-vente'", false)
            ->assertSee(route('ventes.imprimer', $this->partielle), false);

        $this->actingAs($this->employe())->get(route('ventes.index'))
            ->assertOk()
            ->assertDontSee(route('ventes.edit', $this->partielle), false)
            ->assertDontSee("open-modal', 'supprimer-vente'", false);
    }

    public function test_detail_vente_partielle(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.show', $this->partielle))
            ->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('bootstrap.', false)
            ->assertSee('Pagne &lt;i&gt;Wax&lt;/i&gt;', false)
            ->assertSee('30 000')
            ->assertSee('20 000')
            ->assertSee('Encaisser un paiement')
            ->assertSee('action="' . route('paiements.store', $this->partielle) . '"', false)
            ->assertSee('x-data="{ open: false }"', false);
    }

    public function test_detail_vente_payee_sans_encaissement(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.show', $this->payee))
            ->assertOk()
            ->assertSee('Payée')
            ->assertSee('1 000')
            ->assertDontSee('Encaisser un paiement');
    }

    public function test_fenetre_rouverte_si_paiement_refuse(): void
    {
        $this->actingAs($this->owner)
            // Erreurs passées par la session, comme après une redirection du serveur
            ->withSession(['errors' => (new \Illuminate\Support\ViewErrorBag())->put('default', new \Illuminate\Support\MessageBag(['montant' => 'Le montant dépasse le solde restant.']))])
            ->get(route('ventes.show', $this->partielle))
            ->assertSee('x-data="{ open: true }"', false)
            ->assertSee('Le montant dépasse le solde restant.');
    }

    public function test_message_de_paiement_au_format_francais(): void
    {
        $this->actingAs($this->owner)
            ->post(route('paiements.store', $this->partielle), ['montant' => 5000, 'mode_paiement' => 'mobile_money'])
            ->assertSessionHas('success', 'Paiement enregistré avec succès ! Solde restant : 15 000 FCFA');

        $this->actingAs($this->owner)
            ->post(route('paiements.store', $this->partielle), ['montant' => 999999, 'mode_paiement' => 'especes'])
            ->assertSessionHas('error', 'Le montant du paiement partiel ne peut pas dépasser le solde restant de 15 000 FCFA');
    }

    public function test_detail_suppression_des_paiements_reservee(): void
    {
        $paiement = $this->partielle->paiements()->first();

        $this->actingAs($this->owner)->get(route('ventes.show', $this->partielle))
            ->assertSee('aria-label="Supprimer ce paiement"', false);

        $this->actingAs($this->employe())->get(route('ventes.show', $this->partielle))
            ->assertOk()
            ->assertDontSee('aria-label="Supprimer ce paiement"', false)
            ->assertDontSee(route('ventes.edit', $this->partielle), false);
    }
}
