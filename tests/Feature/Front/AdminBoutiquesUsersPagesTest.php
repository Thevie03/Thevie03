<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\PaiementAbonnement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * Espace super admin : tableau de bord, gestion des boutiques et des commerçants (nouveau gabarit Tailwind).
 */
class AdminBoutiquesUsersPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $owner;
    private Boutique $boutique;
    private User $commercant;
    private Abonnement $abonnement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->super = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa <i>Owner</i>', 'telephone' => '0700000001']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id, 'nom' => 'Maison <b>Wax</b>',
            'adresse' => 'Cocody', 'devise' => 'FCFA', 'actif' => true]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        // Commerçant (rôle employe) avec un abonnement actif et un paiement
        $this->commercant = User::factory()->create(['role' => 'employe', 'name' => 'Koné <b>X</b>', 'email' => 'kone@test.local',
            'telephone' => '0102030405', 'boutique_id' => $this->boutique->id, 'actif' => true]);
        $this->abonnement = Abonnement::create(['user_id' => $this->commercant->id, 'type_abonnement' => 'mensuel',
            'date_debut' => now()->subDays(2), 'date_expiration' => now()->addDays(5), 'statut' => 'actif', 'montant' => 15000]);
        PaiementAbonnement::create(['abonnement_id' => $this->abonnement->id, 'user_id' => $this->commercant->id, 'montant' => 5000,
            'mode_paiement' => 'mobile_money', 'statut' => 'en_attente', 'date_paiement' => now()->subDay(), 'reference' => 'REF-<b>1</b>']);
    }

    private function erreurs(array $messages): array
    {
        return ['errors' => (new ViewErrorBag())->put('default', new MessageBag($messages))];
    }

    private function assertNouveauGabarit($response)
    {
        return $response->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('fas fa-', false)
            ->assertDontSee('bootstrap.', false)
            ->assertDontSee('form-control', false)
            ->assertDontSee('card-body', false);
    }

    // ---------- Accès ----------

    public function test_proprietaire_redirige_et_employe_refuse_sur_l_espace_admin(): void
    {
        $this->actingAs($this->owner)->get(route('admin.dashboard'))
            ->assertRedirect(route('dashboard'));
        $this->actingAs($this->owner)->get(route('admin.boutiques.index'))
            ->assertRedirect(route('dashboard'));

        $this->actingAs($this->commercant)->get(route('admin.users.index'))->assertForbidden();
    }

    // ---------- Tableau de bord ----------

    public function test_tableau_de_bord_super_admin(): void
    {
        $this->assertNouveauGabarit($this->actingAs($this->super)->get(route('admin.dashboard')))
            ->assertSee('Revenus plateforme')
            ->assertSee('Abonnements actifs')
            ->assertSee('id="graphique-abonnements"', false)
            ->assertSee('id="graphique-revenus"', false)
            ->assertSee('document.fonts.ready', false)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee('Maison &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee('Maison <b>Wax</b>', false)
            ->assertSee('Paiements en attente')
            ->assertSee('action="' . route('admin.paiements.confirmer', PaiementAbonnement::first()) . '"', false)
            ->assertSee(route('admin.users.create'), false)
            ->assertSee(route('admin.boutiques.index'), false);
    }

    // ---------- Boutiques ----------

    public function test_liste_boutiques_filtres_et_actions(): void
    {
        $response = $this->actingAs($this->super)->get(route('admin.boutiques.index', ['search' => 'Maison', 'actif' => '1']));

        $this->assertNouveauGabarit($response)
            ->assertSee('value="Maison"', false)
            ->assertSee('value="1" selected', false)
            ->assertSee('Maison &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee('Maison <b>Wax</b>', false)
            ->assertSee('Awa &lt;i&gt;Owner&lt;/i&gt;', false)
            ->assertSee(route('admin.boutiques.show', $this->boutique), false)
            ->assertSee(route('admin.boutiques.edit', $this->boutique), false)
            ->assertSee(route('admin.boutiques.supervision', $this->boutique->id), false)
            ->assertSee('action="' . route('admin.boutiques.toggle-actif', $this->boutique) . '"', false)
            ->assertSee(route('admin.boutiques.destroy', $this->boutique), false)
            ->assertSee("open-modal', 'supprimer-boutique'", false)
            ->assertSee('name="force"', false)
            ->assertSee('name="_method" value="DELETE"', false);

        $this->actingAs($this->super)->get(route('admin.boutiques.index', ['actif' => '0']))
            ->assertOk()
            ->assertSee('value="0" selected', false)
            ->assertSee('Aucune boutique');
    }

    public function test_creation_boutique_champs_et_generateur(): void
    {
        $response = $this->actingAs($this->super)->withSession($this->erreurs(['owner_email' => 'Cet email est déjà utilisé.']))
            ->get(route('admin.boutiques.create'));

        $this->assertNouveauGabarit($response)
            ->assertSee('action="' . route('admin.boutiques.store') . '"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Cet email est déjà utilisé.')
            ->assertSee('crypto.getRandomValues', false);

        foreach (['nom', 'adresse', 'telephone', 'email', 'devise', 'logo', 'owner_name', 'owner_email', 'owner_telephone',
            'owner_password', 'type_abonnement', 'montant_abonnement'] as $champ) {
            $response->assertSee('name="' . $champ . '"', false);
        }
        foreach (['mensuel', 'trimestriel', 'semestriel', 'annuel', 'acquisition_definitive'] as $type) {
            $response->assertSee('value="' . $type . '"', false);
        }
    }

    public function test_modification_boutique_champs_et_valeurs_echappees(): void
    {
        $response = $this->actingAs($this->super)->get(route('admin.boutiques.edit', $this->boutique));

        $this->assertNouveauGabarit($response)
            ->assertSee('action="' . route('admin.boutiques.update', $this->boutique) . '"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Maison &lt;b&gt;Wax&lt;/b&gt;"', false)
            ->assertDontSee('Maison <b>Wax</b>', false)
            ->assertSee('value="1" selected', false);

        foreach (['nom', 'adresse', 'telephone', 'email', 'devise', 'actif', 'logo', 'owner_name', 'owner_email',
            'owner_telephone', 'owner_password'] as $champ) {
            $response->assertSee('name="' . $champ . '"', false);
        }
    }

    public function test_detail_boutique_statistiques_et_suppression(): void
    {
        $response = $this->actingAs($this->super)->get(route('admin.boutiques.show', $this->boutique));

        $this->assertNouveauGabarit($response)
            ->assertSee('Maison &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee('Maison <b>Wax</b>', false)
            ->assertSee("Chiffre d'affaires")
            ->assertSee('Utilisateurs')
            ->assertSee(route('admin.boutiques.supervision', $this->boutique->id), false)
            ->assertSee(route('admin.boutiques.edit', $this->boutique), false)
            ->assertSee('action="' . route('admin.boutiques.destroy', $this->boutique) . '"', false)
            ->assertSee('name="force"', false);
    }

    public function test_detail_boutique_affiche_les_donnees_apres_refus_de_suppression(): void
    {
        $this->actingAs($this->super)->withSession(['boutique_data' => ['ventes' => 3, 'produits' => 0]])
            ->get(route('admin.boutiques.show', $this->boutique))
            ->assertOk()
            ->assertSee('Cette boutique contient des données')
            ->assertSee('Ventes : 3')
            ->assertDontSee('Produits : 0')
            ->assertSee('x-data="{ open: true }"', false);
    }

    // ---------- Commerçants ----------

    public function test_liste_commercants_filtres_et_actions(): void
    {
        $response = $this->actingAs($this->super)->get(route('admin.users.index', ['search' => 'Koné', 'statut' => 'actif']));

        $this->assertNouveauGabarit($response)
            ->assertSee('value="Koné"', false)
            ->assertSee('value="actif" selected', false)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee(route('admin.users.show', $this->commercant), false)
            ->assertSee(route('admin.users.edit', $this->commercant), false)
            ->assertSee('action="' . route('admin.users.suspend', $this->commercant) . '"', false)
            ->assertSee(str_replace('/', '\/', route('admin.users.reset-password', $this->commercant)), false)
            ->assertSee(route('admin.users.destroy', $this->commercant), false)
            ->assertSee(route('admin.boutiques.supervision', $this->boutique->id), false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('crypto.getRandomValues', false)
            ->assertSee('Suspendre');

        $this->actingAs($this->super)->get(route('admin.users.index', ['statut' => 'inactif']))
            ->assertOk()
            ->assertSee('value="inactif" selected', false)
            ->assertSee('Aucun commerçant');
    }

    public function test_creation_commercant_champs(): void
    {
        $response = $this->actingAs($this->super)->withSession($this->erreurs(['email' => 'Email déjà pris.']))
            ->get(route('admin.users.create'));

        $this->assertNouveauGabarit($response)
            ->assertSee('action="' . route('admin.users.store') . '"', false)
            ->assertSee('Email déjà pris.');

        foreach (['name', 'email', 'telephone', 'password', 'password_confirmation', 'boutique_nom', 'boutique_adresse',
            'devise', 'type_abonnement', 'montant', 'date_debut', 'date_expiration'] as $champ) {
            $response->assertSee('name="' . $champ . '"', false);
        }
    }

    public function test_creation_commercant_fonctionne_toujours(): void
    {
        $this->actingAs($this->super)->post(route('admin.users.store'), [
            'name' => 'Nouveau', 'email' => 'nouveau@test.local', 'telephone' => '0700', 'password' => 'secret123',
            'password_confirmation' => 'secret123', 'boutique_nom' => 'Boutique N', 'devise' => 'FCFA',
            'type_abonnement' => 'mensuel', 'montant' => 10000, 'date_debut' => now()->format('Y-m-d'),
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('boutiques', ['nom' => 'Boutique N']);
    }

    public function test_modification_commercant_champs(): void
    {
        $response = $this->actingAs($this->super)->get(route('admin.users.edit', $this->commercant));

        $this->assertNouveauGabarit($response)
            ->assertSee('action="' . route('admin.users.update', $this->commercant) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Koné &lt;b&gt;X&lt;/b&gt;"', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee('value="FCFA" selected', false);

        foreach (['name', 'email', 'telephone', 'actif', 'password', 'password_confirmation', 'boutique_nom',
            'boutique_adresse', 'devise'] as $champ) {
            $response->assertSee('name="' . $champ . '"', false);
        }
    }

    public function test_detail_commercant_actions_et_abonnements(): void
    {
        $response = $this->actingAs($this->super)->get(route('admin.users.show', $this->commercant));

        $this->assertNouveauGabarit($response)
            ->assertSee('Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee('action="' . route('admin.users.suspend', $this->commercant) . '"', false)
            ->assertSee('action="' . route('admin.users.reset-password', $this->commercant) . '"', false)
            ->assertSee('action="' . route('admin.users.abonnements.store', $this->commercant) . '"', false)
            ->assertSee('action="' . route('admin.abonnements.update', $this->abonnement) . '"', false)
            ->assertSee('action="' . route('admin.abonnements.paiements.store', $this->abonnement) . '"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('crypto.getRandomValues', false)
            ->assertSee('REF-&lt;b&gt;1&lt;/b&gt;', false)
            ->assertSee('id="abonnements"', false)
            ->assertSee('Suspendre');

        foreach (['montant', 'mode_paiement', 'date_paiement', 'reference', 'notes', 'statut', 'type_abonnement',
            'date_debut', 'date_expiration', 'password', 'password_confirmation'] as $champ) {
            $response->assertSee('name="' . $champ . '"', false);
        }
    }

    public function test_detail_commercant_suspendu_propose_la_reactivation(): void
    {
        $this->commercant->update(['actif' => false]);

        $this->actingAs($this->super)->get(route('admin.users.show', $this->commercant))
            ->assertOk()
            ->assertSee('Réactiver');
    }

    public function test_fenetre_abonnement_rouverte_pour_toute_erreur_de_son_formulaire(): void
    {
        // Erreur sur date_expiration, envoyée par la fenêtre d'abonnement : la fenêtre se rouvre avec le message
        $this->actingAs($this->super)
            ->withSession($this->erreurs(['date_expiration' => "La date d'expiration doit suivre la date de début."])
                + ['_old_input' => ['_formulaire' => 'abonnement', 'montant' => '777000']])
            ->get(route('admin.users.show', $this->commercant))
            ->assertOk()
            ->assertSee('name="_formulaire" value="abonnement"', false)
            ->assertSee('x-data="{ open: true }"', false)
            ->assertSee("La date d'expiration doit suivre la date de début.");

        $html = $this->actingAs($this->super)
            ->withSession($this->erreurs(['date_expiration' => 'x']) + ['_old_input' => ['_formulaire' => 'abonnement', 'montant' => '777000']])
            ->get(route('admin.users.show', $this->commercant))->getContent();
        $this->assertMatchesRegularExpression('/id="abonnement-montant"\s+value="777000"/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="paiement-montant"\s+value="777000"/', $html);
    }

    public function test_erreur_du_paiement_ne_rouvre_pas_la_fenetre_abonnement_et_garde_le_montant(): void
    {
        $this->actingAs($this->super)
            ->withSession($this->erreurs(['montant' => 'Montant invalide.'])
                + ['_old_input' => ['_formulaire' => 'paiement', 'montant' => '4321']])
            ->get(route('admin.users.show', $this->commercant))
            ->assertOk()
            ->assertDontSee('x-data="{ open: true }"', false);

        $html = $this->actingAs($this->super)
            ->withSession($this->erreurs(['montant' => 'x']) + ['_old_input' => ['_formulaire' => 'paiement', 'montant' => '4321']])
            ->get(route('admin.users.show', $this->commercant))->getContent();
        $this->assertMatchesRegularExpression('/id="paiement-montant"\s+value="4321"/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="abonnement-montant"\s+value="4321"/', $html);
    }
}
