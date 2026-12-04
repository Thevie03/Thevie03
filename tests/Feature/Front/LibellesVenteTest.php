<?php

namespace Tests\Feature\Front;

use App\Models\Vente;
use App\Support\LibellesVente;
use Tests\TestCase;

class LibellesVenteTest extends TestCase
{
    private function vente(array $attributs): Vente
    {
        return new Vente($attributs + ['total_final' => 10000]);
    }

    public function test_statuts_de_paiement(): void
    {
        $this->assertSame(['Payée', 'success'], LibellesVente::statut($this->vente(['statut_paiement' => 'complet', 'solde_restant' => 0])));
        $this->assertSame(['Partiel', 'warning'], LibellesVente::statut($this->vente(['statut_paiement' => 'partiel', 'solde_restant' => 4000])));
        $this->assertSame(['Impayée', 'danger'], LibellesVente::statut($this->vente(['statut_paiement' => 'impaye', 'solde_restant' => 10000])));
    }

    public function test_statut_deduit_du_solde_pour_les_anciennes_ventes(): void
    {
        // Anciennes ventes sans solde enregistré : on le déduit du montant payé
        $this->assertSame(['Partiel', 'warning'], LibellesVente::statut($this->vente(['solde_restant' => null, 'montant_paye' => 2500])));
        $this->assertSame(['Payée', 'success'], LibellesVente::statut($this->vente(['solde_restant' => null, 'montant_paye' => 10000])));
        $this->assertSame(6000.0, LibellesVente::resteDu($this->vente(['solde_restant' => null, 'montant_paye' => 4000])));
    }

    public function test_libelles_des_modes(): void
    {
        $this->assertSame('Espèces', LibellesVente::mode('especes'));
        $this->assertSame('Mobile Money', LibellesVente::mode('mobile_money'));
        $this->assertSame('Carte', LibellesVente::mode('carte'));
        $this->assertSame('Virement', LibellesVente::mode('virement'));
        $this->assertSame('—', LibellesVente::mode(null));
    }
}
