<?php

namespace App\Support;

use App\Models\Produit;

/**
 * Codes-barres des produits.
 * Codes générés : EAN-13 « interne » (préfixe 2, réservé à l'usage en magasin par GS1), lisibles par toute douchette.
 * Les codes saisis (code fabricant EAN/UPC, anciens codes PRD-…) sont conservés tels quels.
 */
class CodeBarre
{
    /** Clé de contrôle EAN-13 pour les 12 premiers chiffres. */
    public static function cleEan13(string $douzeChiffres): int
    {
        $somme = 0;
        foreach (str_split($douzeChiffres) as $i => $chiffre) {
            $somme += (int) $chiffre * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $somme % 10) % 10;
    }

    public static function estEan13Valide(string $code): bool
    {
        return (bool) preg_match('/^\d{13}$/', $code)
            && self::cleEan13(substr($code, 0, 12)) === (int) $code[12];
    }

    /** Nouveau code EAN-13 interne, jamais utilisé par un autre produit (toutes boutiques). */
    public static function generer(): string
    {
        do {
            $base = '2' . str_pad((string) random_int(0, 99_999_999_999), 11, '0', STR_PAD_LEFT);
            $code = $base . self::cleEan13($base);
        } while (Produit::withoutGlobalScopes()->where('code_produit', $code)->exists());

        return $code;
    }

    /** Symbologie à utiliser pour dessiner le code (JsBarcode). */
    public static function format(string $code): string
    {
        return self::estEan13Valide($code) ? 'EAN13' : 'CODE128';
    }
}
