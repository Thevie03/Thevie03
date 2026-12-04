<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Le cas « acquisition définitive » est couvert par AcquisitionDefinitiveTest (Abonnement::dateExpirationPour) :
 * la valeur n'est pas autorisée par le schéma SQLite des tests (migration propre à MySQL).
 */
class SubscriptionServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_renouvellement_respecte_l_echeance_saisie(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $abonnement = app(SubscriptionService::class)->renew($user, [
            'type_abonnement' => 'mensuel', 'date_debut' => '2026-11-09', 'date_expiration' => '2026-12-20', 'montant' => 20900,
        ]);

        $this->assertSame('2026-12-20', $abonnement->date_expiration->toDateString());
        $this->assertSame('2026-12-20', $user->fresh()->subscription_expires_at->toDateString());
    }

    public function test_renouvellement_calcule_l_echeance_si_absente(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $abonnement = app(SubscriptionService::class)->renew($user, [
            'type_abonnement' => 'annuel', 'date_debut' => '2026-11-09', 'montant' => 180000,
        ]);

        $this->assertSame('2027-11-09', $abonnement->date_expiration->toDateString());
    }
}
