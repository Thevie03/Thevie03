<?php

namespace App\Support;

class Formules
{
    /**
     * Formules d'abonnement enrichies de l'économie réalisée par rapport au tarif mensuel.
     */
    public static function all(): array
    {
        $formules = config('thevie.formules', []);
        $mensuel = collect($formules)->firstWhere('mois', 1)['prix'] ?? null;

        return array_map(function (array $formule) use ($mensuel) {
            $mois = max(1, (int) $formule['mois']);
            $economie = ($mensuel && $mois > 1) ? max(0, (int) ($mensuel * $mois - $formule['prix'])) : 0;

            return array_merge($formule, [
                'mise_en_avant' => (bool) ($formule['mise_en_avant'] ?? false),
                'economie' => $economie,
                'prix_par_mois' => (int) round($formule['prix'] / $mois),
            ]);
        }, $formules);
    }
}
