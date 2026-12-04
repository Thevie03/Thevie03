<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class VenteHorsLigneRouteTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;
    private User $employe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        // Le middleware d'abonnement vérifie l'abonnement du propriétaire pour les employés
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);
        $this->employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id]);
    }

    private function produit(?int $boutiqueId = null): Produit
    {
        return Produit::factory()->create([
            'nom' => 'Pagne Wax',
            'prix_vente' => 5000,
            'quantite_stock' => 10,
            'boutique_id' => $boutiqueId ?? $this->boutique->id,
            'user_id' => $this->owner->id,
            'actif' => true,
        ]);
    }

    private function corps(User $vendeur, Produit $produit, array $surcharges = []): array
    {
        return array_merge([
            'uuid' => (string) Str::uuid(),
            'numero_provisoire' => 'HL-0001',
            'vendu_le' => now()->subHour()->toIso8601String(),
            'vendeur_id' => $vendeur->id,
            'client_id' => null,
            'remise' => 0,
            'notes' => null,
            'lignes' => [['produit_id' => $produit->id, 'nom' => $produit->nom, 'prix_unitaire' => 5000, 'quantite' => 2]],
            'paiements' => [['mode' => 'especes', 'montant' => 10000]],
        ], $surcharges);
    }

    public function test_le_proprietaire_enregistre_une_vente_hors_ligne(): void
    {
        $produit = $this->produit();

        $reponse = $this->actingAs($this->owner)->postJson(route('ventes.hors-ligne.store'), $corps = $this->corps($this->owner, $produit));

        $vente = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $corps['uuid'])->firstOrFail();
        $reponse->assertOk()->assertJson([
            'uuid' => $corps['uuid'],
            'numero_vente' => $vente->numero_vente,
            'a_verifier' => false,
        ]);
        $this->assertNotEmpty($vente->numero_vente);
        $this->assertSame(8, $produit->fresh()->quantite_stock);
    }

    public function test_un_employe_de_la_meme_boutique_enregistre_une_vente(): void
    {
        $produit = $this->produit();

        $reponse = $this->actingAs($this->employe)->postJson(route('ventes.hors-ligne.store'), $corps = $this->corps($this->employe, $produit));

        $reponse->assertOk()->assertJsonStructure(['uuid', 'numero_vente', 'a_verifier']);
        $vente = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $corps['uuid'])->firstOrFail();
        $this->assertSame($this->employe->id, (int) $vente->user_id);
        $this->assertSame(8, $produit->fresh()->quantite_stock);
    }

    public function test_un_envoi_repete_ne_cree_pas_de_doublon(): void
    {
        $produit = $this->produit();
        $corps = $this->corps($this->owner, $produit);

        $this->actingAs($this->owner)->postJson(route('ventes.hors-ligne.store'), $corps)->assertOk();
        $this->actingAs($this->owner)->postJson(route('ventes.hors-ligne.store'), $corps)->assertOk();

        $this->assertSame(1, Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $corps['uuid'])->count());
        $this->assertSame(8, $produit->fresh()->quantite_stock);
    }

    public function test_un_autre_vendeur_id_est_refuse_en_403(): void
    {
        $produit = $this->produit();

        $this->actingAs($this->employe)->postJson(route('ventes.hors-ligne.store'), $this->corps($this->owner, $produit))
            ->assertForbidden()
            ->assertJsonStructure(['message']);

        $this->assertSame(0, Vente::withoutGlobalScopes()->count());
    }

    public function test_un_produit_d_une_autre_boutique_est_refuse_en_409(): void
    {
        $autreProprio = User::factory()->create(['role' => 'admin']);
        $autreBoutique = Boutique::factory()->create(['owner_id' => $autreProprio->id]);
        $etranger = $this->produit($autreBoutique->id);

        $this->actingAs($this->owner)->postJson(route('ventes.hors-ligne.store'), $this->corps($this->owner, $etranger))
            ->assertStatus(409)
            ->assertJsonStructure(['message']);

        $this->assertSame(10, $etranger->fresh()->quantite_stock);
    }

    public function test_sans_lignes_la_structure_est_refusee_en_422(): void
    {
        $corps = $this->corps($this->owner, $this->produit());
        unset($corps['lignes']);

        $this->actingAs($this->owner)->postJson(route('ventes.hors-ligne.store'), $corps)
            ->assertStatus(422)
            ->assertJsonValidationErrors('lignes');
    }

    public function test_un_invite_est_redirige_et_un_invite_json_recoit_401(): void
    {
        $this->post(route('ventes.hors-ligne.store'), [])->assertRedirect(route('login'));
        $this->postJson(route('ventes.hors-ligne.store'), [])->assertUnauthorized();
        $this->getJson(route('ventes.hors-ligne.jeton'))->assertUnauthorized();
    }

    public function test_le_jeton_est_renvoye(): void
    {
        $this->actingAs($this->employe)->getJson(route('ventes.hors-ligne.jeton'))
            ->assertOk()
            ->assertJson(['jeton' => csrf_token(), 'utilisateur_id' => $this->employe->id]);
    }
}
