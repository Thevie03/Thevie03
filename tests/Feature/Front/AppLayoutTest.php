<?php

namespace Tests\Feature\Front;

use App\Models\Boutique;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppLayoutTest extends TestCase
{
    use RefreshDatabase;

    private string $page = "@extends('layouts.tw.app') @section('title', 'Essai') @section('content') Contenu de test @endsection";

    private function proprietaire(): User
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $owner->id, 'nom' => str_repeat('Boutique très longue ', 4)]);
        $owner->update(['boutique_id' => $boutique->id]);

        return $owner->fresh();
    }

    public function test_employe_ne_voit_que_les_menus_autorises(): void
    {
        $owner = $this->proprietaire();
        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $owner->boutique_id]);
        $permission = Permission::firstOrCreate(
            ['nom' => 'sidebar.produits'],
            ['module' => 'sidebar', 'action' => 'produits', 'description' => 'Produits', 'active' => true]
        );
        $employe->permissions()->attach($permission->id);

        $this->actingAs($employe);
        $this->blade($this->page)
            ->assertSee('Produits / articles')
            ->assertDontSee('Employés')
            ->assertDontSee('Rapports')
            ->assertDontSee('Dashboard Admin')
            ->assertSee('Employé')
            ->assertSee('Contenu de test');
    }

    public function test_proprietaire_voit_l_administration_et_nom_tronque(): void
    {
        $this->actingAs($this->proprietaire());
        $this->blade($this->page)
            ->assertSee('Employés')
            ->assertSee('Archivage')
            ->assertSee('Bugs ou Assistance')
            ->assertSee('Nouvelle vente')
            ->assertSee('truncate', false)
            ->assertDontSee('Dashboard Admin');
    }

    public function test_super_admin_sans_boutique_selectionnee(): void
    {
        $super = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);

        $this->actingAs($super);
        $this->blade($this->page)
            ->assertSee('Dashboard Admin')
            ->assertSee('Choisir une boutique')
            ->assertSee('Super administrateur')
            ->assertDontSee('Nouvelle vente');
    }

    public function test_cloche_affiche_le_compteur_et_ouvre_chaque_notification(): void
    {
        $owner = $this->proprietaire();
        $notification = \App\Models\Notification::create([
            'titre' => 'Stock faible', 'message' => 'Produit X', 'type' => 'warning', 'priorite' => 'normale',
            'user_id' => $owner->id, 'module' => 'stock', 'lue' => false, 'actif' => true,
        ]);

        $this->actingAs($owner);
        $this->blade($this->page)
            ->assertSee('data-notification-count="1"', false)
            ->assertSee('href="' . route('notifications.show', $notification) . '"', false);
    }

    public function test_textes_secondaires_contraste_suffisant(): void
    {
        $this->actingAs($this->proprietaire());
        $this->blade($this->page)
            ->assertSee('uppercase tracking-wider text-slate-500', false)
            ->assertDontSee('uppercase tracking-wider text-slate-400', false);
    }

    public function test_theme_de_boutique_et_repli_sur_default(): void
    {
        $this->actingAs($this->proprietaire());

        $this->blade($this->page, ['theme' => 'abaya'])->assertSee('class="theme-abaya', false);
        $this->blade($this->page, ['theme' => 'inconnu'])->assertSee('class="theme-default', false);
        $this->blade($this->page, ['theme' => null])->assertSee('class="theme-default', false);
    }
}
