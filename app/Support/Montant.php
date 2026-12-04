<?php

namespace App\Support;

class Montant
{
    /**
     * Format d'affichage des montants : 8450000 => "8 450 000"
     */
    public static function format(int|float|string|null $montant): string
    {
        return number_format((float) ($montant ?? 0), 0, ',', ' ');
    }
}
