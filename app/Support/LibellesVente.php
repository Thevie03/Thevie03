<?php

namespace App\Support;

use App\Models\Vente;

class LibellesVente
{
    private const MODES = [
        'especes' => 'Espèces',
        'mobile_money' => 'Mobile Money',
        'carte' => 'Carte',
    ];

    /**
     * Reste à payer ; pour les anciennes ventes sans solde enregistré, déduit du montant payé.
     */
    public static function resteDu(Vente $vente): float
    {
        if ($vente->solde_restant !== null) {
            return max(0, (float) $vente->solde_restant);
        }

        return max(0, (float) $vente->total_final - (float) ($vente->montant_paye ?? 0));
    }

    /**
     * Libellé et ton (badge) du statut de paiement : [libellé, ton].
     */
    public static function statut(Vente $vente): array
    {
        if ($vente->statut_paiement === 'impaye') {
            return ['Impayée', 'danger'];
        }

        return self::resteDu($vente) > 0 ? ['Partiel', 'warning'] : ['Payée', 'success'];
    }

    public static function mode(?string $mode): string
    {
        if (!$mode) {
            return '—';
        }

        return self::MODES[$mode] ?? ucfirst(str_replace('_', ' ', $mode));
    }
}
