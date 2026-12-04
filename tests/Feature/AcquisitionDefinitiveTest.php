<?php

namespace Tests\Feature;

use App\Models\Abonnement;
use Carbon\Carbon;
use Tests\TestCase;

class AcquisitionDefinitiveTest extends TestCase
{
    public function test_acquisition_definitive_ignore_l_echeance_envoyee_par_le_formulaire(): void
    {
        // L'ancien script envoyait +1 mois même pour une acquisition définitive
        $expiration = Abonnement::dateExpirationPour('acquisition_definitive', Carbon::parse('2026-11-09'), '2026-12-09');

        $this->assertSame(2126, $expiration->year);
    }

    public function test_echeance_saisie_respectee_pour_les_autres_formules(): void
    {
        $this->assertSame('2027-03-01', Abonnement::dateExpirationPour('trimestriel', Carbon::parse('2026-11-09'), '2027-03-01')->toDateString());
    }

    public function test_echeance_calculee_si_absente(): void
    {
        $debut = Carbon::parse('2026-11-09');
        $this->assertSame('2026-12-09', Abonnement::dateExpirationPour('mensuel', $debut, null)->toDateString());
        $this->assertSame('2027-02-09', Abonnement::dateExpirationPour('trimestriel', $debut, '')->toDateString());
        $this->assertSame('2027-05-09', Abonnement::dateExpirationPour('semestriel', $debut, null)->toDateString());
        $this->assertSame('2027-11-09', Abonnement::dateExpirationPour('annuel', $debut, null)->toDateString());
        $this->assertSame('2026-11-09', $debut->toDateString(), 'la date de début ne doit pas être modifiée');
    }
}
