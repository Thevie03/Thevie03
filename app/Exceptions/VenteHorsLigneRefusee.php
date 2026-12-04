<?php

namespace App\Exceptions;

/**
 * Vente hors ligne refusée pour une raison de sécurité (autre boutique, autre vendeur).
 * Les raisons métier (stock, prix, produit désactivé…) ne refusent jamais une vente hors ligne.
 */
class VenteHorsLigneRefusee extends \RuntimeException
{
}
