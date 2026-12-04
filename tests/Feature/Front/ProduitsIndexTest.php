<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Permission;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduitsIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $commun = ['boutique_id' => $boutique->id, 'user_id' => $this->owner->id, 'actif' => true];
        Produit::factory()->create($commun + ['nom' => 'Robe <b>Brodée</b>', 'categorie' => 'Robes', 'prix_achat' => 42000,
            'prix_vente' => 75000, 'quantite_stock' => 3, 'stock_minimum' => 5, 'code_produit' => 'RB-3310']);
        Produit::factory()->create($commun + ['nom' => 'Extrait Oud', 'categorie' => 'Parfumerie', 'prix_achat' => 25000,
            'prix_vente' => 48000, 'quantite_stock' => 0, 'stock_minimum' => 8, 'code_produit' => 'PF-1088']);
        Produit::factory()->create($commun + ['nom' => 'Bazin Riche', 'categorie' => 'Tissus', 'prix_achat' => 65000,
            'prix_vente' => 110000, 'quantite_stock' => 28, 'stock_minimum' => 10, 'code_produit' => 'BZ-9042']);
    }

    public function test_nouveau_gabarit_chiffres_cles_et_tableau(): void
    {
        $this->actingAs($this->owner)->get(route('produits.index'))
            ->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertSee('Total références')
            ->assertSee('Valeur du stock')
            ->assertSee('Robe &lt;b&gt;Brodée&lt;/b&gt;', false)
            ->assertDontSee('Robe <b>Brodée</b>', false)
            ->assertSee('RB-3310')
            ->assertSee('75 000')
            ->assertSee('+78,6 %')
            ->assertSee('Stock faible')
            ->assertSee('Rupture')
            ->assertSee('En stock');
    }

    public function test_raccourcis_categories_et_filtres_conserves(): void
    {
        $this->actingAs($this->owner)->get(route('produits.index', ['search' => 'Oud', 'stock_status' => 'rupture']))
            ->assertOk()
            ->assertSee('value="Oud"', false)
            ->assertSee('value="rupture" selected', false)
            ->assertSee('Extrait Oud')
            ->assertDontSee('Bazin Riche');

        $this->actingAs($this->owner)->get(route('produits.index'))
            ->assertSee('categorie=Parfumerie', false)
            ->assertSeeInOrder(['Tous', '3']);
    }

    public function test_pagination_au_dela_de_15_produits(): void
    {
        Produit::factory()->count(15)->create(['boutique_id' => $this->owner->boutique_id, 'user_id' => $this->owner->id]);

        $this->actingAs($this->owner)->get(route('produits.index'))
            ->assertSee('page=2', false);
    }

    public function test_actions_selon_les_droits(): void
    {
        $this->actingAs($this->owner)->get(route('produits.index'))
            ->assertSee(route('produits.create'), false)
            ->assertSee('/edit', false)
            ->assertSee("open-modal', 'supprimer-produit'", false);

        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->owner->boutique_id]);
        $lecture = Permission::firstOrCreate(['nom' => 'produits.view'], ['module' => 'produits', 'action' => 'read', 'description' => 'Voir', 'active' => true]);
        $employe->permissions()->attach($lecture->id);

        $this->actingAs($employe)->get(route('produits.index'))
            ->assertOk()
            ->assertDontSee(route('produits.create'), false)
            ->assertDontSee('/edit', false)
            ->assertDontSee("open-modal', 'supprimer-produit'", false);
    }

    public function test_pas_de_colonne_boutique_pour_un_proprietaire(): void
    {
        $this->actingAs($this->owner)->get(route('produits.index'))
            ->assertDontSee('>Boutique</th>', false);
    }
}
