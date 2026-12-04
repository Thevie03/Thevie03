<?php

namespace Tests\Feature\Front;

use Tests\TestCase;

/**
 * Le gabarit construit la classe de thème dynamiquement (theme-{{ $theme }}) : Tailwind ne la voit pas
 * dans les vues et retirerait ses styles si elle n'était pas explicitement conservée (safelist).
 */
class ThemesCompilesTest extends TestCase
{
    public function test_tous_les_themes_de_boutique_sont_dans_le_css_compile(): void
    {
        $manifeste = public_path('build/manifest.json');
        if (!is_file($manifeste)) {
            $this->markTestSkipped('CSS non compilé (lancer npm run build).');
        }

        $css = collect(json_decode(file_get_contents($manifeste), true))
            ->flatMap(fn ($entree) => array_merge([$entree['file'] ?? ''], $entree['css'] ?? []))
            ->filter(fn ($fichier) => str_ends_with($fichier, '.css'))
            ->map(fn ($fichier) => file_get_contents(public_path('build/' . $fichier)))
            ->implode("\n");

        foreach (config('thevie.themes') as $theme) {
            $this->assertStringContainsString('.theme-' . $theme, $css, "Le thème « $theme » manque dans le CSS compilé.");
        }
    }
}
