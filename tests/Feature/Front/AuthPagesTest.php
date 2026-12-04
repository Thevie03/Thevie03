<?php

namespace Tests\Feature\Front;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_de_connexion_nouveau_style_sans_inscription(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-layout="tw-guest"', false)
            ->assertSee('Demandez une démo gratuite')
            ->assertSee(route('password.request'), false)
            ->assertDontSee(route('register'), false);
    }

    public function test_erreur_d_identifiants_affichee_sous_le_champ(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'mauvais']);

        $this->get('/login')->assertSee('text-red-600', false);
    }

    public function test_pages_mot_de_passe(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('data-layout="tw-guest"', false);
        $this->get('/reset-password/jeton-test?email=a@b.c')
            ->assertOk()
            ->assertSee('value="jeton-test"', false)
            ->assertSee('value="a@b.c"', false);
    }

    public function test_message_de_statut_affiche(): void
    {
        $this->withSession(['status' => 'Lien envoyé'])->get('/forgot-password')->assertSee('Lien envoyé');
    }
}
