<?php

namespace Tests\Feature\Front;

use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    public function test_bouton_primaire_en_lien(): void
    {
        $this->blade('<x-ui.button href="/ventes" icon="plus">Nouvelle vente</x-ui.button>')
            ->assertSee('href="/ventes"', false)
            ->assertSee('bg-primary-600', false)
            ->assertSee('data-lucide="plus"', false)
            ->assertSee('Nouvelle vente');
    }

    public function test_bouton_submit_par_defaut_type_button(): void
    {
        $this->blade('<x-ui.button>Ok</x-ui.button>')->assertSee('type="button"', false);
        $this->blade('<x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>')
            ->assertSee('type="submit"', false)
            ->assertSee('bg-red-600', false);
    }

    public function test_badge_tons(): void
    {
        $this->blade('<x-ui.badge tone="danger" dot>Rupture</x-ui.badge>')
            ->assertSee('bg-red-50', false)
            ->assertSee('Rupture');
        $this->blade('<x-ui.badge tone="inexistant">X</x-ui.badge>')->assertSee('bg-slate-100', false);
    }

    public function test_stat_valeur_longue_tronquee_avec_title(): void
    {
        $this->blade('<x-ui.stat label="Valeur du stock" value="1 000 000 000" unit="FCFA" icon="wallet" hint="+12% ce mois" trend="up" />')
            ->assertSee('truncate', false)
            ->assertSee('title="1 000 000 000"', false)
            ->assertSee('font-mono', false)
            ->assertSee('text-emerald-700', false)
            ->assertSee('+12% ce mois');
    }

    public function test_progress_couleurs_et_bornes(): void
    {
        $this->blade('<x-ui.progress :value="0" :max="10" :threshold="5" />')
            ->assertSee('bg-red-500', false)->assertSee('width: 0%', false);
        $this->blade('<x-ui.progress :value="3" :max="10" :threshold="5" />')
            ->assertSee('bg-amber-500', false)->assertSee('width: 30%', false);
        $this->blade('<x-ui.progress :value="28" :max="50" :threshold="10" />')
            ->assertSee('bg-emerald-500', false)->assertSee('width: 56%', false);
        $this->blade('<x-ui.progress :value="80" :max="50" />')->assertSee('width: 100%', false);
        $this->blade('<x-ui.progress :value="5" :max="0" />')->assertSee('width: 100%', false);
    }

    public function test_input_affiche_erreur(): void
    {
        $this->withViewErrors(['email' => 'Adresse obligatoire'])
            ->blade('<x-ui.input name="email" type="email" label="Adresse email" value="a@b.c" />')
            ->assertSee('Adresse email')
            ->assertSee('Adresse obligatoire')
            ->assertSee('value="a@b.c"', false)
            ->assertSee('border-red-400', false);
    }

    public function test_input_mot_de_passe_ne_reaffiche_jamais_la_valeur(): void
    {
        $this->blade('<x-ui.input name="password" type="password" value="secret" />')
            ->assertDontSee('secret');
    }

    public function test_filter_chips_actif(): void
    {
        $this->blade('<x-ui.filter-chips :chips="$chips" />', ['chips' => [
            ['label' => 'Tous', 'count' => 142, 'href' => '/p', 'active' => true],
            ['label' => 'Parfumerie', 'count' => 22, 'href' => '/p?c=1', 'active' => false],
        ]])
            ->assertSeeInOrder(['Tous', '142', 'Parfumerie', '22'])
            ->assertSee('bg-slate-900', false);
    }

    public function test_flash_succes(): void
    {
        session()->flash('success', 'Vente enregistrée');
        $this->blade('<x-ui.flash />')->assertSee('Vente enregistrée')->assertSee('bg-emerald-50', false);
    }

    public function test_flash_info(): void
    {
        session()->flash('info', 'La gestion de caisse est désactivée.');
        $this->blade('<x-ui.flash />')->assertSee('La gestion de caisse est désactivée.')->assertSee('bg-primary-50', false);
    }

    public function test_empty_state_et_logo(): void
    {
        $this->blade('<x-ui.empty-state title="Aucune vente">Rien aujourd\'hui.</x-ui.empty-state>')
            ->assertSee('Aucune vente')->assertSee('data-lucide="inbox"', false);
        $this->blade('<x-ui.logo />')->assertSee('THEVIE');
    }

    public function test_modal_ouverte_au_chargement_si_demande(): void
    {
        $this->blade('<x-ui.modal name="paiement" :show="true">Erreur</x-ui.modal>')
            ->assertSee('x-data="{ open: true }"', false);
        $this->blade('<x-ui.modal name="paiement">Ok</x-ui.modal>')
            ->assertSee('x-data="{ open: false }"', false);
    }

    public function test_dropdown_et_modal_alpine(): void
    {
        $this->blade('<x-ui.dropdown><x-slot:trigger>Ouvrir</x-slot:trigger><x-slot:content>Menu</x-slot:content></x-ui.dropdown>')
            ->assertSee('x-data', false)->assertSee('x-cloak', false)->assertSee('Menu');
        $this->blade('<x-ui.modal name="confirmer" title="Confirmer">Sûr ?</x-ui.modal>')
            ->assertSee("open-modal.window", false)->assertSee('Confirmer');
    }
}
