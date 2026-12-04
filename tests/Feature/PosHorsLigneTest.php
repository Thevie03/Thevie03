<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\Client;
use App\Models\Produit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PosHorsLigneTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private Boutique $boutique;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Awa Diallo']);
        $this->boutique = Boutique::factory()->create([
            'owner_id' => $this->owner->id,
            'nom' => 'Boutique Étoile',
            'adresse' => 'Rue 12, Cocody',
            'telephone' => '0707070707',
            'email' => 'etoile@thevie.test',
        ]);
        $this->owner->update(['boutique_id' => $this->boutique->id]);
        $this->owner = $this->owner->fresh();

        Produit::factory()->create(['boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'nom' => 'Parfum Oud',
            'categorie' => 'Parfumerie', 'prix_vente' => 25000, 'quantite_stock' => 20, 'stock_minimum' => 5, 'actif' => true]);
    }

    private function template(string $html): string
    {
        $debut = strpos($html, '<template id="ticket-hors-ligne"');
        $this->assertNotFalse($debut, 'Le template du ticket hors ligne est absent');
        $fin = strpos($html, '</template>', $debut);
        $this->assertNotFalse($fin);

        return substr($html, $debut, $fin - $debut);
    }

    public function test_le_point_de_vente_embarque_le_ticket_hors_ligne_et_l_utilisateur(): void
    {
        $html = $this->actingAs($this->owner)->get(route('ventes.pos'))
            ->assertOk()
            ->assertSee('id="ticket-hors-ligne"', false)
            ->assertSee('<meta name="utilisateur" content="' . $this->owner->id . '"', false)
            ->getContent();

        $template = $this->template($html);
        $this->assertStringContainsString('Boutique Étoile', $template);
        $this->assertStringContainsString('0707070707', $template);
        $this->assertStringContainsString('Rue 12, Cocody', $template);
        $this->assertStringContainsString('Vente hors ligne — numéro définitif attribué à la synchronisation', $template);
        // Les styles du ticket sont ceux de la facture
        $this->assertStringContainsString('.produit-ligne', $template);
        // Pas de logo : l'image peut ne pas être en cache
        $this->assertStringNotContainsString('<img', $template);
    }

    public function test_les_donnees_du_ticket_sont_echappees(): void
    {
        $this->boutique->update(['nom' => 'Chez <script>alert(1)</script>']);
        Client::create(['nom' => 'Koné', 'prenom' => 'Ali', 'telephone' => '0101010101', 'email' => 'ali@test.local',
            'boutique_id' => $this->boutique->id, 'user_id' => $this->owner->id, 'actif' => true]);

        $html = $this->actingAs($this->owner->fresh())->get(route('ventes.pos'))->assertOk()->getContent();

        $template = $this->template($html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $template);
        $this->assertStringContainsString('Chez &lt;script&gt;', $template);
        // Le téléphone du client est disponible pour le ticket
        $this->assertStringContainsString('data-telephone="0101010101"', $html);
    }

    public function test_la_vente_hors_ligne_est_active_pour_un_proprietaire(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.pos'))
            ->assertOk()
            ->assertSee('data-hors-ligne="1"', false)
            ->assertDontSee('data-hors-ligne="0"', false);
    }

    public function test_la_vente_hors_ligne_est_desactivee_pour_le_super_admin(): void
    {
        $superAdmin = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);

        $this->actingAs($superAdmin)->withSession(['boutique_active' => $this->boutique->id])
            ->get(route('ventes.pos'))
            ->assertOk()
            ->assertSee('data-hors-ligne="0"', false)
            ->assertDontSee('data-hors-ligne="1"', false);

        $pos = file_get_contents(resource_path('views/ventes/pos.blade.php'));
        $this->assertStringContainsString('Vente hors ligne indisponible pour ce compte', $pos);
    }

    public function test_une_page_connectee_contient_le_bandeau_hors_ligne(): void
    {
        $this->actingAs($this->owner)->get(route('ventes.pos'))->assertSee('data-bandeau-hors-ligne', false);

        $this->actingAs($this->owner);
        $this->blade("@extends('layouts.tw.app') @section('title', 'Essai') @section('content') Contenu @endsection")
            ->assertSee('data-bandeau-hors-ligne', false);
    }

    public function test_le_jeton_repond_402_quand_l_abonnement_est_expire(): void
    {
        // Prémisse de synchro.js : la route du jeton est soumise à l'abonnement, un 402 y signale
        // « Abonnement expiré » sur les ventes gardées (aucun abonnement actif pour ce propriétaire)
        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $this->boutique->id]);

        $this->actingAs($employe)->getJson(route('ventes.hors-ligne.jeton'))->assertStatus(402);
    }

    public function test_la_synchro_marque_les_ventes_si_le_jeton_est_refuse(): void
    {
        $synchro = file_get_contents(resource_path('js/hors-ligne/synchro.js'));
        $this->assertStringContainsString("jeton.statut === 'abonnement'", $synchro);
        $this->assertStringContainsString("marquerErreur(vente.uuid, MESSAGE_ABONNEMENT, 'jeton')", $synchro);
        $this->assertStringContainsString("vente.erreur_origine === 'jeton'", $synchro);

        // Formulaire en ligne : jeton CSRF frais, pas seulement celui de la page
        $pos = file_get_contents(resource_path('views/ventes/pos.blade.php'));
        $this->assertStringContainsString('csrfToken.value = jetonFrais ||', $pos);
    }

    public function test_la_facture_utilise_les_styles_partages(): void
    {
        $this->assertFileExists(resource_path('views/ventes/partials/ticket-styles.blade.php'));
        $facture = file_get_contents(resource_path('views/ventes/facture.blade.php'));
        $this->assertStringContainsString("@include('ventes.partials.ticket-styles')", $facture);
        $this->assertStringNotContainsString('<style>', $facture);
    }
}
