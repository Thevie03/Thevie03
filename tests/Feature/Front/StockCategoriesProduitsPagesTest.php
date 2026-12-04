<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Category;
use App\Models\MouvementStock;
use App\Models\Permission;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StockCategoriesProduitsPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;
    private Category $categorie;
    private Produit $faible;
    private Produit $rupture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa Diallo']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $this->categorie = Category::create(['nom' => 'Tissus <b>Wax</b>', 'icone' => 'fas fa-gem', 'couleur' => 'success',
            'description' => 'Pagnes <i>imprimés</i>', 'active' => true, 'boutique_id' => $this->boutique->id]);

        $commun = ['boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'actif' => true];
        $this->faible = Produit::factory()->create($commun + ['nom' => 'Bazin <b>Riche</b>', 'categorie' => 'Tissus <b>Wax</b>',
            'prix_achat' => 42000, 'prix_vente' => 75000, 'quantite_stock' => 3, 'stock_minimum' => 5, 'code_produit' => 'BZ-9042']);
        $this->rupture = Produit::factory()->create($commun + ['nom' => 'Extrait Oud', 'categorie' => 'Parfumerie',
            'prix_achat' => 25000, 'prix_vente' => 48000, 'quantite_stock' => 0, 'stock_minimum' => 8, 'code_produit' => 'PF-1088']);

        MouvementStock::create(['produit_id' => $this->faible->id, 'type' => 'entree', 'quantite' => 12,
            'motif' => 'Réception <script>x</script>', 'user_id' => $this->owner->id, 'boutique_id' => $this->boutique->id]);
        MouvementStock::create(['produit_id' => $this->faible->id, 'type' => 'sortie', 'quantite' => 9,
            'motif' => 'Casse', 'user_id' => $this->owner->id, 'boutique_id' => $this->boutique->id]);
    }

    /** Employé de la boutique avec uniquement des droits de lecture (onglets de la sidebar). */
    private function employeLecture(): User
    {
        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id]);
        foreach (['stock', 'categories', 'produits'] as $item) {
            $permission = Permission::firstOrCreate(['nom' => 'sidebar.' . $item],
                ['module' => 'sidebar', 'action' => $item, 'description' => 'Voir', 'active' => true]);
            $employe->permissions()->attach($permission->id);
        }

        return $employe;
    }

    private function erreurs(array $messages): array
    {
        return ['errors' => (new ViewErrorBag())->put('default', new MessageBag($messages))];
    }

    private function assertGabarit($response): void
    {
        $response->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('<i class="fas', false)
            ->assertDontSee('bootstrap.Modal', false);
    }

    public function test_super_admin_voit_toutes_les_pages_avec_la_boutique(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);
        $this->actingAs($admin)->withSession(['boutique_active' => $this->boutique->id]);

        $this->get(route('stock.index'))->assertOk()->assertSee('>Boutique</th>', false);
        $this->get(route('stock.historique'))->assertOk()->assertSee('>Boutique</th>', false);
        $this->get(route('stock.alertes'))->assertOk();
        $this->get(route('stock.create'))->assertOk()->assertSee('id="formAjouterProduit"', false);
        $this->get(route('stock.show', $this->faible))->assertOk();
        $this->get(route('categories.index', ['boutique_id' => '']))->assertOk()
            ->assertSee('name="boutique_id"', false)
            ->assertSee('>Boutique</th>', false);
        $this->get(route('categories.create'))->assertOk()->assertSee('<select name="boutique_id"', false);
        $this->get(route('categories.edit', $this->categorie))->assertOk()
            ->assertSee('value="' . $this->boutique->id . '" selected', false);
        $this->get(route('categories.show', $this->categorie))->assertOk();
        $this->get(route('produits.create'))->assertOk()->assertSee('<select name="boutique_id"', false);
        $this->get(route('produits.edit', $this->faible))->assertOk();
        $this->get(route('produits.show', $this->faible))->assertOk();
    }

    // ---------------------------------------------------------------- Stock

    public function test_stock_index_gabarit_chiffres_et_echappement(): void
    {
        $response = $this->actingAs($this->owner)->get(route('stock.index'));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('Valeur du stock')
            ->assertSee('Bazin &lt;b&gt;Riche&lt;/b&gt;', false)
            ->assertDontSee('Bazin <b>Riche</b>', false)
            ->assertSee('BZ-9042')
            ->assertSee('126 000')
            ->assertSee('Stock faible')
            ->assertSee('Rupture')
            ->assertSee(route('stock.create'), false)
            ->assertSee(route('stock.historique'), false)
            ->assertSee(route('stock.alertes'), false);
    }

    public function test_stock_index_filtres_conserves(): void
    {
        $this->actingAs($this->owner)->get(route('stock.index', ['search' => 'Oud', 'stock_status' => 'rupture']))
            ->assertOk()
            ->assertSee('name="search"', false)
            ->assertSee('value="Oud"', false)
            ->assertSee('value="rupture" selected', false)
            ->assertSee('Extrait Oud')
            ->assertDontSee('Bazin');
    }

    public function test_stock_index_employe_sans_droit_de_creation(): void
    {
        $this->actingAs($this->employeLecture())->get(route('stock.index'))
            ->assertOk()
            ->assertSee('Extrait Oud')
            ->assertDontSee(route('stock.create'), false);
    }

    public function test_stock_create_champs_et_preselection(): void
    {
        $response = $this->actingAs($this->owner)->get(route('stock.create', ['produit' => $this->faible->id]));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('action="' . route('stock.store') . '"', false)
            ->assertSee('name="produit_id"', false)
            ->assertSee('name="type"', false)
            ->assertSee('name="quantite"', false)
            ->assertSee('name="motif"', false)
            ->assertSee('value="' . $this->faible->id . '" selected', false)
            ->assertSee('data-stock="3"', false)
            ->assertSee('value="entree"', false)
            ->assertSee('value="sortie"', false)
            ->assertSee('value="ajustement"', false)
            ->assertSee('Bazin &lt;b&gt;Riche&lt;/b&gt;', false)
            ->assertDontSee('Bazin <b>Riche</b>', false)
            // Fenêtre d'ajout rapide de produit
            ->assertSee('id="formAjouterProduit"', false)
            ->assertSee("open-modal', 'ajouter-produit'", false)
            ->assertSee('name="prix_vente"', false)
            ->assertSee('name="quantite_stock"', false)
            ->assertSee('name="stock_minimum"', false)
            ->assertSee('name="boutique_id"', false)
            ->assertSee('name="fournisseur_id"', false)
            ->assertSee('Tissus &lt;b&gt;Wax&lt;/b&gt;', false);
    }

    public function test_stock_create_affiche_les_erreurs_et_old(): void
    {
        $this->actingAs($this->owner)
            ->withSession($this->erreurs(['motif' => 'Le motif est obligatoire.']) + ['_old_input' => ['quantite' => '7', 'type' => 'sortie']])
            ->get(route('stock.create'))
            ->assertOk()
            ->assertSee('Le motif est obligatoire.')
            ->assertSee('value="7"', false)
            ->assertSee('value="sortie" selected', false);
    }

    public function test_stock_create_employe_sans_droit_de_creation_produit(): void
    {
        $employe = $this->employeLecture();
        $creer = Permission::firstOrCreate(['nom' => 'stock.create'], ['module' => 'stock', 'action' => 'create', 'description' => 'Créer', 'active' => true]);
        $employe->permissions()->attach($creer->id);

        $this->actingAs($employe)->get(route('stock.create'))
            ->assertOk()
            ->assertSee('name="motif"', false)
            ->assertDontSee('id="formAjouterProduit"', false);
    }

    public function test_stock_show_historique_du_produit(): void
    {
        $response = $this->actingAs($this->owner)->get(route('stock.show', $this->faible));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('Bazin &lt;b&gt;Riche&lt;/b&gt;', false)
            ->assertDontSee('Bazin <b>Riche</b>', false)
            ->assertSee('Réception &lt;script&gt;x&lt;/script&gt;', false)
            ->assertSee('+12')
            ->assertSee('-9')
            ->assertSee('Awa Diallo')
            ->assertSee(now()->format('d/m/Y'));
    }

    public function test_stock_alertes(): void
    {
        $response = $this->actingAs($this->owner)->get(route('stock.alertes'));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('Produits en rupture')
            ->assertSee('Produits en stock faible')
            ->assertSee('Extrait Oud')
            ->assertSee('Bazin &lt;b&gt;Riche&lt;/b&gt;', false)
            ->assertSee(route('stock.create') . '?produit=' . $this->rupture->id, false);

        $this->actingAs($this->employeLecture())->get(route('stock.alertes'))
            ->assertOk()
            ->assertDontSee(route('stock.create'), false);
    }

    public function test_stock_historique_filtres_conserves(): void
    {
        $response = $this->actingAs($this->owner)->get(route('stock.historique', [
            'type' => 'entree', 'produit_id' => $this->faible->id, 'date_debut' => '2026-01-01', 'date_fin' => '2099-12-31',
        ]));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('value="entree" selected', false)
            ->assertSee('value="' . $this->faible->id . '" selected', false)
            ->assertSee('value="2026-01-01"', false)
            ->assertSee('value="2099-12-31"', false)
            ->assertSee('Réception &lt;script&gt;x&lt;/script&gt;', false)
            ->assertDontSee('Casse');
    }

    // ----------------------------------------------------------- Catégories

    public function test_categories_index_gabarit_et_actions_proprietaire(): void
    {
        $response = $this->actingAs($this->owner)->get(route('categories.index'));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('Tissus &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee('Tissus <b>Wax</b>', false)
            ->assertSee('1 produit')
            ->assertSee(route('categories.create'), false)
            ->assertSee(route('categories.edit', $this->categorie), false)
            ->assertSee(route('categories.toggle', $this->categorie), false)
            ->assertSee("open-modal', 'supprimer-categorie'", false)
            ->assertDontSee('>Boutique</th>', false);
    }

    public function test_categories_index_recherche_conservee(): void
    {
        $this->actingAs($this->owner)->get(route('categories.index', ['search' => 'Tissus']))
            ->assertOk()
            ->assertSee('value="Tissus"', false)
            ->assertSee('Tissus &lt;b&gt;Wax&lt;/b&gt;', false);
    }

    public function test_categories_index_employe_lecture_seule(): void
    {
        $this->actingAs($this->employeLecture())->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Tissus &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee(route('categories.create'), false)
            ->assertDontSee('/edit', false)
            ->assertDontSee(route('categories.toggle', $this->categorie), false)
            ->assertDontSee("open-modal', 'supprimer-categorie'", false);
    }

    public function test_categories_create_champs(): void
    {
        $response = $this->actingAs($this->owner)
            ->withSession($this->erreurs(['nom' => 'Ce nom existe déjà.']) + ['_old_input' => ['icone' => 'fas fa-gift', 'couleur' => 'danger']])
            ->get(route('categories.create'));
        $this->assertGabarit($response);
        $response->assertSee('action="' . route('categories.store') . '"', false)
            ->assertSee('name="nom"', false)
            ->assertSee('name="icone"', false)
            ->assertSee('name="couleur"', false)
            ->assertSee('name="description"', false)
            ->assertSee('name="boutique_id"', false)
            ->assertSee('value="fas fa-tag"', false)
            ->assertSee('value="fas fa-gift" checked', false)
            ->assertSee('value="danger" checked', false)
            ->assertSee('value="light"', false)
            ->assertSee('Ce nom existe déjà.');
    }

    public function test_categories_edit_champs(): void
    {
        $response = $this->actingAs($this->owner)->get(route('categories.edit', $this->categorie));
        $this->assertGabarit($response);
        $response->assertSee('action="' . route('categories.update', $this->categorie) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Tissus &lt;b&gt;Wax&lt;/b&gt;"', false)
            ->assertDontSee('Tissus <b>Wax</b>', false)
            ->assertSee('value="fas fa-gem" checked', false)
            ->assertSee('value="success" checked', false)
            ->assertSee('name="active"', false)
            ->assertSee('value="1" selected', false);
    }

    public function test_categories_show(): void
    {
        $response = $this->actingAs($this->owner)->get(route('categories.show', $this->categorie));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('Tissus &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee('Tissus <b>Wax</b>', false)
            ->assertSee('Pagnes &lt;i&gt;imprimés&lt;/i&gt;', false)
            ->assertSee('Bazin &lt;b&gt;Riche&lt;/b&gt;', false)
            ->assertSee('126 000')
            ->assertSee(route('categories.edit', $this->categorie), false);

        $this->actingAs($this->employeLecture())->get(route('categories.show', $this->categorie))
            ->assertOk()
            ->assertDontSee(route('categories.edit', $this->categorie), false)
            ->assertDontSee(route('produits.edit', $this->faible), false);
    }

    // ------------------------------------------------------------- Produits

    public function test_produits_create_formulaire(): void
    {
        $response = $this->actingAs($this->owner)
            ->withSession($this->erreurs(['prix_vente' => 'Le prix de vente est obligatoire.']) + ['_old_input' => ['nom' => 'Robe <b>X</b>']])
            ->get(route('produits.create'));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('action="' . route('produits.store') . '"', false)
            ->assertSee('enctype="multipart/form-data"', false);
        foreach (['nom', 'categorie', 'description', 'prix_vente', 'prix_achat', 'quantite_stock', 'stock_minimum', 'boutique_id', 'fournisseur_id', 'image'] as $champ) {
            $response->assertSee('name="' . $champ . '"', false);
        }
        $response->assertSee('type="file"', false)
            ->assertSee('value="Robe &lt;b&gt;X&lt;/b&gt;"', false)
            ->assertSee('Le prix de vente est obligatoire.')
            ->assertSee('Tissus &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertSee('id="marge-display"', false);
    }

    public function test_produits_edit_formulaire(): void
    {
        $response = $this->actingAs($this->owner)->get(route('produits.edit', $this->faible));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('action="' . route('produits.update', $this->faible) . '"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="_method" value="PUT"', false);
        foreach (['nom', 'categorie', 'description', 'prix_vente', 'prix_achat', 'quantite_stock', 'stock_minimum', 'boutique_id', 'image', 'actif'] as $champ) {
            $response->assertSee('name="' . $champ . '"', false);
        }
        $response->assertSee('value="Bazin &lt;b&gt;Riche&lt;/b&gt;"', false)
            ->assertDontSee('Bazin <b>Riche</b>', false)
            ->assertSee('value="Tissus &lt;b&gt;Wax&lt;/b&gt;" selected', false)
            ->assertSee('checked', false);
    }

    public function test_produits_show_proprietaire(): void
    {
        $response = $this->actingAs($this->owner)->get(route('produits.show', $this->faible));
        $this->assertGabarit($response);
        $response->assertDontSee('fas fa-', false)
            ->assertSee('Bazin &lt;b&gt;Riche&lt;/b&gt;', false)
            ->assertDontSee('Bazin <b>Riche</b>', false)
            ->assertSee('75 000')
            ->assertSee('33 000')
            ->assertSee('Stock faible')
            ->assertSee('Réception &lt;script&gt;x&lt;/script&gt;', false)
            ->assertSee('action="' . route('produits.ajuster-stock', $this->faible) . '"', false)
            ->assertSee("open-modal', 'ajuster-stock'", false)
            ->assertSee(route('produits.edit', $this->faible), false)
            ->assertSee("open-modal', 'supprimer-produit'", false);
    }

    public function test_produits_show_employe_lecture_seule(): void
    {
        $this->actingAs($this->employeLecture())->get(route('produits.show', $this->faible))
            ->assertOk()
            ->assertSee('Bazin &lt;b&gt;Riche&lt;/b&gt;', false)
            ->assertDontSee("open-modal', 'ajuster-stock'", false)
            ->assertDontSee(route('produits.edit', $this->faible), false)
            ->assertDontSee("open-modal', 'supprimer-produit'", false);
    }
}
