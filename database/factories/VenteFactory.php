<?php

namespace Database\Factories;

use App\Models\Boutique;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vente>
 */
class VenteFactory extends Factory
{
    public function definition()
    {
        $boutique = Boutique::factory();

        return [
            'boutique_id' => $boutique,
            'user_id' => User::factory()->state(fn () => ['role' => 'employe']),
            'total' => 1000,
            'remise' => 0,
            'total_final' => 1000,
            'montant_paye' => 1000,
            'solde_restant' => 0,
            'statut_paiement' => 'complet',
            'mode_paiement' => 'especes',
            'numero_vente' => '',
        ];
    }
}
