<?php

namespace Tests\Feature\Front;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_voit_la_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('La caisse qui fait')
            ->assertSee('Demander une démo')
            ->assertSeeInOrder(['20 900', '56 000', '180 000'])
            ->assertSee('Économisez 6 700 FCFA')
            ->assertSee('Économisez 70 800 FCFA')
            ->assertSee('15 000 FCFA / mois')
            ->assertSee('3 utilisateurs : vous + 2 employés')
            ->assertSee('https://wa.me/2250709686751', false)
            ->assertSee('mailto:thevie06@gmail.com', false)
            ->assertSee('tel:+2250709686751', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('class="theme-default', false);
    }

    public function test_economie_affichee_avec_un_contraste_suffisant(): void
    {
        // emerald-600 sur blanc = 3,77:1 (< 4,5:1 exigé)
        $this->get('/')->assertDontSee('text-emerald-600', false);
    }

    public function test_le_bouton_choisir_preremplit_la_formule(): void
    {
        $this->get('/')->assertSee(rawurlencode('formule Annuel'), false);
    }

    public function test_aucune_promesse_non_tenue(): void
    {
        $this->get('/')
            ->assertDontSee('illimités')
            ->assertDontSee('Installation')
            ->assertDontSee('Support prioritaire')
            ->assertDontSee('Multi-boutiques');
    }

    public function test_un_utilisateur_connecte_est_redirige_vers_le_tableau_de_bord(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
