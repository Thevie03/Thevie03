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

/**
 * Une même vente (même panier, même uuid) ne doit être enregistrée qu'une fois,
 * qu'elle arrive par le formulaire en ligne ou par la file hors ligne.
 */
class VenteIdempotenceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;
    private Produit $produit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $this->produit = Produit::factory()->create([
            'nom' => 'Pagne Wax',
            'prix_vente' => 5000,
            'quantite_stock' => 10,
            'boutique_id' => $this->boutique->id,
            'user_id' => $this->owner->id,
            'actif' => true,
        ]);
    }

    private function formulaire(array $surcharges = []): array
    {
        return array_merge([
            'produits' => [['id' => $this->produit->id, 'quantite' => 2]],
            'remise' => 0,
            'client_id' => '',
            'notes' => '',
            'paiements' => [['mode' => 'especes', 'montant' => 10000]],
        ], $surcharges);
    }

    public function test_le_meme_uuid_envoye_deux_fois_ne_cree_qu_une_vente(): void
    {
        $uuid = (string) Str::uuid();

        $premiere = $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]));
        $vente = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $uuid)->firstOrFail();
        $premiere->assertRedirect(route('ventes.show', $vente));
        $this->assertNull($vente->numero_provisoire);

        $seconde = $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]));

        $seconde->assertRedirect(route('ventes.show', $vente))
            ->assertSessionHas('info', 'Cette vente était déjà enregistrée.');
        $this->assertSame(1, Vente::withoutGlobalScopes()->count());
        $this->assertSame(8, $this->produit->fresh()->quantite_stock);
    }

    public function test_la_vente_enregistree_signale_son_uuid_pour_effacer_le_panier_sauvegarde(): void
    {
        $uuid = (string) Str::uuid();

        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]))
            ->assertSessionHas('vente_uuid_enregistree', $uuid);

        // Second envoi du même panier : la vente existe, le panier sauvegardé doit aussi être effacé
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]))
            ->assertSessionHas('vente_uuid_enregistree', $uuid);
    }

    public function test_sans_uuid_ou_en_erreur_aucun_uuid_n_est_signale(): void
    {
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire())
            ->assertSessionMissing('vente_uuid_enregistree');

        // Stock insuffisant : le panier revient au point de vente avec son uuid, il ne doit pas être effacé
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire([
            'uuid_hors_ligne' => (string) Str::uuid(),
            'produits' => [['id' => $this->produit->id, 'quantite' => 99]],
            'paiements' => [['mode' => 'especes', 'montant' => 495000]],
        ]))->assertSessionHas('error')->assertSessionMissing('vente_uuid_enregistree');
    }

    public function test_la_page_suivante_efface_le_panier_sauvegarde_du_uuid_signale(): void
    {
        $uuid = (string) Str::uuid();
        // Parcours réel : la redirection après l'enregistrement mène à la fiche, qui porte le crochet d'effacement
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]));
        $vente = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $uuid)->firstOrFail();

        $this->actingAs($this->owner)->get(route('ventes.show', $vente))
            ->assertOk()
            ->assertSee('data-vente-uuid-enregistree="' . $uuid . '"', false)
            ->assertSee("localStorage.removeItem('vente_pos_panier_encours')", false);

        // Message flash consommé : la page suivante ne porte plus le crochet
        $this->actingAs($this->owner)->get(route('ventes.show', $vente))
            ->assertOk()
            ->assertDontSee('data-vente-uuid-enregistree', false);

        // Si la fiche n'a pas pu s'afficher (coupure), le point de vente rechargé porte le crochet
        // avant sa propre restauration du panier
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]));
        $html = $this->actingAs($this->owner)->get(route('ventes.pos'))
            ->assertOk()
            ->assertSee('data-vente-uuid-enregistree="' . $uuid . '"', false)
            ->getContent();
        $this->assertLessThan(strpos($html, 'const STORAGE_KEY'), strpos($html, 'data-vente-uuid-enregistree'));
    }

    public function test_la_vente_en_ligne_sans_uuid_fonctionne_toujours(): void
    {
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire())
            ->assertSessionHas('success');

        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire())
            ->assertSessionHas('success');

        $this->assertSame(2, Vente::withoutGlobalScopes()->count());
        $this->assertSame(0, Vente::withoutGlobalScopes()->whereNotNull('uuid_hors_ligne')->count());
        $this->assertSame(6, $this->produit->fresh()->quantite_stock);
    }

    public function test_un_uuid_invalide_est_refuse(): void
    {
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => 'pas-un-uuid']))
            ->assertSessionHasErrors('uuid_hors_ligne');

        $this->assertSame(0, Vente::withoutGlobalScopes()->count());
    }

    public function test_l_uuid_d_un_autre_utilisateur_ne_redirige_pas_vers_sa_vente(): void
    {
        $uuid = (string) Str::uuid();
        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id]);
        $this->actingAs($employe)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]));
        $vente = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $uuid)->firstOrFail();

        $reponse = $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]));

        $reponse->assertSessionHas('error');
        $this->assertNotSame(route('ventes.show', $vente), $reponse->headers->get('Location'));
        $this->assertSame(1, Vente::withoutGlobalScopes()->count());
        $this->assertSame(8, $this->produit->fresh()->quantite_stock);
    }

    public function test_la_file_hors_ligne_renvoie_la_vente_en_ligne_du_meme_panier(): void
    {
        $uuid = (string) Str::uuid();
        $this->actingAs($this->owner)->post(route('ventes.store'), $this->formulaire(['uuid_hors_ligne' => $uuid]));
        $vente = Vente::withoutGlobalScopes()->where('uuid_hors_ligne', $uuid)->firstOrFail();

        $reponse = $this->actingAs($this->owner)->postJson(route('ventes.hors-ligne.store'), [
            'uuid' => $uuid,
            'numero_provisoire' => 'HL-0001',
            'vendu_le' => now()->toIso8601String(),
            'vendeur_id' => $this->owner->id,
            'lignes' => [['produit_id' => $this->produit->id, 'nom' => 'Pagne Wax', 'prix_unitaire' => 5000, 'quantite' => 2]],
            'paiements' => [['mode' => 'especes', 'montant' => 10000]],
        ]);

        $reponse->assertOk()->assertJson([
            'uuid' => $uuid,
            'numero_vente' => $vente->numero_vente,
            'a_verifier' => false,
        ]);
        $this->assertSame(1, Vente::withoutGlobalScopes()->count());
        $this->assertSame(8, $this->produit->fresh()->quantite_stock);
    }
}
