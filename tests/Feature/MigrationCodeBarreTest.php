<?php

namespace Tests\Feature;

use App\Models\Produit;
use App\Support\CodeBarre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MigrationCodeBarreTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_produits_sans_code_en_recoivent_un_et_les_autres_sont_conserves(): void
    {
        $sans = Produit::factory()->create();
        $vide = Produit::factory()->create();
        $avec = Produit::factory()->create(['code_produit' => 'PRD-GARDE001']);
        DB::table('produits')->where('id', $sans->id)->update(['code_produit' => null]);
        DB::table('produits')->where('id', $vide->id)->update(['code_produit' => '']);

        $migration = require database_path('migrations/2026_11_11_090000_attribuer_code_barre_aux_produits_sans_code.php');
        $migration->up();

        $this->assertTrue(CodeBarre::estEan13Valide(DB::table('produits')->where('id', $sans->id)->value('code_produit')));
        $this->assertTrue(CodeBarre::estEan13Valide(DB::table('produits')->where('id', $vide->id)->value('code_produit')));
        $this->assertSame('PRD-GARDE001', DB::table('produits')->where('id', $avec->id)->value('code_produit'));
    }
}
