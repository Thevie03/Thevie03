<?php

use App\Support\CodeBarre;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tout produit doit avoir un code-barres : ceux qui n'en ont pas reçoivent un EAN-13 interne.
 * Les codes existants (PRD-…, codes fabricant) sont conservés.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('produits')
            ->where(fn ($q) => $q->whereNull('code_produit')->orWhere('code_produit', ''))
            ->orderBy('id')
            ->pluck('id')
            ->each(fn ($id) => DB::table('produits')->where('id', $id)->update(['code_produit' => CodeBarre::generer()]));
    }

    public function down(): void
    {
        // Pas de retour arrière : retirer des codes-barres déjà imprimés n'aurait pas de sens.
    }
};
