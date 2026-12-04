<?php

namespace App\Support;

/**
 * Correspondance entre l'icône enregistrée pour une catégorie (valeur historique
 * Font Awesome, ex. « fas fa-gem », conservée en base et dans les formulaires)
 * et l'icône Lucide affichée dans la nouvelle interface.
 *
 * Seules des icônes déclarées dans resources/js/icons.js sont utilisées.
 */
class ApparenceCategorie
{
    public const ICONES = [
        'fas fa-tag' => 'tags',
        'fas fa-palette' => 'palette',
        'fas fa-tshirt' => 'package',
        'fas fa-gem' => 'badge-check',
        'fas fa-spa' => 'life-buoy',
        'fas fa-paint-brush' => 'palette',
        'fas fa-wind' => 'refresh-cw',
        'fas fa-shoe-prints' => 'boxes',
        'fas fa-ring' => 'badge-check',
        'fas fa-laptop' => 'monitor-smartphone',
        'fas fa-home' => 'store',
        'fas fa-dumbbell' => 'layers',
        'fas fa-book' => 'file-text',
        'fas fa-utensils' => 'shopping-cart',
        'fas fa-heart' => 'shield-check',
        'fas fa-baby' => 'user',
        'fas fa-box' => 'package',
        'fas fa-star' => 'badge-check',
        'fas fa-crown' => 'shield',
        'fas fa-gift' => 'package-plus',
    ];

    /** Icône Lucide pour une valeur d'icône enregistrée (repli : « tags »). */
    public static function icone(?string $valeur): string
    {
        return self::ICONES[trim((string) $valeur)] ?? 'tags';
    }
}
