<?php

namespace Tests\Feature\Front;

use App\Models\Boutique;
use App\Models\User;
use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La vue du tableau de bord est rendue directement avec des données préparées :
 * le contrôleur utilise du SQL propre à MySQL (DATE_SUB) qui ne tourne pas sous SQLite.
 */
class DashboardViewTest extends TestCase
{
    use RefreshDatabase;

    private function rendre(array $ventes)
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $owner->id]);
        $owner->update(['boutique_id' => $boutique->id]);
        $this->actingAs($owner->fresh());

        return $this->view('dashboard', [
            'stats' => [], 'totaux' => [],
            'ventesChart' => ['labels' => [], 'data' => []],
            'produitsChart' => ['labels' => [], 'data' => []],
            'dernieresVentes' => collect($ventes),
            'produitsRupture' => collect(), 'topProduits' => collect(),
            'abonnementActif' => null, 'parametresBoutique' => null,
            'boutiqueActive' => $boutique, 'user' => $owner,
        ]);
    }

    private function vente(?string $statut): Vente
    {
        $vente = new Vente(['numero_vente' => 'V-TEST-' . ($statut ?? 'null'), 'total_final' => 1000, 'statut_paiement' => $statut]);
        $vente->created_at = now();

        return $vente;
    }

    public function test_vente_impayee_affichee_impayee(): void
    {
        $this->rendre([$this->vente('impaye'), $this->vente('partiel')])
            ->assertSee('Impayée')
            ->assertSee('Partiel')
            ->assertDontSee('>Payée<', false);
    }

    public function test_statut_inconnu_jamais_affiche_paye(): void
    {
        $this->rendre([$this->vente(null)])
            ->assertSee('V-TEST-null')
            ->assertDontSee('Payée');
    }
}
