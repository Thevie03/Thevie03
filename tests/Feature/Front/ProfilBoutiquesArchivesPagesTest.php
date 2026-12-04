<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Archive;
use App\Models\ArchiveTask;
use App\Models\Boutique;
use App\Models\ConditionAcceptation;
use App\Models\ParametreSysteme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ProfilBoutiquesArchivesPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $employe;
    private User $superAdmin;
    private Boutique $boutique;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa <b>Koné</b>']);
        $this->boutique = Boutique::factory()->create([
            'owner_id' => $this->owner->id,
            'nom' => 'Maison <b>Lumière</b>',
            'description' => 'Tissus <i>fins</i>',
            'theme_color' => 'green',
            'devise' => 'FCFA',
            'actif' => true,
        ]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $this->employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id])->fresh();
        $this->superAdmin = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL])->fresh();
    }

    private function erreurs(string $sac, array $messages): ViewErrorBag
    {
        return (new ViewErrorBag())->put($sac, new MessageBag($messages));
    }

    private function assertNouveauGabarit($reponse, string $layout = 'tw-app')
    {
        return $reponse->assertOk()
            ->assertSee('data-layout="' . $layout . '"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('fas fa-', false);
    }

    // ---------------------------------------------------------------- Profil

    public function test_profil_nouveau_gabarit_et_champs(): void
    {
        $r = $this->actingAs($this->owner)->withSession(['boutique_active' => $this->boutique->id])->get(route('profile.edit'));

        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('profile.update') . '"', false)
            ->assertSee('name="_method" value="patch"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('value="Awa &lt;b&gt;Koné&lt;/b&gt;"', false)
            ->assertDontSee('Awa <b>Koné</b>', false)
            ->assertSee('action="' . route('password.update') . '"', false)
            ->assertSee('name="_method" value="put"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false);
    }

    public function test_profil_theme_de_la_boutique_pour_le_proprietaire(): void
    {
        $r = $this->actingAs($this->owner)->withSession(['boutique_active' => $this->boutique->id])->get(route('profile.edit'));

        $r->assertSee('action="' . route('boutiques.update', $this->boutique) . '"', false)
            ->assertSee('name="theme_color"', false)
            ->assertSee('value="green" checked', false)
            ->assertSee('value="orange"', false)
            ->assertSee(route('boutiques.edit', $this->boutique), false)
            ->assertDontSee('<style', false);
    }

    public function test_profil_employe_sans_theme_mais_avec_zone_de_danger(): void
    {
        $r = $this->actingAs($this->employe)->get(route('profile.edit'));

        $this->assertNouveauGabarit($r)
            ->assertDontSee('name="theme_color"', false)
            ->assertSee('Zone de danger')
            ->assertSee('action="' . route('profile.destroy') . '"', false)
            ->assertSee("open-modal', 'supprimer-compte'", false);
    }

    public function test_profil_zone_de_danger_masquee_pour_proprietaire_et_super_admin(): void
    {
        $this->actingAs($this->owner)->get(route('profile.edit'))
            ->assertDontSee('Zone de danger')
            ->assertDontSee('supprimer-compte', false);

        $this->actingAs($this->superAdmin)->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Zone de danger')
            ->assertDontSee('supprimer-compte', false);
    }

    public function test_profil_erreurs_des_sacs_nommes_affichees(): void
    {
        $this->actingAs($this->employe)
            ->withSession(['errors' => $this->erreurs('updatePassword', ['current_password' => 'Mot de passe actuel incorrect.'])])
            ->get(route('profile.edit'))
            ->assertSee('Mot de passe actuel incorrect.');

        $this->actingAs($this->employe)
            ->withSession(['errors' => $this->erreurs('userDeletion', ['password' => 'Confirmation refusée.'])])
            ->get(route('profile.edit'))
            ->assertSee('Confirmation refusée.')
            ->assertSee('open: true', false);
    }

    public function test_profil_message_de_statut(): void
    {
        $this->actingAs($this->employe)->withSession(['status' => 'password-updated'])->get(route('profile.edit'))
            ->assertSee('Mot de passe mis à jour');
    }

    // ---------------------------------------------------------------- Boutiques

    public function test_boutiques_index_proprietaire(): void
    {
        $r = $this->actingAs($this->owner)->get(route('boutiques.index'));

        $this->assertNouveauGabarit($r)
            ->assertSee('Maison &lt;b&gt;Lumière&lt;/b&gt;', false)
            ->assertDontSee('Maison <b>Lumière</b>', false)
            ->assertSee('Tissus &lt;i&gt;fins&lt;/i&gt;', false)
            ->assertSee(route('boutiques.select', $this->boutique->id), false)
            ->assertSee(route('boutiques.edit', $this->boutique), false);
    }

    public function test_boutiques_index_employe_sans_bouton_modifier(): void
    {
        $r = $this->actingAs($this->employe)->get(route('boutiques.index'));

        $this->assertNouveauGabarit($r)
            ->assertSee(route('boutiques.select', $this->boutique->id), false)
            ->assertDontSee(route('boutiques.edit', $this->boutique), false);
    }

    public function test_boutiques_index_super_admin_voit_toutes_les_boutiques(): void
    {
        $autre = Boutique::factory()->create(['nom' => 'Boutique Soleil', 'actif' => true]);

        $this->actingAs($this->superAdmin)->get(route('boutiques.index'))
            ->assertOk()
            ->assertSee('Boutique Soleil')
            ->assertSee(route('boutiques.edit', $autre), false)
            ->assertSee(route('boutiques.edit', $this->boutique), false);
    }

    public function test_boutique_edit_formulaire_complet(): void
    {
        $r = $this->actingAs($this->owner)->get(route('boutiques.edit', $this->boutique));

        $this->assertNouveauGabarit($r)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('action="' . route('boutiques.update', $this->boutique) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Maison &lt;b&gt;Lumière&lt;/b&gt;"', false)
            ->assertDontSee('Maison <b>Lumière</b>', false);

        foreach (['nom', 'description', 'adresse', 'telephone', 'email', 'devise', 'logo', 'theme_color'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        foreach (['default', 'blue', 'purple', 'orange', 'abaya'] as $theme) {
            $r->assertSee('value="' . $theme . '"', false);
        }
        $r->assertSee('value="green" checked', false)
            ->assertSee('value="FCFA" selected', false)
            ->assertSee('type="file"', false);
    }

    public function test_boutique_edit_erreurs_et_old(): void
    {
        $this->actingAs($this->owner)
            ->withSession(['errors' => $this->erreurs('default', ['telephone' => 'Le téléphone est obligatoire.']),
                '_old_input' => ['nom' => 'Nouveau nom', 'theme_color' => 'purple', 'devise' => 'EUR']])
            ->get(route('boutiques.edit', $this->boutique))
            ->assertSee('Le téléphone est obligatoire.')
            ->assertSee('value="Nouveau nom"', false)
            ->assertSee('value="purple" checked', false)
            ->assertSee('value="EUR" selected', false);
    }

    public function test_boutique_edit_refusee_a_l_employe(): void
    {
        $this->actingAs($this->employe)->get(route('boutiques.edit', $this->boutique))->assertForbidden();
    }

    // ---------------------------------------------------------------- Archives

    public function test_archives_index_proprietaire(): void
    {
        $archive = Archive::forceCreate(['filename' => 'export_<b>x</b>.zip', 'disk_path' => 'export.zip', 'size' => 2048,
            'checksum' => 'abc123', 'user_id' => $this->owner->id]);
        ArchiveTask::create(['type' => 'export', 'status' => 'completed', 'progress' => 100, 'user_id' => $this->owner->id,
            'message' => 'Terminé <script>']);

        $r = $this->actingAs($this->owner)->get(route('archives.index'));

        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('archives.store') . '"', false)
            ->assertSee('name="archive_type" value="boutique_specific"', false)
            ->assertSee('name="boutique_id" value="' . $this->boutique->id . '"', false)
            ->assertSee('name="encrypt"', false)
            ->assertDontSee('<select', false)
            ->assertDontSee('system_data', false)
            ->assertDontSee(route('archives.import.create'), false)
            ->assertSee('export_&lt;b&gt;x&lt;/b&gt;.zip', false)
            ->assertDontSee('export_<b>x</b>.zip', false)
            ->assertDontSee('Terminé <script>', false)
            ->assertSee('2,00 Ko')
            ->assertSee(route('archives.download', $archive), false)
            ->assertSee("open-modal', 'supprimer-archive'", false);
    }

    public function test_archives_index_super_admin(): void
    {
        $r = $this->actingAs($this->superAdmin)->get(route('archives.index'));

        $this->assertNouveauGabarit($r)
            ->assertSee('name="archive_type"', false)
            ->assertSee('value="boutique_specific"', false)
            ->assertSee('value="all_boutiques"', false)
            ->assertSee('value="system_data"', false)
            ->assertSee('name="boutique_id"', false)
            ->assertSee('Maison &lt;b&gt;Lumière&lt;/b&gt;', false)
            ->assertSee(route('archives.import.create'), false);
    }

    public function test_archives_index_refuse_a_l_employe(): void
    {
        $this->actingAs($this->employe)->get(route('archives.index'))->assertForbidden();
    }

    public function test_archives_import_super_admin(): void
    {
        ArchiveTask::create(['type' => 'import', 'status' => 'failed', 'progress' => 40, 'user_id' => $this->superAdmin->id]);

        $r = $this->actingAs($this->superAdmin)->get(route('archives.import.create'));

        $this->assertNouveauGabarit($r)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('action="' . route('archives.import.store') . '"', false)
            ->assertSee('name="archive"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="confirm_overwrite"', false)
            ->assertSee('Échec');
    }

    public function test_archives_import_refuse_au_proprietaire(): void
    {
        $this->actingAs($this->owner)->get(route('archives.import.create'))->assertForbidden();
    }

    // ---------------------------------------------------------------- CGU

    public function test_cgu_par_defaut_et_formulaire_d_acceptation(): void
    {
        // Une migration insère des CGU : on les retire pour tester le texte par défaut
        ParametreSysteme::where('cle', 'cgu')->delete();

        $r =$this->actingAs($this->owner)->get(route('conditions-generales.index'));

        $this->assertNouveauGabarit($r)
            ->assertSee('1. Objet')
            ->assertSee('action="' . route('conditions-generales.accept') . '"', false)
            ->assertSee('Accepter les conditions');
    }

    public function test_cgu_depuis_la_base_et_deja_acceptees(): void
    {
        ParametreSysteme::set('cgu', '<h3>Article unique</h3><p>Texte légal</p>', 'string');
        ConditionAcceptation::create(['user_id' => $this->owner->id, 'version' => '1.0', 'accepted_at' => now()->setDate(2026, 3, 14)->setTime(10, 5)]);

        $this->actingAs($this->owner)->get(route('conditions-generales.index'))
            ->assertOk()
            ->assertSee('<h3>Article unique</h3>', false)
            ->assertDontSee('1. Objet')
            ->assertSee('14/03/2026 à 10:05')
            ->assertSee('Déjà accepté');
    }

    public function test_cgu_refusees_a_l_employe(): void
    {
        $this->actingAs($this->employe)->get(route('conditions-generales.index'))->assertForbidden();
    }

    // ---------------------------------------------------------------- Inscription / vérification

    public function test_page_inscription_nouveau_style(): void
    {
        $r = $this->get('/register');

        $this->assertNouveauGabarit($r, 'tw-guest')
            ->assertSee('action="' . route('register') . '"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee(route('login'), false);

        $this->withSession(['errors' => $this->erreurs('default', ['email' => 'Adresse déjà utilisée.']),
            '_old_input' => ['name' => 'Moussa <b>D</b>']])
            ->get('/register')
            ->assertSee('Adresse déjà utilisée.')
            ->assertSee('value="Moussa &lt;b&gt;D&lt;/b&gt;"', false);
    }

    public function test_page_verification_email_nouveau_style(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $r = $this->actingAs($user)->withSession(['status' => 'verification-link-sent'])->get('/verify-email');

        $this->assertNouveauGabarit($r, 'tw-guest')
            ->assertSee('action="' . route('verification.send') . '"', false)
            ->assertSee('action="' . route('logout') . '"', false)
            ->assertSee('nouveau lien de vérification');
    }
}
