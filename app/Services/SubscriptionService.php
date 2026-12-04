<?php

namespace App\Services;

use App\Models\Abonnement;
use App\Models\User;
use Carbon\Carbon;

class SubscriptionService
{
    public function renew(User $user, array $payload): Abonnement
    {
        $dateDebut = Carbon::parse($payload['date_debut'] ?? now());
        // Même règle que les paiements : l'acquisition définitive n'expire pas, même si une échéance est envoyée
        $dateExpiration = Abonnement::dateExpirationPour($payload['type_abonnement'], $dateDebut, $payload['date_expiration'] ?? null);

        $abonnement = $user->abonnements()->create([
            'type_abonnement' => $payload['type_abonnement'],
            'date_debut' => $dateDebut,
            'date_expiration' => $dateExpiration,
            'statut' => $payload['statut'] ?? Abonnement::STATUT_ACTIF,
            'montant' => $payload['montant'] ?? 0,
            'notes' => $payload['notes'] ?? null,
        ]);

        $user->forceFill([
            'subscription_status' => $abonnement->statut,
            'subscription_expires_at' => $abonnement->date_expiration,
        ])->save();

        return $abonnement;
    }
}

