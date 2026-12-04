<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Contrat;
use App\Models\Notification;
use App\Models\PaiementAbonnement;
use App\Models\ParametreSysteme;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

/**
 * Espace super admin : contrats, paiements d'abonnements, notifications, paramètres, statistiques,
 * support et administrateurs (nouveau gabarit Tailwind).
 */
class AdminContratsPaiementsPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $owner;
    private Boutique $boutique;
    private Contrat $contrat;
    private Abonnement $abonnement;
    private PaiementAbonnement $paiement;
    private Ticket $ticket;

    protected function setUp(): void
    {
        parent::setUp();

        $this->super = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL, 'name' => 'Super Admin']);

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa <i>Owner</i>', 'email' => 'awa@test.local', 'telephone' => '0700000001']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id, 'nom' => 'Maison <b>Wax</b>', 'actif' => true]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();

        $this->abonnement = Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);
        $this->paiement = PaiementAbonnement::create(['abonnement_id' => $this->abonnement->id, 'user_id' => $this->owner->id, 'montant' => 50000,
            'mode_paiement' => 'mobile_money', 'statut' => 'en_attente', 'date_paiement' => now()->subDay(), 'reference' => 'REF-<b>1</b>',
            'notes' => 'Note <script>x</script>']);

        $this->contrat = Contrat::create(['boutique_id' => $this->boutique->id, 'numero_contrat' => 'CTR-2026-0001', 'type_contrat' => 'premium',
            'date_signature' => now()->subMonth(), 'date_expiration' => now()->addYear(), 'fichier_contrat' => 'contrats/CTR-2026-0001_1.pdf',
            'statut' => 'actif', 'montant' => 250000, 'notes' => 'Clause <b>spéciale</b>', 'created_by' => $this->super->id]);

        $this->ticket = Ticket::create(['user_id' => $this->owner->id, 'boutique_id' => $this->boutique->id, 'sujet' => 'Bug <b>caisse</b>',
            'message' => 'Ligne 1 <script>y</script>', 'statut' => 'ouvert', 'priorite' => 'urgente']);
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
            ->assertDontSee('form-control', false);
    }

    // ---------- Contrats ----------

    public function test_contrats_liste(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.contrats.index', ['search' => 'CTR', 'statut' => 'actif', 'boutique_id' => $this->boutique->id]));
        $this->assertNouveauGabarit($r)
            ->assertSee('CTR-2026-0001')
            ->assertSee('Maison &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee('Maison <b>Wax</b>', false)
            ->assertSee('250 000')
            ->assertSee('value="CTR"', false)
            ->assertSee('value="actif" selected', false)
            ->assertSee('value="' . $this->boutique->id . '" selected', false)
            ->assertSee(route('admin.contrats.view', $this->contrat), false)
            ->assertSee(route('admin.contrats.download', $this->contrat), false)
            ->assertSee(route('admin.contrats.edit', $this->contrat), false)
            ->assertSee("open-modal', 'supprimer-contrat'", false);
    }

    public function test_contrats_creation_formulaire(): void
    {
        $r = $this->actingAs($this->super)->withSession($this->erreurs(['fichier_contrat' => 'Fichier obligatoire.']))
            ->get(route('admin.contrats.create'));
        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('admin.contrats.store') . '"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Fichier obligatoire.');
        foreach (['boutique_id', 'type_contrat', 'date_signature', 'date_expiration', 'fichier_contrat', 'montant', 'notes'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        $r->assertSee('type="file"', false)->assertSee('value="personnalise"', false);
    }

    public function test_contrats_modification_formulaire(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.contrats.edit', $this->contrat));
        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('admin.contrats.update', $this->contrat) . '"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="premium" selected', false)
            ->assertSee('value="actif" selected', false)
            ->assertSee('Clause &lt;b&gt;spéciale&lt;/b&gt;', false)
            ->assertSee('CTR-2026-0001_1.pdf');
        foreach (['boutique_id', 'type_contrat', 'statut', 'date_signature', 'date_expiration', 'fichier_contrat', 'montant', 'notes'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
    }

    public function test_contrats_detail_et_visualisation(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.contrats.show', $this->contrat));
        $this->assertNouveauGabarit($r)
            ->assertSee('CTR-2026-0001')
            ->assertSee('Clause &lt;b&gt;spéciale&lt;/b&gt;', false)
            ->assertSee('Maison &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertSee('Awa &lt;i&gt;Owner&lt;/i&gt;', false)
            ->assertSee(route('admin.contrats.view', $this->contrat), false)
            ->assertSee(route('admin.contrats.download', $this->contrat), false);

        // La route de visualisation exige un fichier réel (stockage privé storage/app/contrats)
        $dossier = storage_path('app/contrats');
        $creeDossier = !is_dir($dossier);
        if ($creeDossier) {
            mkdir($dossier, 0777, true);
        }
        $fichier = $dossier . DIRECTORY_SEPARATOR . 'TEST-VUE-' . uniqid() . '.pdf';
        file_put_contents($fichier, '%PDF-1.4 test');
        $this->contrat->update(['fichier_contrat' => 'contrats/' . basename($fichier)]);

        try {
            $v = $this->actingAs($this->super)->get(route('admin.contrats.view', $this->contrat));
            $this->assertNouveauGabarit($v)
                ->assertSee('<iframe src="' . route('admin.contrats.view', $this->contrat) . '?inline=1"', false);
        } finally {
            @unlink($fichier);
            if ($creeDossier) {
                @rmdir($dossier);
            }
        }
    }

    public function test_contrats_reserves_au_super_admin(): void
    {
        $this->actingAs($this->owner)->get(route('admin.contrats.index'))->assertDontSee('CTR-2026-0001');
    }

    // ---------- Paiements d'abonnements ----------

    public function test_paiements_liste_filtres_et_actions(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.paiements.index', ['search' => 'Awa', 'statut' => 'en_attente']));
        $this->assertNouveauGabarit($r)
            ->assertSee('Awa &lt;i&gt;Owner&lt;/i&gt;', false)
            ->assertDontSee('Awa <i>Owner</i>', false)
            ->assertSee('REF-&lt;b&gt;1&lt;/b&gt;', false)
            ->assertSee('value="Awa"', false)
            ->assertSee('value="en_attente" selected', false)
            ->assertSee('En attente')
            ->assertSee('180 000')
            ->assertSee('action="' . route('admin.paiements.confirmer', $this->paiement) . '"', false)
            ->assertSee('action="' . route('admin.paiements.refuser', $this->paiement) . '"', false)
            ->assertSee(route('admin.paiements.edit', $this->paiement), false)
            // Fenêtre d'ajout
            ->assertSee('action="' . route('admin.paiements.store') . '"', false)
            ->assertSee("open-modal', 'ajouter-paiement'", false)
            ->assertSee('x-data="{ open: false }"', false);
        foreach (['boutique_id', 'type_abonnement', 'montant', 'mode_paiement', 'date_paiement', 'date_echeance', 'reference', 'notes'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        // Données injectées via innerHTML : échappées côté JS
        $r->assertSee('const esc =', false)->assertSee('${esc(data.owner_name)}', false);
    }

    public function test_paiements_confirme_sans_boutons_confirmer_refuser(): void
    {
        $this->paiement->update(['statut' => 'confirme']);
        $this->actingAs($this->super)->get(route('admin.paiements.index'))
            ->assertOk()
            ->assertSee('Confirmé')
            ->assertDontSee(route('admin.paiements.confirmer', $this->paiement), false)
            ->assertDontSee(route('admin.paiements.refuser', $this->paiement), false);
    }

    public function test_paiements_fenetre_rouverte_si_erreur(): void
    {
        $this->actingAs($this->super)->withSession($this->erreurs(['montant' => 'Montant invalide.']))
            ->get(route('admin.paiements.index'))
            ->assertOk()
            ->assertSee('x-data="{ open: true }"', false)
            ->assertSee('Montant invalide.');
    }

    public function test_paiements_detail(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.paiements.show', $this->paiement));
        $this->assertNouveauGabarit($r)
            ->assertSee('50 000')
            ->assertSee('Mobile Money')
            ->assertSee('REF-&lt;b&gt;1&lt;/b&gt;', false)
            ->assertSee('Note &lt;script&gt;x&lt;/script&gt;', false)
            ->assertDontSee('<script>x</script>', false)
            ->assertSee('Annuel')
            ->assertSee(route('admin.paiements.edit', $this->paiement), false);
    }

    public function test_paiements_modification_formulaire(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.paiements.edit', $this->paiement));
        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('admin.paiements.update', $this->paiement) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="mobile_money" selected', false)
            ->assertSee('value="annuel" selected', false)
            ->assertSee('x-show="prolonger"', false);
        foreach (['montant', 'mode_paiement', 'date_paiement', 'reference', 'notes', 'prolonger_abonnement', 'type_abonnement', 'date_echeance'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
    }

    // ---------- Notifications ----------

    public function test_notifications_liste_et_detail(): void
    {
        $stock = Notification::create(['titre' => 'Stock <b>bas</b>', 'message' => "Mouvement 'sortie' sur <i>Pagne</i>", 'type' => 'warning',
            'priorite' => 'haute', 'module' => 'stock', 'lue' => false, 'actif' => true]);

        $r = $this->actingAs($this->super)->get(route('admin.notifications.index', ['type' => 'warning', 'priorite' => 'haute', 'lue' => 'false']));
        $this->assertNouveauGabarit($r)
            ->assertSee('Stock &lt;b&gt;bas&lt;/b&gt;', false)
            ->assertSee('&lt;i&gt;Pagne&lt;/i&gt;', false)
            ->assertDontSee('<i>Pagne</i>', false)
            ->assertSee("<span class='font-bold text-red-600'>&#039;sortie&#039;</span>", false)
            ->assertSee('value="warning" selected', false)
            ->assertSee('value="haute" selected', false)
            ->assertSee('value="false" selected', false)
            ->assertSee('action="' . route('admin.notifications.mark-read', $stock) . '"', false)
            ->assertSee('action="' . route('admin.notifications.destroy', $stock) . '"', false)
            ->assertSee('action="' . route('admin.notifications.mark-all-read') . '"', false);

        $d = $this->actingAs($this->super)->get(route('admin.notifications.show', $stock));
        $this->assertNouveauGabarit($d)
            ->assertSee('Stock &lt;b&gt;bas&lt;/b&gt;', false)
            ->assertSee('&lt;i&gt;Pagne&lt;/i&gt;', false)
            ->assertSee("<span class='font-bold text-red-600'>&#039;sortie&#039;</span>", false)
            ->assertSee('Tous les admins');
    }

    // ---------- Paramètres ----------

    public function test_parametres_formulaire(): void
    {
        ParametreSysteme::set('cgu', '<h2>Article 1</h2>');
        ParametreSysteme::set('app_nom', 'TheVie <b>Pro</b>');

        $r = $this->actingAs($this->super)->get(route('admin.parametres.index'));
        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('admin.parametres.update') . '"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('&lt;h2&gt;Article 1&lt;/h2&gt;', false)
            ->assertSee('value="TheVie &lt;b&gt;Pro&lt;/b&gt;"', false)
            ->assertSee('value="FCFA"', false);
        foreach (['app_nom', 'app_logo', 'devise_defaut', 'periode_essai_jours', 'rappel_abonnement_jours', 'message_rappel_abonnement', 'cgu'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
    }

    // ---------- Statistiques ----------

    public function test_statistiques(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.statistiques.index'));
        $this->assertNouveauGabarit($r)
            ->assertSee('id="chartUtilisateurs"', false)
            ->assertSee('id="chartRevenus"', false)
            ->assertSee('new Chart(', false)
            ->assertSee('Maison &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertDontSee('Maison <b>Wax</b>', false);
    }

    // ---------- Support ----------

    public function test_support_liste_et_detail(): void
    {
        $r = $this->actingAs($this->super)->get(route('admin.support.index', ['statut' => 'ouvert', 'priorite' => 'urgente', 'search' => 'Bug']));
        $this->assertNouveauGabarit($r)
            ->assertSee('Bug &lt;b&gt;caisse&lt;/b&gt;', false)
            ->assertDontSee('Bug <b>caisse</b>', false)
            ->assertSee('value="ouvert" selected', false)
            ->assertSee('value="urgente" selected', false)
            ->assertSee('value="Bug"', false)
            ->assertSee(route('admin.support.show', $this->ticket), false);

        $d = $this->actingAs($this->super)->get(route('admin.support.show', $this->ticket));
        $this->assertNouveauGabarit($d)
            ->assertSee('Ligne 1 &lt;script&gt;y&lt;/script&gt;', false)
            ->assertDontSee('<script>y</script>', false)
            ->assertSee('action="' . route('admin.support.repondre', $this->ticket) . '"', false)
            ->assertSee('action="' . route('admin.support.update-statut', $this->ticket) . '"', false)
            ->assertSee('name="reponse"', false)
            ->assertSee('name="statut"', false);
    }

    // ---------- Administrateurs ----------

    public function test_admins_liste_actions_protegees(): void
    {
        $r = $this->actingAs($this->super)->get(route('admins.index', ['search' => 'Awa', 'statut' => 'actif']));
        $this->assertNouveauGabarit($r)
            ->assertSee('Awa &lt;i&gt;Owner&lt;/i&gt;', false)
            ->assertDontSee('Awa <i>Owner</i>', false)
            ->assertSee('value="Awa"', false)
            ->assertSee('value="actif" selected', false)
            ->assertSee('action="' . route('admins.toggle-status', $this->owner) . '"', false)
            ->assertSee(route('admins.destroy', $this->owner), false);

        // Le super admin ne peut être ni désactivé ni supprimé (règle du contrôleur)
        $this->actingAs($this->super)->get(route('admins.index'))
            ->assertOk()
            ->assertDontSee(route('admins.toggle-status', $this->super), false)
            ->assertDontSee('aria-label="Supprimer Super Admin"', false)
            ->assertSee('aria-label="Supprimer Awa &lt;i&gt;Owner&lt;/i&gt;"', false);
    }

    public function test_admins_reserves_au_super_admin(): void
    {
        Abonnement::where('user_id', $this->owner->id)->update(['statut' => 'actif']);
        $this->actingAs($this->owner)->get(route('admins.index'))->assertDontSee('Gestion des administrateurs');
    }

    public function test_admins_creation_formulaire(): void
    {
        $r = $this->actingAs($this->super)->withSession($this->erreurs(['email' => 'Email déjà utilisé.']))->get(route('admins.create'));
        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('admins.store') . '"', false)
            ->assertSee('Email déjà utilisé.')
            ->assertSee('name="actif" value="1"', false);
        foreach (['name', 'email', 'telephone', 'boutique_id', 'password', 'password_confirmation', 'actif'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
    }

    public function test_admins_modification_et_detail(): void
    {
        $r = $this->actingAs($this->super)->get(route('admins.edit', $this->owner));
        $this->assertNouveauGabarit($r)
            ->assertSee('action="' . route('admins.update', $this->owner) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Awa &lt;i&gt;Owner&lt;/i&gt;"', false)
            ->assertSee('value="' . $this->boutique->id . '" selected', false);
        foreach (['name', 'email', 'telephone', 'boutique_id', 'password', 'password_confirmation', 'actif'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }

        // Super admin : email non modifiable et pas de case « actif »
        $this->actingAs($this->super)->get(route('admins.edit', $this->super))
            ->assertOk()
            ->assertSee('readonly', false)
            ->assertDontSee('name="actif"', false);

        $s = $this->actingAs($this->super)->get(route('admins.show', $this->owner));
        $this->assertNouveauGabarit($s)
            ->assertSee('Awa &lt;i&gt;Owner&lt;/i&gt;', false)
            ->assertSee('Maison &lt;b&gt;Wax&lt;/b&gt;', false)
            ->assertSee(route('admins.edit', $this->owner), false)
            ->assertSee('Aucune vente enregistrée');
    }
}
