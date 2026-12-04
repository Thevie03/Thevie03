<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Depense;
use App\Models\Permission;
use App\Models\Produit;
use App\Models\User;
use App\Models\Vente;
use App\Models\VenteDetail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RapportsEmployesPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;
    private User $employe;
    private Vente $vente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa Diallo']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id, 'nom' => 'Boutique <i>Awa</i>', 'actif' => true]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $this->employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id,
            'name' => 'Koné <b>Ali</b>', 'telephone' => '0700000000', 'actif' => true]);

        $produit = Produit::factory()->create(['boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id,
            'nom' => 'Robe <b>Brodée</b>', 'categorie' => 'Robes', 'prix_achat' => 40000, 'prix_vente' => 75000,
            'quantite_stock' => 2, 'stock_minimum' => 5]);

        $this->vente = Vente::create(['user_id' => $this->employe->id, 'boutique_id' => $this->boutique->id,
            'total' => 150000, 'remise' => 0, 'total_final' => 150000, 'montant_paye' => 150000, 'solde_restant' => 0,
            'statut_paiement' => 'complet', 'mode_paiement' => 'especes']);
        VenteDetail::create(['vente_id' => $this->vente->id, 'produit_id' => $produit->id, 'quantite' => 2,
            'prix_unitaire' => 75000, 'sous_total' => 150000]);

        Depense::create(['description' => 'Loyer <b>Mars</b>', 'categorie' => 'Loyer', 'montant' => 50000,
            'boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'date_depense' => now()->toDateString()]);
    }

    private function periode(array $extra = []): array
    {
        return ['date_debut' => now()->startOfMonth()->toDateString(), 'date_fin' => now()->toDateString()] + $extra;
    }

    private function permission(string $module, string $action): Permission
    {
        return Permission::firstOrCreate(['nom' => "$module.$action"], ['module' => $module, 'action' => $action, 'description' => 'Test', 'active' => true]);
    }

    private function assertGabarit($reponse)
    {
        return $reponse->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('fas fa-', false)
            ->assertDontSee('bootstrap.', false);
    }

    // ---------------------------------------------------------------- Rapports

    public function test_rapports_index_formulaires_et_graphique(): void
    {
        $this->assertGabarit($this->actingAs($this->owner)->get(route('rapports.index')))
            ->assertSee('action="' . route('rapports.ventes') . '"', false)
            ->assertSee('action="' . route('rapports.stock') . '"', false)
            ->assertSee('action="' . route('rapports.depenses') . '"', false)
            ->assertSee('action="' . route('rapports.financier') . '"', false)
            ->assertSee('name="type_rapport"', false)
            ->assertSee('value="mensuel"', false)
            ->assertSee('name="stock_faible"', false)
            ->assertSee('name="categorie"', false)
            ->assertSee('name="export_pdf"', false)
            ->assertSee('id="graphique-30-jours"', false)
            ->assertSee('150 000');
    }

    public function test_rapports_index_financier_masque_pour_un_employe(): void
    {
        $this->employe->permissions()->attach($this->permission('rapports', 'read')->id);

        $this->assertGabarit($this->actingAs($this->employe)->get(route('rapports.index')))
            ->assertSee('action="' . route('rapports.ventes') . '"', false)
            ->assertDontSee('action="' . route('rapports.financier') . '"', false);

        $this->actingAs($this->employe)->get(route('rapports.financier', $this->periode()))->assertForbidden();
    }

    public function test_rapport_des_ventes(): void
    {
        $params = $this->periode(['type_rapport' => 'mensuel']);
        $this->assertGabarit($this->actingAs($this->owner)->get(route('rapports.ventes', $params)))
            ->assertSee('Robe &lt;b&gt;Brodée&lt;/b&gt;', false)
            ->assertDontSee('Robe <b>Brodée</b>', false)
            ->assertSee($this->vente->numero_vente)
            ->assertSee('150 000')
            ->assertSee('Espèces')
            ->assertSee('export_pdf=1', false)
            ->assertSee(route('rapports.index'), false);
    }

    public function test_rapport_du_stock(): void
    {
        $this->assertGabarit($this->actingAs($this->owner)->get(route('rapports.stock', ['categorie' => 'Robes'])))
            ->assertSee('Robe &lt;b&gt;Brodée&lt;/b&gt;', false)
            ->assertDontSee('Robe <b>Brodée</b>', false)
            ->assertSee('80 000')
            ->assertSee('Stock faible')
            ->assertSee('export_pdf=1', false)
            ->assertSee('categorie=Robes', false);
    }

    public function test_rapport_des_depenses(): void
    {
        $this->assertGabarit($this->actingAs($this->owner)->get(route('rapports.depenses', $this->periode())))
            ->assertSee('Loyer &lt;b&gt;Mars&lt;/b&gt;', false)
            ->assertDontSee('Loyer <b>Mars</b>', false)
            ->assertSee('50 000')
            ->assertSee('export_pdf=1', false);
    }

    public function test_rapport_financier_proprietaire(): void
    {
        $this->assertGabarit($this->actingAs($this->owner)->get(route('rapports.financier', $this->periode())))
            ->assertSee('Boutique &lt;i&gt;Awa&lt;/i&gt;', false)
            ->assertDontSee('Boutique <i>Awa</i>', false)
            ->assertSee('100 000')
            ->assertSee('export_pdf=1', false)
            ->assertDontSee('id="graphique-comparaison"', false);
    }

    public function test_rapport_financier_super_admin_compare_les_boutiques(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);
        Boutique::factory()->create(['nom' => 'Seconde boutique', 'actif' => true]);

        $this->assertGabarit($this->actingAs($admin)->get(route('rapports.financier', $this->periode())))
            ->assertSee('Seconde boutique')
            ->assertSee('id="graphique-comparaison"', false);
    }

    // ---------------------------------------------------------------- Employés

    public function test_employes_liste_filtres_et_actions(): void
    {
        $this->assertGabarit($this->actingAs($this->owner)->get(route('employes.index', ['search' => 'Koné', 'statut' => 'actif'])))
            ->assertSee('value="Koné"', false)
            ->assertSee('value="actif" selected', false)
            ->assertSee('Koné &lt;b&gt;Ali&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>Ali</b>', false)
            ->assertSee(route('employes.create'), false)
            ->assertSee(route('employes.edit', $this->employe), false)
            ->assertSee(route('employes.permissions', $this->employe), false)
            ->assertSee(route('employes.toggle-status', $this->employe), false)
            ->assertSee("open-modal', 'supprimer-employe'", false);
    }

    public function test_employes_liste_pas_d_action_de_modification_sur_son_propre_compte(): void
    {
        $this->actingAs($this->owner)->get(route('employes.index'))
            ->assertOk()
            ->assertSee('Awa Diallo')
            ->assertDontSee(route('employes.edit', $this->owner), false)
            ->assertDontSee(route('employes.permissions', $this->owner), false)
            ->assertDontSee(route('employes.toggle-status', $this->owner), false);
    }

    public function test_employes_inaccessible_a_un_employe(): void
    {
        $this->actingAs($this->employe)->get(route('employes.index'))->assertForbidden();
    }

    public function test_creation_employe_proprietaire(): void
    {
        $permission = $this->permission('produits', 'read');

        $this->assertGabarit($this->actingAs($this->owner)->get(route('employes.create')))
            ->assertSee('action="' . route('employes.store') . '"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="telephone"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('type="hidden" name="boutique_id" value="' . $this->boutique->id . '"', false)
            ->assertSee('type="hidden" name="role" value="employe"', false)
            ->assertSee('name="permissions[]" value="' . $permission->id . '"', false)
            ->assertSee('1/2')
            ->assertDontSee('name="role" id="role"', false);
    }

    public function test_creation_employe_limite_atteinte(): void
    {
        User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id]);

        $this->actingAs($this->owner)->get(route('employes.create'))
            ->assertOk()
            ->assertSee('Limite atteinte')
            ->assertSee('2/2')
            ->assertSee('disabled="disabled"', false);
    }

    public function test_creation_employe_super_admin_choisit_le_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);

        $this->assertGabarit($this->actingAs($admin)->get(route('employes.create')))
            ->assertSee('name="role"', false)
            ->assertSee('value="admin"', false)
            ->assertSee('name="boutique_id"', false)
            ->assertDontSee('type="hidden" name="role"', false);
    }

    public function test_creation_employe_erreurs_et_saisie_conservees(): void
    {
        $this->actingAs($this->owner)
            ->withSession([
                'errors' => (new \Illuminate\Support\ViewErrorBag())->put('default', new \Illuminate\Support\MessageBag(['email' => 'Cet email est déjà utilisé.'])),
                '_old_input' => ['name' => 'Nouvel <b>employé</b>'],
            ])
            ->get(route('employes.create'))
            ->assertSee('Cet email est déjà utilisé.')
            ->assertSee('value="Nouvel &lt;b&gt;employé&lt;/b&gt;"', false);
    }

    public function test_modification_employe(): void
    {
        $permission = $this->permission('produits', 'read');
        $this->employe->permissions()->attach($permission->id);

        $this->assertGabarit($this->actingAs($this->owner)->get(route('employes.edit', $this->employe)))
            ->assertSee('action="' . route('employes.update', $this->employe) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Koné &lt;b&gt;Ali&lt;/b&gt;"', false)
            ->assertSee('name="telephone"', false)
            ->assertSee('name="boutique_id"', false)
            ->assertSee('name="actif"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="permissions[]" value="' . $permission->id . '"', false)
            ->assertSee('id="permission_' . $permission->id . '" checked', false);
    }

    public function test_modification_employe_enregistre_le_statut_actif(): void
    {
        $this->actingAs($this->owner)->put(route('employes.update', $this->employe), [
            'name' => 'Ali', 'email' => $this->employe->email, 'telephone' => '0700000000',
            'boutique_id' => $this->boutique->id, 'role' => 'employe', 'actif' => '1',
        ])->assertRedirect(route('employes.index'));

        $this->assertTrue((bool) $this->employe->fresh()->actif);
    }

    public function test_profil_employe(): void
    {
        // Le contrôleur utilise MONTH()/YEAR() (MySQL) : la vue est testée directement
        $this->actingAs($this->owner);
        $vue = $this->view('employes.show', [
            'employe' => $this->employe,
            'stats' => ['total_ventes' => 1, 'chiffre_affaires' => 150000, 'moyenne_vente' => 150000, 'derniere_vente' => $this->vente],
            'ventesRecentes' => collect([$this->vente->load('boutique')]),
            'ventesParMois' => collect([(object) ['mois' => 3, 'annee' => 2026, 'nombre_ventes' => 1, 'chiffre_affaires' => 150000]]),
        ]);

        $vue->assertSee('Koné &lt;b&gt;Ali&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>Ali</b>', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('fas fa-', false)
            ->assertSee('150 000')
            ->assertSee($this->vente->numero_vente)
            ->assertSee('Mars 2026')
            ->assertSee(route('employes.edit', $this->employe), false)
            ->assertSee(route('employes.toggle-status', $this->employe), false);

        // Profil de son propre compte (administrateur) : pas d'action refusée par le contrôleur
        $this->view('employes.show', [
            'employe' => $this->owner,
            'stats' => ['total_ventes' => 0, 'chiffre_affaires' => 0, 'moyenne_vente' => null, 'derniere_vente' => null],
            'ventesRecentes' => collect(),
            'ventesParMois' => collect(),
        ])->assertDontSee(route('employes.edit', $this->owner), false)
            ->assertDontSee(route('employes.toggle-status', $this->owner), false);
    }

    public function test_permissions_employe(): void
    {
        $permission = $this->permission('ventes', 'create');
        $this->employe->permissions()->attach($permission->id);

        $this->assertGabarit($this->actingAs($this->owner)->get(route('employes.permissions', $this->employe)))
            ->assertSee('action="' . route('employes.update-permissions', $this->employe) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="permissions[]" value="' . $permission->id . '"', false)
            ->assertSee('id="permission_' . $permission->id . '" checked', false)
            ->assertSee('Koné &lt;b&gt;Ali&lt;/b&gt;', false);
    }

    public function test_ventes_employe_filtres_conserves(): void
    {
        $this->assertGabarit($this->actingAs($this->owner)->get(route('employes.ventes', [$this->employe, 'date_debut' => '2020-01-01', 'montant_min' => '1000'])))
            ->assertSee('value="2020-01-01"', false)
            ->assertSee('value="1000"', false)
            ->assertSee($this->vente->numero_vente)
            ->assertSee('Robe &lt;b&gt;Brodée&lt;/b&gt;', false)
            ->assertSee('150 000')
            ->assertSee(route('ventes.show', $this->vente), false);
    }
}
