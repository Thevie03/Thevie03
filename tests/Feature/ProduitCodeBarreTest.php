<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Produit;
use App\Models\User;
use App\Support\CodeBarre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProduitCodeBarreTest extends TestCase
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
    }

    private function donnees(array $plus = []): array
    {
        return $plus + ['nom' => 'Pagne Wax', 'categorie' => 'Tissus', 'prix_vente' => 15000, 'quantite_stock' => 5,
            'stock_minimum' => 1, 'boutique_id' => $this->owner->boutique_id];
    }

    public function test_sans_code_un_ean13_est_genere(): void
    {
        $this->actingAs($this->owner)->post(route('produits.store'), $this->donnees())->assertSessionHasNoErrors();

        $this->assertTrue(CodeBarre::estEan13Valide(Produit::firstOrFail()->code_produit));
    }

    public function test_le_code_fabricant_scanne_est_conserve(): void
    {
        $this->actingAs($this->owner)->post(route('produits.store'), $this->donnees(['code_produit' => ' 3017620422003 ']))
            ->assertSessionHasNoErrors();

        $this->assertSame('3017620422003', Produit::firstOrFail()->code_produit);
    }

    public function test_un_code_deja_utilise_est_refuse(): void
    {
        Produit::factory()->create(['code_produit' => '3017620422003']);

        $this->actingAs($this->owner)->post(route('produits.store'), $this->donnees(['code_produit' => '3017620422003']))
            ->assertSessionHasErrors('code_produit');
    }

    public function test_un_code_avec_caracteres_interdits_est_refuse(): void
    {
        $this->actingAs($this->owner)->post(route('produits.store'), $this->donnees(['code_produit' => 'AB <script>']))
            ->assertSessionHasErrors('code_produit');
    }

    public function test_modification_du_code_et_code_vide_conserve_l_ancien(): void
    {
        $produit = Produit::factory()->create(['boutique_id' => $this->owner->boutique_id, 'user_id' => $this->owner->id, 'code_produit' => 'PRD-ANCIEN01']);

        $this->actingAs($this->owner)->put(route('produits.update', $produit), $this->donnees(['code_produit' => '4006381333931', 'actif' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertSame('4006381333931', $produit->fresh()->code_produit);

        // Champ vidé : on garde le code existant (pas de produit sans code-barres)
        $this->actingAs($this->owner)->put(route('produits.update', $produit), $this->donnees(['code_produit' => '', 'actif' => 1]))
            ->assertSessionHasNoErrors();
        $this->assertSame('4006381333931', $produit->fresh()->code_produit);
    }

    public function test_le_point_de_vente_connait_les_codes_des_produits_en_rupture(): void
    {
        Produit::factory()->create(['boutique_id' => $this->owner->boutique_id, 'user_id' => $this->owner->id,
            'nom' => 'Parfum Oud', 'code_produit' => 'PF-1088', 'quantite_stock' => 0, 'actif' => true]);
        Produit::factory()->create(['boutique_id' => $this->owner->boutique_id, 'user_id' => $this->owner->id,
            'nom' => 'Bazin', 'code_produit' => 'BZ-9042', 'quantite_stock' => 4, 'actif' => true]);

        $this->actingAs($this->owner)->get(route('ventes.pos'))
            ->assertOk()
            ->assertSee('data-code="bz-9042"', false)
            ->assertSee('Parfum Oud est en rupture de stock.');
    }

    public function test_le_formulaire_propose_le_champ_code_barres(): void
    {
        $this->actingAs($this->owner)->get(route('produits.create'))->assertSee('name="code_produit"', false);
    }

    public function test_le_formulaire_de_creation_affiche_un_code_deja_genere(): void
    {
        $html = $this->actingAs($this->owner)->get(route('produits.create'))->getContent();

        $this->assertMatchesRegularExpression('/name="code_produit" id="code_produit"\s+value="(2\d{12})"/', $html);
        preg_match('/name="code_produit" id="code_produit"\s+value="(\d{13})"/', $html, $m);
        $this->assertTrue(CodeBarre::estEan13Valide($m[1]));
    }

    public function test_l_ajout_rapide_du_point_de_vente_affiche_un_code_deja_genere(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.pos'))
            ->assertOk()
            ->assertSeeInOrder(['name="code_produit"', 'value="2'], false);
    }
}
