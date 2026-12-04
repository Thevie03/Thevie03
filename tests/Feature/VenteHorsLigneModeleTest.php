<?php

namespace Tests\Feature;

use App\Models\Vente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VenteHorsLigneModeleTest extends TestCase
{
    use RefreshDatabase;

    public function test_numero_vente_suit_la_date_reelle(): void
    {
        $v1 = Vente::factory()->create(['created_at' => '2026-11-09 18:30:00', 'numero_vente' => '']);
        $v2 = Vente::factory()->create(['created_at' => '2026-11-09 18:30:00', 'numero_vente' => '']);

        $this->assertStringStartsWith('V-20261109-', $v1->numero_vente);
        $this->assertSame('V-20261109-0002', $v2->numero_vente);
    }

    public function test_ajouter_motif_verification(): void
    {
        $vente = Vente::factory()->create();

        $vente->ajouterMotifVerification('Prix modifié');
        $vente->ajouterMotifVerification('Prix modifié');
        $vente->ajouterMotifVerification('Caisse fermée');

        $vente->refresh();
        $this->assertTrue($vente->a_verifier);
        $this->assertSame(['Prix modifié', 'Caisse fermée'], $vente->motifs_verification);
    }
}
