<?php

namespace Tests\Feature;

use App\Models\Boutique;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    private string $page = "@extends('layouts.tw.app') @section('title', 'Essai') @section('content') Contenu @endsection";

    public function test_manifeste_valide(): void
    {
        $chemin = public_path('manifest.webmanifest');
        $this->assertFileExists($chemin);
        $json = json_decode(file_get_contents($chemin), true);

        $this->assertIsArray($json);
        $this->assertSame('TheVie', $json['short_name']);
        $this->assertSame('standalone', $json['display']);
        $this->assertSame('/dashboard', $json['start_url']);
    }

    public function test_icones_presentes(): void
    {
        foreach (['icon-192.png', 'icon-512.png', 'icon-maskable-512.png', 'apple-touch-icon.png'] as $icone) {
            $this->assertFileExists(public_path('icons/' . $icone));
        }
    }

    public function test_page_connectee_declare_le_manifeste(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $owner->id]);
        $owner->update(['boutique_id' => $boutique->id]);

        $this->actingAs($owner->fresh());
        $this->blade($this->page)
            ->assertSee('rel="manifest"', false)
            ->assertSee('name="theme-color"', false)
            ->assertSee('name="utilisateur"', false)
            ->assertSee('Installer l\'application', false);
    }

    public function test_service_worker_contient_les_elements_cles(): void
    {
        $this->assertFileExists(public_path('sw.js'));
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString('vider-pages', $sw);
        $this->assertStringContainsString('/build/manifest.json', $sw);
        $this->assertFileExists(public_path('hors-ligne.html'));
        $this->assertStringContainsString('opaqueredirect', $sw);
        $this->assertStringContainsString('419', $sw);
        $this->assertStringContainsString('!reponse.redirected', $sw);
        $this->assertStringContainsString('cache.put(requete, copie)', $sw);
        $this->assertStringContainsString("caches.delete(CACHE_PAGES)", file_get_contents(resource_path('js/pwa.js')));
    }

    public function test_service_worker_delai_point_de_vente_et_version_du_cache(): void
    {
        $sw = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("const CACHE_STATIQUE = 'thevie-statique-v2';", $sw);
        $this->assertStringContainsString('const DELAI_RESEAU_POS = 4000;', $sw);
        $this->assertStringContainsString('Promise.race([reseau, delai])', $sw);
        $this->assertStringContainsString('enCache || await reseau', $sw);

        // Installation : la page du point de vente est rafraîchie avec les fichiers du nouveau build
        $install = substr($sw, strpos($sw, "addEventListener('install'"), strpos($sw, "addEventListener('activate'") - strpos($sw, "addEventListener('install'"));
        $this->assertStringContainsString("fetch(PAGE_POS, { credentials: 'same-origin', cache: 'no-store' })", $install);
        $this->assertStringContainsString('pages.put(PAGE_POS, reponsePos)', $install);
        $this->assertStringContainsString('caches.delete(CACHE_PAGES)', $install);
    }

    public function test_point_de_vente_un_seul_uuid_par_panier_et_stockage_persistant(): void
    {
        $pos = file_get_contents(resource_path('views/ventes/pos.blade.php'));
        $this->assertStringContainsString("uuidInput.name = 'uuid_hors_ligne';", $pos);
        $this->assertStringContainsString('uuid: saisie.uuid,', $pos);
        $this->assertStringContainsString('uuid: uuidPanier', $pos);
        $this->assertStringNotContainsString('horsLigne.nouvelUuid(),', $pos);

        // Le panier sauvegardé n'est plus effacé à l'envoi du formulaire, seulement après confirmation
        $debut = strpos($pos, 'function soumettreVenteEnLigne(');
        $this->assertNotFalse($debut);
        $fin = strpos($pos, 'form.submit();', $debut);
        $this->assertNotFalse($fin);
        $this->assertStringNotContainsString('localStorage.removeItem', substr($pos, $debut, $fin - $debut));

        $file = file_get_contents(resource_path('js/hors-ligne/file.js'));
        $this->assertStringContainsString('navigator.storage?.persist?.()', $file);
    }

    public function test_csp_autorise_service_worker_et_manifeste(): void
    {
        $csp = $this->get('/login')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("worker-src 'self'", $csp);
        $this->assertStringContainsString("manifest-src 'self'", $csp);
    }
}
