<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EtiquettesCodeBarreTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Produit $produit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $boutique->id]);
        $this->owner = $this->owner->fresh();
        $this->produit = Produit::factory()->create([
            'boutique_id' => $boutique->id, 'user_id' => $this->owner->id,
            'nom' => 'Pagne Wax', 'code_produit' => '4006381333931',
        ]);
    }

    public function test_la_fiche_produit_dessine_le_code_barres(): void
    {
        $this->actingAs($this->owner)->get(route('produits.show', $this->produit))
            ->assertOk()
            ->assertSee('data-code-barre="4006381333931"', false)
            ->assertSee('data-format="EAN13"', false)
            ->assertSee(route('produits.etiquettes', $this->produit), false);
    }

    public function test_la_page_etiquettes_repete_le_code_selon_la_quantite(): void
    {
        $reponse = $this->actingAs($this->owner)->get(route('produits.etiquettes', [$this->produit, 'quantite' => 3]))->assertOk();

        $this->assertSame(3, substr_count($reponse->getContent(), 'data-code-barre="4006381333931"'));
        $reponse->assertSee('Pagne Wax');
    }

    public function test_la_quantite_est_bornee(): void
    {
        $reponse = $this->actingAs($this->owner)->get(route('produits.etiquettes', [$this->produit, 'quantite' => 100000]))->assertOk();

        $this->assertSame(200, substr_count($reponse->getContent(), 'data-code-barre="4006381333931"'));
    }

    public function test_un_autre_proprietaire_ne_peut_pas_imprimer_les_etiquettes(): void
    {
        $autre = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $autre->id]);
        $autre->update(['boutique_id' => $boutique->id]);

        $statut = $this->actingAs($autre->fresh())->get(route('produits.etiquettes', $this->produit))->status();
        $this->assertContains($statut, [403, 404]);
    }
}
