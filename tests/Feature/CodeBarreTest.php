<?php

namespace Tests\Feature;

use App\Models\Produit;
use App\Support\CodeBarre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodeBarreTest extends TestCase
{
    use RefreshDatabase;

    public function test_cle_de_controle_ean13(): void
    {
        // Exemples réels : 4006381333931 (Stabilo), 3017620422003 (Nutella)
        $this->assertTrue(CodeBarre::estEan13Valide('4006381333931'));
        $this->assertTrue(CodeBarre::estEan13Valide('3017620422003'));
        $this->assertFalse(CodeBarre::estEan13Valide('4006381333932'));
        $this->assertFalse(CodeBarre::estEan13Valide('PRD-7GNZZGOZ'));
        $this->assertFalse(CodeBarre::estEan13Valide('123'));
        $this->assertSame(1, CodeBarre::cleEan13('400638133393'));
    }

    public function test_code_genere_est_un_ean13_interne_valide(): void
    {
        $code = CodeBarre::generer();

        $this->assertMatchesRegularExpression('/^2\d{12}$/', $code, 'préfixe 2x réservé à l\'usage interne du magasin');
        $this->assertTrue(CodeBarre::estEan13Valide($code));
    }

    public function test_code_genere_jamais_deja_utilise(): void
    {
        $existant = CodeBarre::generer();
        Produit::factory()->create(['code_produit' => $existant]);

        for ($i = 0; $i < 20; $i++) {
            $this->assertNotSame($existant, CodeBarre::generer());
        }
    }

    public function test_format_pour_l_affichage(): void
    {
        $this->assertSame('EAN13', CodeBarre::format('4006381333931'));
        $this->assertSame('CODE128', CodeBarre::format('PRD-7GNZZGOZ'));
        $this->assertSame('CODE128', CodeBarre::format('4006381333932'));
    }
}
