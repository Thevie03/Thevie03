<?php

namespace Tests\Feature\Front;

use App\Models\Boutique;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosPageTest extends TestCase
{
    use RefreshDatabase;

    private function proprietaireAvecProduits(): User
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $owner->id]);
        $owner->update(['boutique_id' => $boutique->id]);

        Produit::factory()->create(['boutique_id' => $boutique->id, 'user_id' => $owner->id, 'nom' => 'Robe <script>alert(1)</script>',
            'categorie' => 'Robes', 'prix_vente' => 75000, 'quantite_stock' => 3, 'stock_minimum' => 5, 'actif' => true]);
        Produit::factory()->create(['boutique_id' => $boutique->id, 'user_id' => $owner->id, 'nom' => 'Parfum Oud',
            'categorie' => 'Parfumerie', 'prix_vente' => 25000, 'quantite_stock' => 20, 'stock_minimum' => 5, 'actif' => true]);

        return $owner->fresh();
    }

    public function test_point_de_vente_sur_le_nouveau_gabarit_sans_bootstrap(): void
    {
        $this->actingAs($this->proprietaireAvecProduits())
            ->get(route('ventes.pos'))
            ->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('bootstrap.Modal', false)
            ->assertDontSee('alert-dismissible', false);
    }

    public function test_elements_requis_par_le_script_presents(): void
    {
        $page = $this->actingAs($this->proprietaireAvecProduits())->get(route('ventes.pos'));

        foreach ([
            'panier-vide', 'panier-contenu', 'panier-liste', 'remise', 'notes', 'client_id', 'ajouter-paiement',
            'paiements-container', 'paiements-erreur', 'paiements-erreur-message', 'montant-reparti', 'reste-a-payer',
            'paiement_partiel', 'sous-total', 'remise-montant', 'total-final', 'finaliser-vente', 'vider-panier',
            'recherche-produit', 'catalogue-produits',
        ] as $id) {
            $page->assertSee('id="' . $id . '"', false);
        }

        $page->assertSee('class="produit-card', false)
            ->assertSee('ajouter-panier', false)
            ->assertSee('data-prix="75000', false)
            ->assertSee('data-stock="3"', false);
    }

    public function test_ajout_rapide_de_produit_reserve_aux_personnes_autorisees(): void
    {
        $owner = $this->proprietaireAvecProduits();
        $this->actingAs($owner)->get(route('ventes.pos'))->assertSee('id="formAjouterProduit"', false);

        // L'accès des employés dépend de l'abonnement actif du propriétaire
        \App\Models\Abonnement::create(['user_id' => $owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        // Employé sans la permission produits.create : ni bouton ni formulaire (le serveur refuserait)
        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $owner->boutique_id]);
        $this->actingAs($employe)->get(route('ventes.pos'))
            ->assertOk()
            ->assertDontSee("open-modal', 'ajouter-produit'", false)
            ->assertDontSee('id="formAjouterProduit"', false);
    }

    public function test_pas_d_avertissement_de_caisse_fermee(): void
    {
        // L'ouverture de caisse est désactivée : l'avertissement s'affichait en permanence
        $this->actingAs($this->proprietaireAvecProduits())
            ->get(route('ventes.pos'))
            ->assertDontSee('caisse n\'est pas ouverte', false);
    }

    public function test_pas_de_bouton_nouvelle_vente_sur_le_point_de_vente(): void
    {
        $this->actingAs($this->proprietaireAvecProduits())
            ->get(route('ventes.pos'))
            ->assertDontSee('Nouvelle vente');
    }

    public function test_catalogue_echappe_et_filtres_par_categorie(): void
    {
        $this->actingAs($this->proprietaireAvecProduits())
            ->get(route('ventes.pos'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Robe &lt;script&gt;', false)
            ->assertSee('75 000')
            ->assertSee('data-categorie-filtre="parfumerie"', false)
            ->assertSeeInOrder(['Tous', '2']);
    }
}
