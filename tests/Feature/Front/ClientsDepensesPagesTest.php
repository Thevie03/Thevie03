<?php

namespace Tests\Feature\Front;

use App\Models\Abonnement;
use App\Models\Boutique;
use App\Models\Client;
use App\Models\Depense;
use App\Models\Fournisseur;
use App\Models\Notification;
use App\Models\Permission;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ClientsDepensesPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;
    private Client $client;
    private Fournisseur $fournisseur;
    private Depense $depense;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa Diallo']);
        $this->boutique = Boutique::factory()->create(['owner_id' => $this->owner->id]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();
        Abonnement::create(['user_id' => $this->owner->id, 'type_abonnement' => 'annuel', 'date_debut' => now()->subDay(),
            'date_expiration' => now()->addYear(), 'statut' => 'actif', 'montant' => 180000]);

        $commun = ['boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id];
        $this->client = Client::create($commun + ['prenom' => 'Ali', 'nom' => 'Koné <b>X</b>', 'email' => 'ali@test.local',
            'telephone' => '70 00 00 01', 'notes' => 'Client fidèle', 'actif' => true]);
        Client::create($commun + ['prenom' => 'Mariam', 'nom' => 'Traoré', 'email' => 'mariam@test.local', 'actif' => false]);

        $this->fournisseur = Fournisseur::create($commun + ['nom' => 'Textiles <i>Sahel</i>', 'contact_nom' => 'Moussa',
            'email' => 'contact@sahel.test', 'telephone' => '20 20 20 20', 'actif' => true]);

        $this->depense = Depense::create($commun + ['description' => 'Loyer <script>x</script>', 'categorie' => 'Loyer',
            'montant' => 150000, 'date_depense' => now()->toDateString(), 'notes' => 'Facture n°12']);
        Depense::create($commun + ['description' => 'Taxi livraison', 'categorie' => 'Transport',
            'montant' => 2500, 'date_depense' => now()->toDateString()]);
    }

    private function employe(array $permissions = []): User
    {
        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->owner->boutique_id]);
        foreach ($permissions as [$nom, $module, $action]) {
            $p = Permission::firstOrCreate(['nom' => $nom], ['module' => $module, 'action' => $action, 'description' => $nom, 'active' => true]);
            $employe->permissions()->attach($p->id);
        }

        return $employe;
    }

    private function assertTw(TestResponse $r): TestResponse
    {
        return $r->assertOk()
            ->assertSee('data-layout="tw-app"', false)
            ->assertDontSee('data-bs-', false)
            ->assertDontSee('fas fa-', false)
            ->assertDontSee('form-control', false)
            ->assertDontSee('btn btn-', false);
    }

    private function erreurs(array $messages): array
    {
        return ['errors' => (new ViewErrorBag())->put('default', new MessageBag($messages))];
    }

    // ---------------------------------------------------------------- Clients

    public function test_clients_liste(): void
    {
        $this->assertTw($this->actingAs($this->owner)->get(route('clients.index')))
            ->assertSee('Total clients')
            ->assertSee('Ali Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee('70 00 00 01')
            ->assertSee(route('clients.create'), false)
            ->assertSee(route('clients.edit', $this->client), false)
            ->assertSee(route('clients.toggle', $this->client), false)
            ->assertSee("open-modal', 'supprimer-client'", false);

        $this->actingAs($this->owner)->get(route('clients.index', ['search' => 'Ali', 'statut' => 'actif']))
            ->assertOk()
            ->assertSee('value="Ali"', false)
            ->assertSee('value="actif" selected', false)
            ->assertDontSee('Mariam');
    }

    public function test_clients_formulaires(): void
    {
        $r = $this->assertTw($this->actingAs($this->owner)->withSession($this->erreurs(['prenom' => 'Le prénom est obligatoire.']))
            ->get(route('clients.create')));
        foreach (['prenom', 'nom', 'email', 'telephone', 'sexe', 'adresse', 'notes', 'ville', 'code_postal', 'pays', 'date_naissance'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        $r->assertSee('action="' . route('clients.store') . '"', false)
            ->assertSee('Le prénom est obligatoire.');

        $r = $this->assertTw($this->actingAs($this->owner)->get(route('clients.edit', $this->client)));
        foreach (['prenom', 'nom', 'email', 'telephone', 'sexe', 'adresse', 'notes', 'actif', 'ville', 'code_postal', 'pays', 'date_naissance'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        $r->assertSee('action="' . route('clients.update', $this->client) . '"', false)
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Koné &lt;b&gt;X&lt;/b&gt;"', false)
            ->assertDontSee('Koné <b>X</b>', false);
    }

    public function test_client_fiche(): void
    {
        $this->assertTw($this->actingAs($this->owner)->get(route('clients.show', $this->client)))
            ->assertSee('Ali Koné &lt;b&gt;X&lt;/b&gt;', false)
            ->assertDontSee('Koné <b>X</b>', false)
            ->assertSee('Client fidèle')
            ->assertSee('Aucun achat')
            ->assertSee(route('clients.edit', $this->client), false);
    }

    // ------------------------------------------------------------ Fournisseurs

    public function test_fournisseurs_liste_et_formulaires(): void
    {
        $this->assertTw($this->actingAs($this->owner)->get(route('fournisseurs.index', ['search' => 'Sahel', 'statut' => 'actif'])))
            ->assertSee('Total fournisseurs')
            ->assertSee('Textiles &lt;i&gt;Sahel&lt;/i&gt;', false)
            ->assertDontSee('Textiles <i>Sahel</i>', false)
            ->assertSee('value="Sahel"', false)
            ->assertSee('value="actif" selected', false)
            ->assertSee(route('fournisseurs.create'), false)
            ->assertSee(route('fournisseurs.toggle', $this->fournisseur), false)
            ->assertSee("open-modal', 'supprimer-fournisseur'", false);

        $r = $this->assertTw($this->actingAs($this->owner)->get(route('fournisseurs.create')));
        foreach (['nom', 'contact_nom', 'email', 'telephone', 'adresse', 'site_web', 'notes'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }

        $r = $this->assertTw($this->actingAs($this->owner)->get(route('fournisseurs.edit', $this->fournisseur)));
        foreach (['nom', 'contact_nom', 'email', 'telephone', 'adresse', 'ville', 'code_postal', 'pays', 'site_web', 'notes', 'actif'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        $r->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Textiles &lt;i&gt;Sahel&lt;/i&gt;"', false);
    }

    public function test_employe_sans_onglet_refuse(): void
    {
        $employe = $this->employe();
        $this->actingAs($employe)->get(route('clients.index'))->assertForbidden();
        $this->actingAs($employe)->get(route('fournisseurs.index'))->assertForbidden();
    }

    // ---------------------------------------------------------------- Dépenses

    public function test_depenses_liste_et_filtres(): void
    {
        $this->assertTw($this->actingAs($this->owner)->get(route('depenses.index')))
            ->assertSee('Montant total')
            ->assertSee('152 500')
            ->assertSee('Loyer &lt;script&gt;x&lt;/script&gt;', false)
            ->assertDontSee('<script>x</script>', false)
            ->assertSee(route('depenses.create'), false)
            ->assertSee(route('depenses.edit', $this->depense), false)
            ->assertSee("open-modal', 'supprimer-depense'", false)
            ->assertDontSee('bootstrap.Modal', false);

        $this->actingAs($this->owner)->get(route('depenses.index', [
            'search' => 'Taxi', 'categorie' => 'Transport', 'date_debut' => '2020-01-01', 'date_fin' => '2099-12-31', 'montant_min' => '100',
        ]))->assertOk()
            ->assertSee('value="Taxi"', false)
            ->assertSee('value="Transport" selected', false)
            ->assertSee('value="2020-01-01"', false)
            ->assertSee('value="2099-12-31"', false)
            ->assertSee('value="100"', false)
            ->assertDontSee('Loyer &lt;script', false);
    }

    public function test_depenses_actions_selon_les_droits(): void
    {
        $lecteur = $this->employe([['sidebar.depenses', 'sidebar', 'depenses']]);

        $this->assertTw($this->actingAs($lecteur)->get(route('depenses.index')))
            ->assertSee('Taxi livraison')
            ->assertDontSee(route('depenses.create'), false)
            ->assertDontSee('/edit', false)
            ->assertDontSee("open-modal', 'supprimer-depense'", false);

        $this->assertTw($this->actingAs($lecteur)->get(route('depenses.show', $this->depense)))
            ->assertDontSee(route('depenses.edit', $this->depense), false)
            ->assertDontSee("open-modal', 'supprimer-depense'", false);
    }

    public function test_depenses_formulaires_et_fiche(): void
    {
        $r = $this->assertTw($this->actingAs($this->owner)->withSession($this->erreurs(['montant' => 'Le montant est invalide.']))
            ->get(route('depenses.create')));
        foreach (['description', 'categorie', 'montant', 'date', 'boutique_id', 'justificatif'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        $r->assertSee('value="Électricité"', false)
            ->assertSee('Le montant est invalide.');

        $r = $this->assertTw($this->actingAs($this->owner)->get(route('depenses.edit', $this->depense)));
        foreach (['description', 'categorie', 'montant', 'date', 'boutique_id', 'justificatif'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        $r->assertSee('name="_method" value="PUT"', false)
            ->assertSee('value="Loyer" selected', false)
            ->assertSee('value="' . now()->format('Y-m-d') . '"', false)
            ->assertDontSee('<script>x</script>', false);

        $this->assertTw($this->actingAs($this->owner)->get(route('depenses.show', $this->depense)))
            ->assertSee('Loyer &lt;script&gt;x&lt;/script&gt;', false)
            ->assertDontSee('<script>x</script>', false)
            ->assertSee('150 000')
            ->assertSee('Facture n°12')
            ->assertSee(route('depenses.edit', $this->depense), false)
            ->assertSee("open-modal', 'supprimer-depense'", false);
    }

    // ----------------------------------------------------------- Notifications

    public function test_notifications_liste_coloration_et_echappement(): void
    {
        $stock = Notification::create(['titre' => 'Mouvement <u>stock</u>', 'message' => "Mouvement 'sortie' de <b>Robe</b>",
            'type' => 'warning', 'priorite' => 'haute', 'user_id' => $this->owner->id, 'module' => 'stock', 'lue' => false]);
        $vente = Notification::create(['titre' => 'Vente OK', 'message' => 'Vente <i>enregistrée</i>', 'type' => 'success',
            'priorite' => 'normale', 'user_id' => $this->owner->id, 'module' => 'ventes', 'lue' => true]);

        $this->assertTw($this->actingAs($this->owner)->get(route('notifications.index')))
            ->assertSee('Mouvement &lt;u&gt;stock&lt;/u&gt;', false)
            ->assertSee('de &lt;b&gt;Robe&lt;/b&gt;', false)
            ->assertDontSee('<b>Robe</b>', false)
            ->assertSee('<span class="font-semibold text-red-600">&#039;sortie&#039;</span>', false)
            ->assertSee('Vente &lt;i&gt;enregistrée&lt;/i&gt;', false)
            ->assertSee(route('notifications.marquer-lue', $stock), false)
            ->assertSee(route('notifications.marquer-toutes-lues'), false)
            ->assertSee(route('notifications.verifier-stock'), false);

        $this->actingAs($this->owner)->get(route('notifications.index', ['type' => 'warning', 'module' => 'stock', 'lue' => 'false']))
            ->assertOk()
            ->assertSee('value="warning" selected', false)
            ->assertSee('value="stock" selected', false)
            ->assertSee('value="false" selected', false)
            // (le menu de la barre du haut liste aussi les notifications : on cible le lien de la liste)
            ->assertSee('href="' . route('notifications.show', $stock) . '" class="group', false)
            ->assertDontSee('href="' . route('notifications.show', $vente) . '" class="group', false);
    }

    public function test_notification_detail(): void
    {
        $n = Notification::create(['titre' => 'Entrée', 'message' => "Mouvement 'entree' de <b>Pagne</b>",
            'type' => 'info', 'priorite' => 'normale', 'user_id' => $this->owner->id, 'module' => 'stock',
            'data' => ['produit' => '<b>Pagne</b>', 'quantite' => 3], 'lue' => false]);

        $this->assertTw($this->actingAs($this->owner)->get(route('notifications.show', $n)))
            ->assertSee('<span class="font-semibold text-emerald-700">&#039;entree&#039;</span>', false)
            ->assertSee('de &lt;b&gt;Pagne&lt;/b&gt;', false)
            ->assertDontSee('<b>Pagne</b>', false)
            ->assertSee('Quantite')
            ->assertSee('Lue le');
    }

    // ----------------------------------------------------------------- Tickets

    public function test_tickets_pages(): void
    {
        $ticket = Ticket::create(['user_id' => $this->owner->id, 'boutique_id' => $this->boutique->id, 'sujet' => 'Bug <b>caisse</b>',
            'message' => "Ligne 1 <script>a</script>\nLigne 2", 'statut' => 'resolu', 'priorite' => 'urgente',
            'reponse' => "Corrigé <i>ok</i>\nMerci", 'reponse_at' => now()]);

        $this->assertTw($this->actingAs($this->owner)->get(route('tickets.index')))
            ->assertSee('Total demandes')
            ->assertSee('Bug &lt;b&gt;caisse&lt;/b&gt;', false)
            ->assertDontSee('Bug <b>caisse</b>', false)
            ->assertSee('Urgente')
            ->assertSee('Résolu')
            ->assertSee(route('tickets.create'), false)
            ->assertSee(route('tickets.show', $ticket), false);

        $r = $this->assertTw($this->actingAs($this->owner)->withSession($this->erreurs(['message' => 'Message trop court.']))
            ->get(route('tickets.create')));
        foreach (['sujet', 'priorite', 'message'] as $champ) {
            $r->assertSee('name="' . $champ . '"', false);
        }
        $r->assertSee('value="normale" selected', false)
            ->assertSee('Message trop court.');

        $this->assertTw($this->actingAs($this->owner)->get(route('tickets.show', $ticket)))
            ->assertSee('Ligne 1 &lt;script&gt;a&lt;/script&gt;<br />', false)
            ->assertSee('Corrigé &lt;i&gt;ok&lt;/i&gt;<br />', false)
            ->assertDontSee('<script>a</script>', false);

        $this->actingAs($this->employe())->get(route('tickets.index'))->assertForbidden();
    }
}
