<?php

namespace Tests\Feature\Front;

use App\Support\Contact;
use App\Support\Formules;
use App\Support\Montant;
use Tests\TestCase;

class FormulesTest extends TestCase
{
    public function test_economies_calculees_depuis_le_mensuel(): void
    {
        $formules = collect(Formules::all())->keyBy('nom');

        $this->assertSame(0, $formules['Mensuel']['economie']);
        $this->assertSame(6700, $formules['Trimestriel']['economie']);
        $this->assertSame(70800, $formules['Annuel']['economie']);
        $this->assertSame(15000, $formules['Annuel']['prix_par_mois']);
        $this->assertTrue($formules['Annuel']['mise_en_avant']);
        $this->assertFalse($formules['Mensuel']['mise_en_avant']);
    }

    public function test_sans_formule_mensuelle_pas_d_exception_et_economie_nulle(): void
    {
        config(['thevie.formules' => [['nom' => 'Annuel', 'prix' => 180000, 'periode' => 'an', 'mois' => 12]]]);

        $formules = Formules::all();

        $this->assertSame(0, $formules[0]['economie']);
        $this->assertFalse($formules[0]['mise_en_avant']);
    }

    public function test_format_des_montants(): void
    {
        $this->assertSame('8 450 000', Montant::format(8450000));
        $this->assertSame('20 900', Montant::format('20900.00'));
        $this->assertSame('0', Montant::format(null));
        $this->assertSame('-1 500', Montant::format(-1500));
    }

    public function test_lien_whatsapp(): void
    {
        $this->assertSame('https://wa.me/2250709686751', Contact::whatsappUrl());
        $this->assertSame('https://wa.me/2250709686751?text=Bonjour%20TheVie', Contact::whatsappUrl('Bonjour TheVie'));
    }
}
