<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VenteVerificationTest extends TestCase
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
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);
        $this->employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id]);
    }

    private function vente(array $attrs = []): Vente
    {
        return Vente::factory()->create(array_merge([
            'boutique_id' => $this->boutique->id,
            'user_id' => $this->employe->id,
        ], $attrs));
    }

    private function venteAVerifier(): Vente
    {
        return $this->vente([
            'a_verifier' => true,
            'motifs_verification' => ['Stock insuffisant pour Pagne Wax', 'Prix modifié depuis la vente'],
            'numero_provisoire' => 'HL-0003',
        ]);
    }

    public function test_le_filtre_ne_liste_que_les_ventes_a_verifier(): void
    {
        $aVerifier = $this->venteAVerifier();
        $normale = $this->vente();

        $reponse = $this->actingAs($this->owner)->get(route('ventes.index', ['a_verifier' => 1]));

        $reponse->assertOk()->assertSee($aVerifier->numero_vente)->assertDontSee($normale->numero_vente);
    }

    public function test_sans_filtre_les_deux_sont_listees_et_le_badge_apparait(): void
    {
        $aVerifier = $this->venteAVerifier();
        $normale = $this->vente();

        $this->actingAs($this->owner)->get(route('ventes.index'))
            ->assertOk()
            ->assertSee($aVerifier->numero_vente)
            ->assertSee($normale->numero_vente)
            ->assertSee('À vérifier');
    }

    public function test_la_fiche_affiche_les_motifs_et_le_bouton(): void
    {
        $vente = $this->venteAVerifier();

        $this->actingAs($this->owner)->get(route('ventes.show', $vente))
            ->assertOk()
            ->assertSee('Stock insuffisant pour Pagne Wax')
            ->assertSee('Prix modifié depuis la vente')
            ->assertSee('Hors ligne : HL-0003')
            ->assertSee('Marquer comme vérifiée');
    }

    public function test_un_employe_ne_voit_pas_le_bouton(): void
    {
        $vente = $this->venteAVerifier();

        $this->actingAs($this->employe)->get(route('ventes.show', $vente))
            ->assertOk()
            ->assertSee('Stock insuffisant pour Pagne Wax')
            ->assertDontSee('Marquer comme vérifiée');
    }

    public function test_le_proprietaire_marque_la_vente_comme_verifiee(): void
    {
        $vente = $this->venteAVerifier();

        $this->actingAs($this->owner)->patch(route('ventes.verifier', $vente))
            ->assertRedirect(route('ventes.show', $vente))
            ->assertSessionHas('success', 'Vente marquée comme vérifiée.');

        $vente = $vente->fresh();
        $this->assertFalse($vente->a_verifier);
        $this->assertSame($this->owner->id, (int) $vente->verifiee_par);
        $this->assertNotNull($vente->verifiee_le);
        $this->assertCount(2, $vente->motifs_verification);

        $this->actingAs($this->owner)->get(route('ventes.show', $vente))
            ->assertSee('Vérifiée par ' . $this->owner->name)
            ->assertSee($vente->verifiee_le->format('d/m/Y H:i'));
    }

    public function test_un_employe_recoit_403(): void
    {
        $vente = $this->venteAVerifier();

        $this->actingAs($this->employe)->patch(route('ventes.verifier', $vente))->assertForbidden();

        $this->assertTrue($vente->fresh()->a_verifier);
    }

    public function test_la_fiche_d_une_vente_hors_ligne_sans_anomalie_affiche_son_numero_provisoire(): void
    {
        $vente = $this->vente(['numero_provisoire' => 'HL-0007', 'uuid_hors_ligne' => (string) \Illuminate\Support\Str::uuid()]);

        $html = $this->actingAs($this->owner)->get(route('ventes.show', $vente))
            ->assertOk()
            ->assertSee('Hors ligne : HL-0007')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'Hors ligne : HL-0007'));
    }

    public function test_la_fiche_d_une_vente_a_verifier_n_affiche_le_numero_provisoire_qu_une_fois(): void
    {
        $vente = $this->venteAVerifier();

        $html = $this->actingAs($this->owner)->get(route('ventes.show', $vente))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'Hors ligne : HL-0003'));
    }

    public function test_la_recherche_trouve_une_vente_par_son_numero_provisoire(): void
    {
        $horsLigne = $this->venteAVerifier();
        $normale = $this->vente();

        $this->actingAs($this->owner)->get(route('ventes.index', ['recherche' => 'HL-0003']))
            ->assertOk()
            ->assertSee($horsLigne->numero_vente)
            ->assertDontSee($normale->numero_vente);
    }

    public function test_verifier_une_vente_deja_verifiee_ne_change_rien(): void
    {
        $premier = User::factory()->create(['role' => 'admin']);
        $le = now()->subDays(2)->startOfMinute();
        $vente = $this->vente([
            'a_verifier' => false,
            'numero_provisoire' => 'HL-0004',
            'verifiee_par' => $premier->id,
            'verifiee_le' => $le,
        ]);

        $this->actingAs($this->owner)->patch(route('ventes.verifier', $vente))
            ->assertRedirect(route('ventes.show', $vente))
            ->assertSessionHas('info', 'Cette vente est déjà vérifiée.');

        $vente = $vente->fresh();
        $this->assertSame($premier->id, (int) $vente->verifiee_par);
        $this->assertTrue($vente->verifiee_le->equalTo($le));
    }

    public function test_le_proprietaire_d_une_autre_boutique_ne_peut_pas_verifier(): void
    {
        $vente = $this->venteAVerifier();
        $autre = User::factory()->create(['role' => 'admin']);
        $autreBoutique = Boutique::factory()->create(['owner_id' => $autre->id]);
        $autre->update(['boutique_id' => $autreBoutique->id]);
        Abonnement::create(['user_id' => $autre->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $reponse = $this->actingAs($autre->fresh())->patch(route('ventes.verifier', $vente));

        $this->assertContains($reponse->getStatusCode(), [403, 404]);
        $this->assertTrue($vente->fresh()->a_verifier);
    }
}
