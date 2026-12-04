<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Caisse;
use App\Models\Boutique;
use App\Models\User;

class CaisseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $cosmetica = Boutique::where('nom', 'Cosmetica')->first();
        $abaya = Boutique::where('nom', 'Maison des Abaya')->first();

        $employeCosmetica = User::where('boutique_id', $cosmetica->id)->first();
        $employeAbaya = User::where('boutique_id', $abaya->id)->first();

        // Caisse pour Cosmetica
        Caisse::create([
            'boutique_id' => $cosmetica->id,
            'user_id' => $employeCosmetica->id,
            'solde_ouverture' => 100000,
            'solde_fermeture' => null,
            'date' => now()->subDays(30),
            'statut' => 'ouverte',
            'notes' => 'Caisse principale de la boutique Cosmetica',
        ]);

        // Caisse pour Maison des Abaya
        Caisse::create([
            'boutique_id' => $abaya->id,
            'user_id' => $employeAbaya->id,
            'solde_ouverture' => 200000,
            'solde_fermeture' => null,
            'date' => now()->subDays(25),
            'statut' => 'ouverte',
            'notes' => 'Caisse principale de la boutique Maison des Abaya',
        ]);

        // Caisse de secours pour Cosmetica
        Caisse::create([
            'boutique_id' => $cosmetica->id,
            'user_id' => $employeCosmetica->id,
            'solde_ouverture' => 50000,
            'solde_fermeture' => 45000,
            'date' => now()->subDays(20),
            'statut' => 'fermee',
            'notes' => 'Caisse de secours utilisée temporairement',
        ]);

        // Caisse temporaire pour Maison des Abaya
        Caisse::create([
            'boutique_id' => $abaya->id,
            'user_id' => $employeAbaya->id,
            'solde_ouverture' => 75000,
            'solde_fermeture' => null,
            'date' => now()->subDays(10),
            'statut' => 'ouverte',
            'notes' => 'Caisse spéciale pour événement promotionnel',
        ]);
    }
}
