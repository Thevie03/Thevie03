# Refonte Tailwind TheVie (étapes 1 à 3) — Plan de réalisation

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**But :** installer Tailwind CSS et sa charte, puis livrer la landing page publique, les pages de connexion et le nouveau gabarit de l'application avec son tableau de bord.

**Architecture :**
- Tailwind 3.4 est compilé par Vite, dans un nouveau jeu de gabarits `layouts/tw/*` qui ne charge jamais Bootstrap.
- Les anciens écrans restent sur `layouts.app` (Bootstrap) tant qu'ils ne sont pas migrés.
- La couleur principale est portée par des variables CSS. Une classe `theme-xxx` sur `<html>` la fait varier selon la boutique.
- L'interface est construite avec des composants Blade anonymes `<x-ui.*>`, sans logique métier.

**Tech Stack :** Laravel 9.52, PHP 8.2, Vite 4, laravel-vite-plugin 0.8, Tailwind CSS 3.4 avec `@tailwindcss/forms`, Alpine.js 3, Chart.js 4, Lucide, polices `@fontsource` (Plus Jakarta Sans, JetBrains Mono). Tests : PHPUnit 9, sur SQLite en mémoire.

**Spec :** `docs/superpowers/specs/2026-11-09-refonte-tailwind-design.md`

**Contexte projet :**
- Le projet **n'est pas un dépôt git**. Chaque tâche se termine par un « point de contrôle » au lieu d'un commit : tous les tests de la tâche passent, et `php -l` passe sur les fichiers PHP modifiés.
- Ne jamais écrire de fichier avec PowerShell (`Set-Content`/`Out-File`) : utiliser Edit/Write, en UTF-8.
- Les commandes se lancent depuis la racine du projet : `C:\Users\WMC\Desktop\CLE SANDISK\APP GESTIONCAISSE THEVIE`.
- `php artisan test` utilise SQLite en mémoire (forcé dans `phpunit.xml`). Le tableau de bord contient du SQL propre à MySQL (`DATE_SUB`) : il se vérifie par la recette HTTP sur MySQL (tâche 7), pas par PHPUnit.
- Base de référence des tests : **24 réussis, 4 échecs connus**, antérieurs à ce chantier : 3 dans `ProfileTest`/`PasswordUpdateTest` (redirection vers `/dashboard`) et `DashboardTotalsTest` (`DATE_SUB` sous SQLite). Ces 4 échecs ne doivent pas changer. `ExampleTest` est réécrit à la tâche 4.

## Global Constraints

- Reprendre **uniquement le style** de la référence, jamais ses fonctions. Aucune fonction absente de l'application n'est affichée : ni import CSV, ni « Fermer la caisse », ni « Synchronisé », ni recherche globale ⌘K.
- Tailwind **3.4**, Vite **4**, `laravel-vite-plugin` **0.8**. Pas de Tailwind 4.
- Polices hébergées dans le projet via `@fontsource`. Aucun appel à Google Fonts ni à un CDN dans les gabarits `layouts/tw/*`.
- Icônes : Lucide via `<i data-lucide="nom-en-kebab">`. Pas de Font Awesome dans les nouveaux gabarits.
- Thèmes boutique : `default` (indigo `#4F46E5`), `blue`, `green` (émeraude), `purple` (violet), `orange`, `abaya` (rouge `#DC2626`). Toute autre valeur retombe sur `default`. La landing page et les pages de connexion sont toujours en `default`.
- Montants, quantités et références en police mono avec chiffres tabulaires.
- Tarifs : Mensuel 20 900 FCFA / mois, Trimestriel 56 000 FCFA / 3 mois, Annuel 180 000 FCFA / an (mis en avant). Économie calculée : 6 700 et 70 800 FCFA ; annuel = 15 000 FCFA / mois.
- Contact : `thevie06@gmail.com`, `07 09 68 67 51`, WhatsApp `2250709686751`.
- Toutes les formules : « Toutes les fonctionnalités » et « 3 utilisateurs : vous + 2 employés ». Interdit : « Employés illimités », « Installation et formation incluses », « Support local », « Support prioritaire », « Multi-boutiques ».
- Aucune route, aucun contrôleur, aucune règle d'accès n'est modifié, sauf la route `/`. Les menus suivent exactement `canAccessSidebarItem` et les rôles actuels.
- Contraste du texte : au moins 4,5:1, niveau WCAG AA (boutons blancs sur `primary-600`).
- Responsive : lisible à partir de 360 px de large.

## Review Focus

1. **Thème de boutique inconnu ou vide** (`null`, `'inconnu'`) → la page s'affiche en `theme-default`, sans erreur. Test : tâche 6.
2. **Employé aux droits limités** → la nouvelle barre latérale n'affiche que les menus autorisés, exactement comme l'ancienne. Aucun menu Administration ni super admin. Test : tâche 6.
3. **Super admin sans boutique sélectionnée** → le gabarit s'affiche, le menu d'administration apparaît, et un lien « Choisir une boutique » est proposé. Aucune erreur sur la boutique nulle. Test : tâche 6.
4. **Valeurs très longues** (montant `1 000 000 000`, nom de boutique de 80 caractères) → elles sont tronquées avec `truncate`, la valeur complète reste dans `title`, et la carte ne déborde pas. Test : tâche 2.
5. **Configuration des tarifs incomplète** (pas de formule à 1 mois) → aucune exception, l'économie affichée vaut 0 et la ligne « Économisez » est masquée. Test : tâche 3.

---

## Structure des fichiers

| Fichier | Responsabilité |
|---|---|
| `package.json`, `vite.config.js`, `tailwind.config.js`, `postcss.config.js` | Outillage front |
| `resources/css/app.css` | Directives Tailwind, variables de thème, styles de base |
| `resources/js/app.js` | Alpine, Chart.js, polices, rendu des icônes |
| `resources/js/icons.js` | Liste des icônes Lucide utilisées (pour un bundle léger) |
| `app/Http/Middleware/SecurityHeaders.php` | CSP : autorise le serveur Vite uniquement en local |
| `resources/views/components/ui/*.blade.php` | Bibliothèque de composants |
| `config/thevie.php` | Nom, contact, formules, thèmes autorisés |
| `app/Support/Formules.php` | Formules enrichies (économie, prix par mois) |
| `app/Support/Montant.php` | Format des montants `8 450 000` |
| `app/Support/Contact.php` | Lien WhatsApp avec message prérempli |
| `resources/views/layouts/tw/partials/head.blade.php` | `<head>` commun |
| `resources/views/layouts/tw/public.blade.php` | Gabarit de la landing page |
| `resources/views/landing/index.blade.php` | Landing page |
| `resources/views/layouts/tw/guest.blade.php` | Gabarit des pages de connexion |
| `resources/views/auth/{login,forgot-password,reset-password,confirm-password}.blade.php` | Pages de connexion réécrites |
| `resources/views/layouts/tw/app.blade.php` | Gabarit de l'application |
| `resources/views/layouts/tw/partials/{sidebar,topbar}.blade.php` | Barre latérale et barre du haut |
| `resources/views/dashboard.blade.php` | Tableau de bord réécrit |
| `tests/TestCase.php` | `withoutVite()` pour tous les tests |
| `tests/Feature/Front/*.php` | Tests du front |

---

### Task 1 : Outillage Tailwind/Vite et CSP de développement

**Files:**
- Modify : `package.json`
- Create : `vite.config.js`, `tailwind.config.js`, `postcss.config.js`, `resources/css/app.css`, `resources/js/app.js`, `resources/js/icons.js`
- Modify : `app/Http/Middleware/SecurityHeaders.php`
- Modify : `tests/TestCase.php`
- Test : `tests/Feature/Front/SecurityHeadersViteTest.php`

**Interfaces :**
- Produit :
  - les entrées Vite `resources/css/app.css` et `resources/js/app.js` ;
  - les classes Tailwind `primary-50` à `primary-900`, `font-sans` et `font-mono` ;
  - la fonction globale `window.renderIcons()` et l'objet `window.Chart` ;
  - les classes de thème `theme-default|blue|green|purple|orange|abaya` sur `<html>`.

- [ ] **Étape 1 : écrire le test qui échoue**

Créer `tests/Feature/Front/SecurityHeadersViteTest.php` :

```php
<?php

namespace Tests\Feature\Front;

use Tests\TestCase;

class SecurityHeadersViteTest extends TestCase
{
    protected function tearDown(): void
    {
        @unlink(public_path('hot'));
        parent::tearDown();
    }

    public function test_csp_autorise_le_serveur_vite_en_local(): void
    {
        $this->app['env'] = 'local';
        file_put_contents(public_path('hot'), 'http://127.0.0.1:5173');

        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringContainsString('http://127.0.0.1:5173', $csp);
        $this->assertStringContainsString('ws://127.0.0.1:5173', $csp);
    }

    public function test_csp_n_autorise_jamais_vite_en_production(): void
    {
        $this->app['env'] = 'production';
        file_put_contents(public_path('hot'), 'http://127.0.0.1:5173');

        $csp = $this->get('/login')->headers->get('Content-Security-Policy');

        $this->assertStringNotContainsString('5173', $csp);
    }
}
```

Dans `tests/TestCase.php`, désactiver Vite pour tous les tests, pour qu'ils ne dépendent pas d'une compilation :

```php
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Les vues Tailwind utilisent @vite : les tests ne dépendent pas de public/build
        $this->withoutVite();
    }
}
```

Si `tests/TestCase.php` contient déjà d'autres méthodes, ajouter uniquement la méthode `setUp()` et conserver le reste.

- [ ] **Étape 2 : lancer le test et vérifier qu'il échoue**

Run : `php artisan test --filter=SecurityHeadersViteTest`
Expected : `test_csp_autorise_le_serveur_vite_en_local` échoue, car la CSP ne contient pas `127.0.0.1:5173`. Le test production passe déjà.

- [ ] **Étape 3 : implémenter la CSP de développement**

Dans `app/Http/Middleware/SecurityHeaders.php`, remplacer le bloc qui construit `$csp` par :

```php
        // En développement (npm run dev), autoriser le serveur Vite local. Jamais en production.
        $viteHttp = '';
        $viteWs = '';
        if (app()->environment('local') && is_file(public_path('hot'))) {
            $hot = rtrim(trim((string) file_get_contents(public_path('hot'))), '/');
            if (preg_match('#^https?://[^\s;\'"]+$#', $hot)) {
                $viteHttp = ' ' . $hot;
                $viteWs = ' ' . preg_replace('#^http#', 'ws', $hot);
            }
        }

        // Content Security Policy (CSP) - Basique, peut être ajusté selon les besoins
        $csp = "default-src 'self'; " .
               "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.bunny.net{$viteHttp}; " .
               "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.bunny.net{$viteHttp}; " .
               "font-src 'self' data: https://fonts.bunny.net https://cdnjs.cloudflare.com{$viteHttp}; " .
               "img-src 'self' data: https:; " .
               "connect-src 'self'{$viteHttp}{$viteWs}; " .
               "frame-ancestors 'self';";
```

- [ ] **Étape 4 : installer et configurer l'outillage front**

Remplacer `package.json` :

```json
{
    "private": true,
    "type": "module",
    "scripts": {
        "dev": "vite",
        "build": "vite build"
    },
    "devDependencies": {
        "@tailwindcss/forms": "^0.5.9",
        "autoprefixer": "^10.4.20",
        "laravel-vite-plugin": "^0.8.1",
        "postcss": "^8.4.49",
        "tailwindcss": "^3.4.17",
        "vite": "^4.5.5"
    },
    "dependencies": {
        "@fontsource/jetbrains-mono": "^5.1.1",
        "@fontsource/plus-jakarta-sans": "^5.1.1",
        "alpinejs": "^3.14.8",
        "axios": "^1.1.2",
        "chart.js": "^4.4.7",
        "lodash": "^4.17.19",
        "lucide": "^0.468.0"
    }
}
```

Run : `npm install`
Expected : installation terminée sans erreur (`added N packages`).

Créer `vite.config.js` :

```js
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
});
```

Créer `postcss.config.js` :

```js
export default {
    plugins: {
        tailwindcss: {},
        autoprefixer: {},
    },
};
```

Créer `tailwind.config.js` :

```js
import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

// Couleur principale pilotée par les variables CSS du thème de la boutique
const primary = Object.fromEntries(
    [50, 100, 200, 300, 400, 500, 600, 700, 800, 900].map((n) => [n, `rgb(var(--primary-${n}) / <alpha-value>)`]),
);

export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', ...defaultTheme.fontFamily.sans],
                mono: ['"JetBrains Mono"', ...defaultTheme.fontFamily.mono],
            },
            colors: { primary },
        },
    },
    plugins: [forms],
};
```

Créer `resources/css/app.css`. Les valeurs sont les palettes Tailwind en RGB. Pour `green` et `orange`, la palette est décalée d'un cran vers le foncé, afin que le texte blanc sur `primary-600` atteigne 4,5:1.

```css
@tailwind base;
@tailwind components;
@tailwind utilities;

@layer base {
    :root,
    .theme-default {
        --primary-50: 238 242 255; --primary-100: 224 231 255; --primary-200: 199 210 254;
        --primary-300: 165 180 252; --primary-400: 129 140 248; --primary-500: 99 102 241;
        --primary-600: 79 70 229; --primary-700: 67 56 202; --primary-800: 55 48 163; --primary-900: 49 46 129;
    }
    .theme-blue {
        --primary-50: 239 246 255; --primary-100: 219 234 254; --primary-200: 191 219 254;
        --primary-300: 147 197 253; --primary-400: 96 165 250; --primary-500: 59 130 246;
        --primary-600: 37 99 235; --primary-700: 29 78 216; --primary-800: 30 64 175; --primary-900: 30 58 138;
    }
    .theme-green {
        --primary-50: 236 253 245; --primary-100: 209 250 229; --primary-200: 167 243 208;
        --primary-300: 110 231 183; --primary-400: 52 211 153; --primary-500: 16 185 129;
        --primary-600: 4 120 87; --primary-700: 6 95 70; --primary-800: 6 78 59; --primary-900: 2 44 34;
    }
    .theme-purple {
        --primary-50: 245 243 255; --primary-100: 237 233 254; --primary-200: 221 214 254;
        --primary-300: 196 181 253; --primary-400: 167 139 250; --primary-500: 139 92 246;
        --primary-600: 124 58 237; --primary-700: 109 40 217; --primary-800: 91 33 182; --primary-900: 76 29 149;
    }
    .theme-orange {
        --primary-50: 255 247 237; --primary-100: 255 237 213; --primary-200: 254 215 170;
        --primary-300: 253 186 116; --primary-400: 251 146 60; --primary-500: 249 115 22;
        --primary-600: 194 65 12; --primary-700: 154 52 18; --primary-800: 124 45 18; --primary-900: 67 20 7;
    }
    .theme-abaya {
        --primary-50: 254 242 242; --primary-100: 254 226 226; --primary-200: 254 202 202;
        --primary-300: 252 165 165; --primary-400: 248 113 113; --primary-500: 239 68 68;
        --primary-600: 220 38 38; --primary-700: 185 28 28; --primary-800: 153 27 27; --primary-900: 127 29 29;
    }

    html {
        @apply bg-slate-50 font-sans text-slate-900 antialiased;
    }

    [x-cloak] {
        display: none !important;
    }

    .font-mono {
        font-variant-numeric: tabular-nums;
    }
}
```

Créer `resources/js/icons.js` :

```js
// Seules les icônes réellement utilisées sont importées (bundle léger)
import {
    AlertTriangle, Archive, ArrowRight, Banknote, Bell, Check, ChevronDown, ChevronRight, Clock,
    CreditCard, FileText, History, Inbox, LayoutDashboard, LifeBuoy, LogOut, Mail, Menu,
    MessageCircle, MonitorSmartphone, Package, Phone, Plus, Receipt, Settings, ShieldCheck,
    ShoppingCart, Smartphone, Store, Tags, TrendingDown, TrendingUp, Truck, User, UserCog, Users,
    Wallet, Warehouse, X,
} from 'lucide';

export const icons = {
    AlertTriangle, Archive, ArrowRight, Banknote, Bell, Check, ChevronDown, ChevronRight, Clock,
    CreditCard, FileText, History, Inbox, LayoutDashboard, LifeBuoy, LogOut, Mail, Menu,
    MessageCircle, MonitorSmartphone, Package, Phone, Plus, Receipt, Settings, ShieldCheck,
    ShoppingCart, Smartphone, Store, Tags, TrendingDown, TrendingUp, Truck, User, UserCog, Users,
    Wallet, Warehouse, X,
};
```

Créer `resources/js/app.js` :

```js
import '@fontsource/plus-jakarta-sans/400.css';
import '@fontsource/plus-jakarta-sans/500.css';
import '@fontsource/plus-jakarta-sans/600.css';
import '@fontsource/plus-jakarta-sans/700.css';
import '@fontsource/plus-jakarta-sans/800.css';
import '@fontsource/jetbrains-mono/400.css';
import '@fontsource/jetbrains-mono/600.css';

import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons } from 'lucide';
import { icons } from './icons';

window.Alpine = Alpine;
window.Chart = Chart;

// Remplace chaque <i data-lucide="nom"> par l'icône SVG correspondante
window.renderIcons = () => createIcons({ icons, attrs: { 'stroke-width': 1.75 } });
document.addEventListener('DOMContentLoaded', () => window.renderIcons());

Alpine.start();
```

- [ ] **Étape 5 : compiler**

Run : `npm run build`
Expected : `✓ built in …`, avec `public/build/manifest.json` créé.

Si Vite signale `"X" is not exported by lucide` :
1. lister les noms disponibles avec `node -e "import('lucide').then(m=>console.log(Object.keys(m).filter(k=>/Triangle|Alert/.test(k)).join(' ')))"` (adapter le motif à l'icône en cause) ;
2. remplacer le nom dans `icons.js`, par exemple `AlertTriangle` par `TriangleAlert` ;
3. mettre à jour les attributs `data-lucide` correspondants (`triangle-alert`) dans les vues des tâches suivantes.

- [ ] **Étape 6 : lancer les tests**

Run : `php artisan test --filter=SecurityHeadersViteTest`
Expected : PASS (2 tests).

Run : `php artisan test`
Expected : 26 réussis, seulement les 4 échecs connus.

- [ ] **Étape 7 : point de contrôle**

`php -l app/Http/Middleware/SecurityHeaders.php tests/TestCase.php tests/Feature/Front/SecurityHeadersViteTest.php` → aucune erreur.

---

### Task 2 : Bibliothèque de composants `<x-ui.*>`

**Files:**
- Create : `resources/views/components/ui/` :
  - `button.blade.php`, `card.blade.php`, `stat.blade.php`, `badge.blade.php`, `page-header.blade.php` ;
  - `label.blade.php`, `field-error.blade.php`, `input.blade.php`, `select.blade.php`, `textarea.blade.php` ;
  - `table.blade.php`, `progress.blade.php`, `filter-chips.blade.php`, `modal.blade.php`, `dropdown.blade.php` ;
  - `empty-state.blade.php`, `flash.blade.php`, `logo.blade.php`.
- Test : `tests/Feature/Front/UiComponentsTest.php`

**Interfaces :**
- Consomme : les classes Tailwind `primary-*` et `font-mono` (tâche 1).
- Produit :

| Composant | Signature |
|---|---|
| `button` | `<x-ui.button variant="primary\|secondary\|ghost\|danger" size="sm\|md" :href="?string" icon="?lucide" type="button\|submit">` |
| `card` | `<x-ui.card title="?" :padding="bool">` + slot nommé `actions` |
| `stat` | `<x-ui.stat label value unit="?" icon="?" tone="primary\|success\|warning\|danger" hint="?" trend="?up\|down">` |
| `badge` | `<x-ui.badge tone="success\|warning\|danger\|info\|neutral" :dot="bool">` |
| `page-header` | `<x-ui.page-header title subtitle="?">` + slot actions |
| `label`, `field-error` | `<x-ui.label for>`, `<x-ui.field-error name>` |
| `input` | `<x-ui.input name label="?" type="text" :value="?">` |
| `select` | `<x-ui.select name label="?">` + options en slot |
| `textarea` | `<x-ui.textarea name label="?" :value="?">` |
| `table` | `<x-ui.table>` + slot `head` + slot corps |
| `progress` | `<x-ui.progress :value :max="100" :threshold="?">` |
| `filter-chips` | `<x-ui.filter-chips :chips="[['label','count','href','active'], …]">` |
| `modal` | `<x-ui.modal name title="?">`, ouvert par `$dispatch('open-modal', 'nom')` |
| `dropdown` | `<x-ui.dropdown width="w-64" align="right\|left">` + slots `trigger` et `content` |
| `empty-state` | `<x-ui.empty-state icon="inbox" title>` + slot texte |
| `flash` | `<x-ui.flash />`, qui lit `session('success'\|'error'\|'warning'\|'status')` |
| `logo` | `<x-ui.logo class="text-xl" />` |

- [ ] **Étape 1 : écrire le test qui échoue**

Créer `tests/Feature/Front/UiComponentsTest.php` :

```php
<?php

namespace Tests\Feature\Front;

use Tests\TestCase;

class UiComponentsTest extends TestCase
{
    public function test_bouton_primaire_en_lien(): void
    {
        $this->blade('<x-ui.button href="/ventes" icon="plus">Nouvelle vente</x-ui.button>')
            ->assertSee('href="/ventes"', false)
            ->assertSee('bg-primary-600', false)
            ->assertSee('data-lucide="plus"', false)
            ->assertSee('Nouvelle vente');
    }

    public function test_bouton_submit_par_defaut_type_button(): void
    {
        $this->blade('<x-ui.button>Ok</x-ui.button>')->assertSee('type="button"', false);
        $this->blade('<x-ui.button type="submit" variant="danger">Supprimer</x-ui.button>')
            ->assertSee('type="submit"', false)
            ->assertSee('bg-red-600', false);
    }

    public function test_badge_tons(): void
    {
        $this->blade('<x-ui.badge tone="danger" dot>Rupture</x-ui.badge>')
            ->assertSee('bg-red-50', false)
            ->assertSee('Rupture');
        $this->blade('<x-ui.badge tone="inexistant">X</x-ui.badge>')->assertSee('bg-slate-100', false);
    }

    public function test_stat_valeur_longue_tronquee_avec_title(): void
    {
        $this->blade('<x-ui.stat label="Valeur du stock" value="1 000 000 000" unit="FCFA" icon="wallet" hint="+12% ce mois" trend="up" />')
            ->assertSee('truncate', false)
            ->assertSee('title="1 000 000 000"', false)
            ->assertSee('font-mono', false)
            ->assertSee('text-emerald-600', false)
            ->assertSee('+12% ce mois');
    }

    public function test_progress_couleurs_et_bornes(): void
    {
        $this->blade('<x-ui.progress :value="0" :max="10" :threshold="5" />')
            ->assertSee('bg-red-500', false)->assertSee('width: 0%', false);
        $this->blade('<x-ui.progress :value="3" :max="10" :threshold="5" />')
            ->assertSee('bg-amber-500', false)->assertSee('width: 30%', false);
        $this->blade('<x-ui.progress :value="28" :max="50" :threshold="10" />')
            ->assertSee('bg-emerald-500', false)->assertSee('width: 56%', false);
        $this->blade('<x-ui.progress :value="80" :max="50" />')->assertSee('width: 100%', false);
        $this->blade('<x-ui.progress :value="5" :max="0" />')->assertSee('width: 100%', false);
    }

    public function test_input_affiche_erreur(): void
    {
        $this->withViewErrors(['email' => 'Adresse obligatoire'])
            ->blade('<x-ui.input name="email" type="email" label="Adresse email" value="a@b.c" />')
            ->assertSee('Adresse email')
            ->assertSee('Adresse obligatoire')
            ->assertSee('value="a@b.c"', false)
            ->assertSee('border-red-400', false);
    }

    public function test_input_mot_de_passe_ne_reaffiche_jamais_la_valeur(): void
    {
        $this->blade('<x-ui.input name="password" type="password" value="secret" />')
            ->assertDontSee('secret');
    }

    public function test_filter_chips_actif(): void
    {
        $this->blade('<x-ui.filter-chips :chips="$chips" />', ['chips' => [
            ['label' => 'Tous', 'count' => 142, 'href' => '/p', 'active' => true],
            ['label' => 'Parfumerie', 'count' => 22, 'href' => '/p?c=1', 'active' => false],
        ]])
            ->assertSeeInOrder(['Tous', '142', 'Parfumerie', '22'])
            ->assertSee('bg-slate-900', false);
    }

    public function test_flash_succes(): void
    {
        session()->flash('success', 'Vente enregistrée');
        $this->blade('<x-ui.flash />')->assertSee('Vente enregistrée')->assertSee('bg-emerald-50', false);
    }

    public function test_empty_state_et_logo(): void
    {
        $this->blade('<x-ui.empty-state title="Aucune vente">Rien aujourd\'hui.</x-ui.empty-state>')
            ->assertSee('Aucune vente')->assertSee('data-lucide="inbox"', false);
        $this->blade('<x-ui.logo />')->assertSee('THEVIE');
    }

    public function test_dropdown_et_modal_alpine(): void
    {
        $this->blade('<x-ui.dropdown><x-slot:trigger>Ouvrir</x-slot:trigger><x-slot:content>Menu</x-slot:content></x-ui.dropdown>')
            ->assertSee('x-data', false)->assertSee('x-cloak', false)->assertSee('Menu');
        $this->blade('<x-ui.modal name="confirmer" title="Confirmer">Sûr ?</x-ui.modal>')
            ->assertSee("open-modal.window", false)->assertSee('Confirmer');
    }
}
```

- [ ] **Étape 2 : lancer le test et vérifier qu'il échoue**

Run : `php artisan test --filter=UiComponentsTest`
Expected : FAIL avec `Unable to locate a class or view for component [ui.button]`.

- [ ] **Étape 3 : écrire les composants**

`resources/views/components/ui/button.blade.php` :

```blade
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'type' => 'button'])
@php
    $base = 'inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-100 disabled:pointer-events-none disabled:opacity-50';
    $sizes = ['sm' => 'px-3 py-1.5 text-xs', 'md' => 'px-4 py-2.5 text-sm'];
    $variants = [
        'primary' => 'bg-primary-600 text-white shadow-sm hover:bg-primary-700',
        'secondary' => 'bg-white text-slate-700 ring-1 ring-inset ring-slate-200 hover:bg-slate-50',
        'ghost' => 'text-slate-600 hover:bg-slate-100 hover:text-slate-900',
        'danger' => 'bg-red-600 text-white shadow-sm hover:bg-red-700',
    ];
    $classes = $base . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . ($variants[$variant] ?? $variants['primary']);
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="h-4 w-4"></i>@endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)<i data-lucide="{{ $icon }}" class="h-4 w-4"></i>@endif
        {{ $slot }}
    </button>
@endif
```

`resources/views/components/ui/card.blade.php` :

```blade
@props(['title' => null, 'padding' => true])
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white']) }}>
    @if ($title || isset($actions))
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4">
            <h3 class="text-sm font-semibold text-slate-900">{{ $title }}</h3>
            @isset($actions)
                <div class="flex items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div @class(['p-5' => $padding])>{{ $slot }}</div>
</div>
```

`resources/views/components/ui/stat.blade.php` :

```blade
@props(['label', 'value', 'unit' => null, 'icon' => null, 'tone' => 'primary', 'hint' => null, 'trend' => null])
@php
    $tones = [
        'primary' => 'bg-primary-50 text-primary-600',
        'success' => 'bg-emerald-50 text-emerald-600',
        'warning' => 'bg-amber-50 text-amber-600',
        'danger' => 'bg-red-50 text-red-600',
    ];
    $hintColor = match ($trend) {
        'up' => 'text-emerald-600',
        'down' => 'text-red-600',
        default => 'text-slate-500',
    };
@endphp
<div {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-slate-200 bg-white p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $label }}</p>
        @if ($icon)
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-xl {{ $tones[$tone] ?? $tones['primary'] }}">
                <i data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i>
            </span>
        @endif
    </div>
    <p class="mt-3 flex min-w-0 items-baseline gap-1.5">
        <span class="truncate font-mono text-2xl font-semibold tracking-tight text-slate-900" title="{{ $value }}">{{ $value }}</span>
        @if ($unit)<span class="shrink-0 text-xs font-medium text-slate-500">{{ $unit }}</span>@endif
    </p>
    @if ($hint)
        <p class="mt-2 flex items-center gap-1 text-xs font-medium {{ $hintColor }}">
            @if ($trend)<i data-lucide="{{ $trend === 'down' ? 'trending-down' : 'trending-up' }}" class="h-3.5 w-3.5"></i>@endif
            {{ $hint }}
        </p>
    @endif
</div>
```

`resources/views/components/ui/badge.blade.php` :

```blade
@props(['tone' => 'neutral', 'dot' => false])
@php
    $tones = [
        'success' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'warning' => 'bg-amber-50 text-amber-800 ring-amber-600/20',
        'danger' => 'bg-red-50 text-red-700 ring-red-600/20',
        'info' => 'bg-primary-50 text-primary-700 ring-primary-600/20',
        'neutral' => 'bg-slate-100 text-slate-700 ring-slate-500/20',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ' . ($tones[$tone] ?? $tones['neutral'])]) }}>
    @if ($dot)<span class="h-1.5 w-1.5 rounded-full bg-current"></span>@endif
    {{ $slot }}
</span>
```

`resources/views/components/ui/page-header.blade.php` :

```blade
@props(['title', 'subtitle' => null])
<div {{ $attributes->merge(['class' => 'mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        <h1 class="truncate text-2xl font-bold tracking-tight text-slate-900 sm:text-[28px]">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>@endif
    </div>
    @if (trim($slot) !== '')
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
```

`resources/views/components/ui/label.blade.php` :

```blade
@props(['for' => null])
<label @if ($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'mb-1.5 block text-sm font-medium text-slate-700']) }}>{{ $slot }}</label>
```

`resources/views/components/ui/field-error.blade.php` :

```blade
@props(['name'])
@if (isset($errors) && $errors->has($name))
    <p {{ $attributes->merge(['class' => 'mt-1.5 text-xs font-medium text-red-600']) }}>{{ $errors->first($name) }}</p>
@endif
```

`resources/views/components/ui/input.blade.php` :

```blade
@props(['name', 'label' => null, 'type' => 'text', 'value' => null])
@php
    $id = $attributes->get('id', $name);
    $hasError = isset($errors) && $errors->has($name);
    $classes = 'block w-full rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4 '
        . ($hasError ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-primary-500 focus:ring-primary-100');
@endphp
<div>
    @if ($label)<x-ui.label :for="$id">{{ $label }}</x-ui.label>@endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}"
        @if ($type !== 'password' && $value !== null) value="{{ $value }}" @endif
        {{ $attributes->except('id')->merge(['class' => $classes]) }}>
    <x-ui.field-error :name="$name" />
</div>
```

`resources/views/components/ui/select.blade.php` :

```blade
@props(['name', 'label' => null])
@php
    $id = $attributes->get('id', $name);
    $hasError = isset($errors) && $errors->has($name);
    $classes = 'block w-full rounded-xl bg-white py-2.5 pl-3.5 pr-9 text-sm text-slate-900 shadow-sm focus:ring-4 '
        . ($hasError ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-primary-500 focus:ring-primary-100');
@endphp
<div>
    @if ($label)<x-ui.label :for="$id">{{ $label }}</x-ui.label>@endif
    <select name="{{ $name }}" id="{{ $id }}" {{ $attributes->except('id')->merge(['class' => $classes]) }}>{{ $slot }}</select>
    <x-ui.field-error :name="$name" />
</div>
```

`resources/views/components/ui/textarea.blade.php` :

```blade
@props(['name', 'label' => null, 'value' => null])
@php
    $id = $attributes->get('id', $name);
    $hasError = isset($errors) && $errors->has($name);
    $classes = 'block w-full rounded-xl bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:ring-4 '
        . ($hasError ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-primary-500 focus:ring-primary-100');
@endphp
<div>
    @if ($label)<x-ui.label :for="$id">{{ $label }}</x-ui.label>@endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="3" {{ $attributes->except('id')->merge(['class' => $classes]) }}>{{ $value }}</textarea>
    <x-ui.field-error :name="$name" />
</div>
```

`resources/views/components/ui/table.blade.php` :

```blade
<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-2xl border border-slate-200 bg-white']) }}>
    <table class="min-w-full divide-y divide-slate-100 text-sm [&_td]:px-5 [&_td]:py-3.5 [&_td]:align-middle [&_th]:whitespace-nowrap [&_th]:px-5 [&_th]:py-3 [&_th]:text-left [&_th]:text-[11px] [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-slate-500">
        @isset($head)
            <thead class="bg-slate-50/80"><tr>{{ $head }}</tr></thead>
        @endisset
        <tbody class="divide-y divide-slate-100 text-slate-700">{{ $slot }}</tbody>
    </table>
</div>
```

`resources/views/components/ui/progress.blade.php` :

```blade
@props(['value' => 0, 'max' => 100, 'threshold' => null])
@php
    $value = (float) $value;
    $max = (float) $max;
    $percent = $max > 0 ? (int) round(min(100, max(0, $value / $max * 100))) : 100;
    $color = match (true) {
        $value <= 0 => 'bg-red-500',
        $threshold !== null && $value <= (float) $threshold => 'bg-amber-500',
        default => 'bg-emerald-500',
    };
@endphp
<div {{ $attributes->merge(['class' => 'h-1.5 w-full overflow-hidden rounded-full bg-slate-100']) }}>
    <div class="h-full rounded-full {{ $color }}" style="width: {{ $percent }}%"></div>
</div>
```

`resources/views/components/ui/filter-chips.blade.php` :

```blade
@props(['chips' => []])
<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
    @foreach ($chips as $chip)
        <a href="{{ $chip['href'] }}" @class([
            'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition',
            'bg-slate-900 text-white' => $chip['active'] ?? false,
            'bg-slate-100 text-slate-700 hover:bg-slate-200' => !($chip['active'] ?? false),
        ])>
            {{ $chip['label'] }}
            @isset($chip['count'])<span class="font-mono opacity-70">{{ $chip['count'] }}</span>@endisset
        </a>
    @endforeach
</div>
```

`resources/views/components/ui/modal.blade.php` :

```blade
@props(['name', 'title' => null, 'maxWidth' => 'max-w-lg'])
<div x-data="{ open: false }" x-cloak
    x-on:open-modal.window="if ($event.detail === @js($name)) open = true"
    x-on:close-modal.window="if ($event.detail === @js($name)) open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open" class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center" role="dialog" aria-modal="true">
    <div x-show="open" x-transition.opacity class="absolute inset-0 bg-slate-900/40" x-on:click="open = false"></div>
    <div x-show="open" x-transition class="relative w-full {{ $maxWidth }} rounded-2xl bg-white shadow-xl">
        @if ($title)
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>
                <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" x-on:click="open = false" aria-label="Fermer">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
        @endif
        <div class="px-5 py-4">{{ $slot }}</div>
        @isset($footer)
            <div class="flex justify-end gap-2 border-t border-slate-100 px-5 py-4">{{ $footer }}</div>
        @endisset
    </div>
</div>
```

`resources/views/components/ui/dropdown.blade.php` :

```blade
@props(['align' => 'right', 'width' => 'w-64'])
<div class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape.window="open = false">
    <div x-on:click="open = !open">{{ $trigger }}</div>
    <div x-cloak x-show="open" x-transition.origin.top
        class="absolute z-40 mt-2 {{ $width }} {{ $align === 'left' ? 'left-0' : 'right-0' }} rounded-2xl border border-slate-200 bg-white p-1.5 shadow-lg">
        {{ $content }}
    </div>
</div>
```

`resources/views/components/ui/empty-state.blade.php` :

```blade
@props(['icon' => 'inbox', 'title'])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-10 text-center']) }}>
    <span class="grid h-11 w-11 place-items-center rounded-2xl bg-slate-100 text-slate-500">
        <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
    </span>
    <p class="mt-3 text-sm font-semibold text-slate-900">{{ $title }}</p>
    @if (trim($slot) !== '')<p class="mt-1 text-sm text-slate-500">{{ $slot }}</p>@endif
</div>
```

`resources/views/components/ui/flash.blade.php` :

```blade
@php
    $messages = [
        'success' => ['bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'check'],
        'status' => ['bg-emerald-50 text-emerald-800 ring-emerald-600/20', 'check'],
        'warning' => ['bg-amber-50 text-amber-900 ring-amber-600/20', 'alert-triangle'],
        'error' => ['bg-red-50 text-red-800 ring-red-600/20', 'alert-triangle'],
    ];
@endphp
@foreach ($messages as $key => [$classes, $icon])
    @if (session($key))
        <div x-data="{ show: true }" x-show="show" class="mb-4 flex items-start gap-3 rounded-xl px-4 py-3 text-sm ring-1 ring-inset {{ $classes }}">
            <i data-lucide="{{ $icon }}" class="mt-0.5 h-4 w-4 shrink-0"></i>
            <p class="flex-1">{{ session($key) }}</p>
            <button type="button" x-on:click="show = false" class="opacity-60 hover:opacity-100" aria-label="Fermer">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>
    @endif
@endforeach
```

`resources/views/components/ui/logo.blade.php` :

```blade
<span {{ $attributes->merge(['class' => 'font-extrabold tracking-[0.2em] text-slate-900']) }}>THEVIE</span>
```

- [ ] **Étape 4 : lancer les tests**

Run : `php artisan test --filter=UiComponentsTest`
Expected : PASS (11 tests).

- [ ] **Étape 5 : point de contrôle**

Run : `npm run build` (pour que Tailwind génère les classes des composants), puis `php artisan view:cache && php artisan view:clear`.
Expected : compilation réussie.

---

### Task 3 : Configuration TheVie et calcul des formules

**Files:**
- Create : `config/thevie.php`, `app/Support/Formules.php`, `app/Support/Montant.php`, `app/Support/Contact.php`
- Test : `tests/Feature/Front/FormulesTest.php`

**Interfaces :**
- Produit :
  - `config('thevie.nom')` → `'TheVie'`, et `config('thevie.contact.{email,telephone,telephone_lien,whatsapp}')`, `config('thevie.utilisateurs')`, `config('thevie.themes')` ;
  - `App\Support\Formules::all(): array`. Chaque formule contient `nom`, `prix`, `periode`, `mois`, `mise_en_avant` (bool), `economie` (int), `prix_par_mois` (int) ;
  - `App\Support\Montant::format(int|float|string|null $montant): string`, par exemple `'8 450 000'` ;
  - `App\Support\Contact::whatsappUrl(?string $message = null): string`.

- [ ] **Étape 1 : écrire le test qui échoue**

```php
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
```

- [ ] **Étape 2 : lancer le test et vérifier qu'il échoue**

Run : `php artisan test --filter=FormulesTest`
Expected : FAIL avec `Class "App\Support\Contact" not found`.

- [ ] **Étape 3 : implémenter**

`config/thevie.php` :

```php
<?php

// Informations commerciales affichées sur la landing page (modifiables ici)
return [
    'nom' => 'TheVie',

    'contact' => [
        'email' => 'thevie06@gmail.com',
        'telephone' => '07 09 68 67 51',
        'telephone_lien' => '+2250709686751',
        'whatsapp' => '2250709686751',
    ],

    'formules' => [
        ['nom' => 'Mensuel', 'prix' => 20900, 'periode' => 'mois', 'mois' => 1],
        ['nom' => 'Trimestriel', 'prix' => 56000, 'periode' => '3 mois', 'mois' => 3],
        ['nom' => 'Annuel', 'prix' => 180000, 'periode' => 'an', 'mois' => 12, 'mise_en_avant' => true],
    ],

    'utilisateurs' => '3 utilisateurs : vous + 2 employés',

    // Valeurs possibles de boutiques.theme_color (toute autre valeur => default)
    'themes' => ['default', 'blue', 'green', 'purple', 'orange', 'abaya'],
];
```

`app/Support/Formules.php` :

```php
<?php

namespace App\Support;

class Formules
{
    /**
     * Formules d'abonnement enrichies de l'économie réalisée par rapport au tarif mensuel.
     */
    public static function all(): array
    {
        $formules = config('thevie.formules', []);
        $mensuel = collect($formules)->firstWhere('mois', 1)['prix'] ?? null;

        return array_map(function (array $formule) use ($mensuel) {
            $mois = max(1, (int) $formule['mois']);
            $economie = ($mensuel && $mois > 1) ? max(0, (int) ($mensuel * $mois - $formule['prix'])) : 0;

            return array_merge($formule, [
                'mise_en_avant' => (bool) ($formule['mise_en_avant'] ?? false),
                'economie' => $economie,
                'prix_par_mois' => (int) round($formule['prix'] / $mois),
            ]);
        }, $formules);
    }
}
```

`app/Support/Montant.php` :

```php
<?php

namespace App\Support;

class Montant
{
    /**
     * Format d'affichage des montants : 8450000 => "8 450 000"
     */
    public static function format(int|float|string|null $montant): string
    {
        return number_format((float) ($montant ?? 0), 0, ',', ' ');
    }
}
```

`app/Support/Contact.php` :

```php
<?php

namespace App\Support;

class Contact
{
    /**
     * Lien WhatsApp vers le numéro commercial, avec un message prérempli facultatif.
     */
    public static function whatsappUrl(?string $message = null): string
    {
        $url = 'https://wa.me/' . config('thevie.contact.whatsapp');

        return $message ? $url . '?text=' . rawurlencode($message) : $url;
    }
}
```

- [ ] **Étape 4 : lancer les tests**

Run : `php artisan test --filter=FormulesTest`
Expected : PASS (4 tests).

- [ ] **Étape 5 : point de contrôle**

`php -l` sur les 4 fichiers PHP créés → aucune erreur.

---

### Task 4 : Landing page publique

**Files:**
- Create : `resources/views/layouts/tw/partials/head.blade.php`, `resources/views/layouts/tw/public.blade.php`, `resources/views/landing/index.blade.php`
- Modify : `routes/web.php:23-25` (route `/`)
- Modify : `tests/Feature/ExampleTest.php`
- Test : `tests/Feature/Front/LandingPageTest.php`

**Interfaces :**
- Consomme :
  - `Formules::all()`, `Montant::format()`, `Contact::whatsappUrl()` et `config('thevie.*')` (tâche 3) ;
  - les composants `<x-ui.button>` et `<x-ui.logo>` (tâche 2).
- Produit :
  - la route nommée `accueil` (`GET /`) et l'ancre `#contact` sur la landing page ;
  - le partiel `layouts.tw.partials.head`, qui accepte `@section('title')` et `@stack('head')`.

- [ ] **Étape 1 : écrire le test qui échoue**

`tests/Feature/Front/LandingPageTest.php` :

```php
<?php

namespace Tests\Feature\Front;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_visiteur_voit_la_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('La caisse qui fait')
            ->assertSee('Demander une démo')
            ->assertSeeInOrder(['20 900', '56 000', '180 000'])
            ->assertSee('Économisez 6 700 FCFA')
            ->assertSee('Économisez 70 800 FCFA')
            ->assertSee('15 000 FCFA / mois')
            ->assertSee('3 utilisateurs : vous + 2 employés')
            ->assertSee('https://wa.me/2250709686751', false)
            ->assertSee('mailto:thevie06@gmail.com', false)
            ->assertSee('tel:+2250709686751', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('class="theme-default', false);
    }

    public function test_le_bouton_choisir_preremplit_la_formule(): void
    {
        $this->get('/')->assertSee(rawurlencode('formule Annuel'), false);
    }

    public function test_aucune_promesse_non_tenue(): void
    {
        $this->get('/')
            ->assertDontSee('illimités')
            ->assertDontSee('Installation')
            ->assertDontSee('Support prioritaire')
            ->assertDontSee('Multi-boutiques');
    }

    public function test_un_utilisateur_connecte_est_redirige_vers_le_tableau_de_bord(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect(route('dashboard'));
    }
}
```

Réécrire `tests/Feature/ExampleTest.php`, car `/` n'est plus une redirection pour un visiteur :

```php
<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response()
    {
        $this->get('/')->assertOk();
    }
}
```

- [ ] **Étape 2 : lancer le test et vérifier qu'il échoue**

Run : `php artisan test --filter=LandingPageTest`
Expected : FAIL, car `/` renvoie 302 au lieu de 200.

- [ ] **Étape 3 : route et gabarits**

Dans `routes/web.php`, remplacer :

```php
Route::get('/', function () {
    return redirect()->route('dashboard');
});
```

par :

```php
// Landing page publique ; un utilisateur connecté va directement à son tableau de bord
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : view('landing.index');
})->name('accueil');
```

`resources/views/layouts/tw/partials/head.blade.php` :

```blade
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@hasSection('title')@yield('title') · @endif{{ config('thevie.nom') }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
@stack('head')
```

`resources/views/layouts/tw/public.blade.php` :

```blade
<!DOCTYPE html>
<html lang="fr" class="theme-default scroll-smooth">
<head>
    @include('layouts.tw.partials.head')
</head>
<body class="bg-white">
    @yield('content')
</body>
</html>
```

- [ ] **Étape 4 : landing page**

`resources/views/landing/index.blade.php` :

```blade
@extends('layouts.tw.public')

@php
    use App\Support\Contact;
    use App\Support\Formules;
    use App\Support\Montant;

    $contact = config('thevie.contact');
    $formules = Formules::all();
    $demo = Contact::whatsappUrl('Bonjour TheVie, je souhaite une démo de l\'application de caisse.');
    $fonctionnalites = [
        ['shopping-cart', 'Point de vente rapide', 'Encaissez en espèces, Mobile Money ou carte. Paiements partiels et suivi des soldes.'],
        ['warehouse', 'Stock en temps réel', 'Entrées, sorties et alertes automatiques avant la rupture.'],
        ['trending-up', 'Rapports & bénéfices', "Chiffre d'affaires, dépenses et marge. Export PDF et Excel."],
        ['user-cog', 'Employés & droits', "Chaque employé n'accède qu'à ce que vous autorisez."],
        ['receipt', 'Factures professionnelles', 'Factures et tickets à votre logo, imprimables ou en PDF.'],
        ['users', 'Clients & fournisseurs', 'Historique, soldes et coordonnées au même endroit.'],
    ];
    $faq = [
        ['Faut-il une connexion internet ?', "Oui. TheVie est une application en ligne : vos données sont accessibles partout et ne se perdent pas si votre appareil tombe en panne."],
        ['Mes données sont-elles en sécurité ?', "L'accès est protégé par mot de passe et chaque boutique ne voit que ses propres données. Des sauvegardes de vos données sont possibles."],
        ['Puis-je gérer plusieurs boutiques ?', "Un abonnement couvre une boutique. Contactez-nous pour en ajouter d'autres."],
        ['Comment se passe le paiement ?', 'Contactez-nous : nous vous indiquerons les modes de paiement disponibles.'],
    ];
@endphp

@section('title', 'Logiciel de caisse et de gestion de stock pour boutiques')

@push('head')
    <meta name="description" content="TheVie : caisse, stock, rapports et gestion des employés pour votre boutique. Démo gratuite.">
    <meta property="og:title" content="TheVie — La caisse qui fait grandir votre boutique">
    <meta property="og:description" content="Encaissez, suivez votre stock et vos bénéfices en temps réel. Démo gratuite.">
    <meta property="og:type" content="website">
@endpush

@section('content')
    {{-- En-tête --}}
    <header x-data="{ menu: false }" class="sticky top-0 z-40 border-b border-slate-100 bg-white/85 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <a href="{{ route('accueil') }}"><x-ui.logo class="text-lg" /></a>
            <nav class="hidden items-center gap-7 text-sm font-medium text-slate-600 md:flex">
                <a href="#fonctionnalites" class="hover:text-slate-900">Fonctionnalités</a>
                <a href="#tarifs" class="hover:text-slate-900">Tarifs</a>
                <a href="#faq" class="hover:text-slate-900">FAQ</a>
                <a href="{{ route('login') }}" class="hover:text-slate-900">Se connecter</a>
                <x-ui.button href="#contact" size="sm">Demander une démo</x-ui.button>
            </nav>
            <button type="button" class="rounded-lg p-2 text-slate-600 md:hidden" x-on:click="menu = !menu" aria-label="Menu">
                <i data-lucide="menu" class="h-5 w-5"></i>
            </button>
        </div>
        <div x-cloak x-show="menu" x-transition class="border-t border-slate-100 bg-white px-4 pb-4 md:hidden">
            <nav class="flex flex-col gap-1 pt-2 text-sm font-medium text-slate-700" x-on:click="menu = false">
                <a href="#fonctionnalites" class="rounded-lg px-3 py-2 hover:bg-slate-50">Fonctionnalités</a>
                <a href="#tarifs" class="rounded-lg px-3 py-2 hover:bg-slate-50">Tarifs</a>
                <a href="#faq" class="rounded-lg px-3 py-2 hover:bg-slate-50">FAQ</a>
                <a href="{{ route('login') }}" class="rounded-lg px-3 py-2 hover:bg-slate-50">Se connecter</a>
                <x-ui.button href="#contact" class="mt-2">Demander une démo</x-ui.button>
            </nav>
        </div>
    </header>

    <main>
        {{-- Accueil --}}
        <section class="bg-gradient-to-b from-primary-50/60 to-white">
            <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 lg:grid-cols-2 lg:py-24">
                <div>
                    <span class="inline-flex rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-inset ring-primary-600/20">Caisse · Stock · Rapports</span>
                    <h1 class="mt-5 text-4xl font-extrabold leading-[1.05] tracking-tight text-slate-900 sm:text-5xl">
                        La caisse qui fait <span class="text-primary-600">grandir</span> votre boutique.
                    </h1>
                    <p class="mt-5 max-w-xl text-lg leading-relaxed text-slate-600">
                        Encaissez en quelques secondes, suivez votre stock et vos bénéfices en temps réel, et gardez le contrôle sur vos employés — depuis votre ordinateur, tablette ou téléphone.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <x-ui.button href="#contact" icon="arrow-right">Demander une démo</x-ui.button>
                        <x-ui.button :href="$demo" variant="secondary" icon="message-circle" target="_blank" rel="noopener">Écrire sur WhatsApp</x-ui.button>
                    </div>
                    <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-slate-500">
                        <li class="flex items-center gap-1.5"><i data-lucide="check" class="h-4 w-4 text-emerald-600"></i>Démo gratuite</li>
                        <li class="flex items-center gap-1.5"><i data-lucide="shield-check" class="h-4 w-4 text-emerald-600"></i>Données sécurisées</li>
                        <li class="flex items-center gap-1.5"><i data-lucide="monitor-smartphone" class="h-4 w-4 text-emerald-600"></i>Ordinateur, tablette et téléphone</li>
                    </ul>
                </div>

                {{-- Aperçu stylisé de l'application (HTML/CSS) --}}
                <div class="relative" aria-hidden="true">
                    <div class="absolute -inset-6 -z-10 rounded-[2rem] bg-primary-100/50 blur-2xl"></div>
                    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-primary-900/10">
                        <div class="flex gap-1.5 border-b border-slate-100 px-4 py-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span><span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span><span class="h-2.5 w-2.5 rounded-full bg-slate-200"></span>
                        </div>
                        <div class="grid grid-cols-[110px_1fr] sm:grid-cols-[140px_1fr]">
                            <div class="space-y-2 border-r border-slate-100 p-3">
                                <x-ui.logo class="block pb-2 text-[11px]" />
                                <div class="rounded-lg bg-primary-50 px-2 py-1.5 text-[11px] font-semibold text-primary-700">Tableau de bord</div>
                                @foreach (['Point de vente', 'Ventes', 'Produits', 'Stock', 'Rapports'] as $item)
                                    <div class="px-2 py-1 text-[11px] text-slate-500">{{ $item }}</div>
                                @endforeach
                            </div>
                            <div class="space-y-3 bg-slate-50 p-3 sm:p-4">
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach ([['Ventes du jour', '245 000'], ['Bénéfice', '68 400'], ['Alertes stock', '3']] as [$l, $v])
                                        <div class="rounded-xl border border-slate-200 bg-white p-2">
                                            <p class="truncate text-[9px] font-semibold uppercase tracking-wider text-slate-500">{{ $l }}</p>
                                            <p class="mt-1 font-mono text-sm font-semibold">{{ $v }}</p>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="flex h-28 items-end gap-2 rounded-xl border border-slate-200 bg-white p-3">
                                    @foreach ([40, 55, 48, 70, 60, 82, 95] as $i => $h)
                                        <span class="flex-1 rounded-t {{ $i === 6 ? 'bg-primary-600' : 'bg-primary-200' }}" style="height: {{ $h }}%"></span>
                                    @endforeach
                                </div>
                                <div class="space-y-1.5 rounded-xl border border-slate-200 bg-white p-3 text-[11px]">
                                    <div class="flex justify-between"><span class="font-mono text-slate-500">V-0142</span><span class="rounded-full bg-emerald-50 px-2 font-semibold text-emerald-700">Payée</span></div>
                                    <div class="flex justify-between"><span class="font-mono text-slate-500">V-0141</span><span class="rounded-full bg-amber-50 px-2 font-semibold text-amber-800">Partiel</span></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Fonctionnalités --}}
        <section id="fonctionnalites" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-20 sm:px-6">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Tout ce qu'il faut pour gérer votre commerce</h2>
                <p class="mt-3 text-lg text-slate-600">Un seul outil pour vendre, suivre et décider.</p>
            </div>
            <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($fonctionnalites as [$icone, $titre, $texte])
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 transition hover:border-primary-200 hover:shadow-lg hover:shadow-primary-900/5">
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-primary-50 text-primary-600"><i data-lucide="{{ $icone }}" class="h-5 w-5"></i></span>
                        <h3 class="mt-4 text-base font-semibold text-slate-900">{{ $titre }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $texte }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Comment ça marche --}}
        <section class="bg-slate-50">
            <div class="mx-auto max-w-6xl px-4 py-20 sm:px-6">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Opérationnel en 3 étapes</h2>
                <div class="mt-12 grid gap-8 md:grid-cols-3">
                    @foreach ([['Contactez-nous', 'Une démo gratuite, adaptée à votre activité.'], ['Nous créons votre compte', 'Votre boutique est prête à recevoir vos produits et vos employés.'], ['Vous vendez', 'Encaissez dès le premier jour, depuis n\'importe quel appareil.']] as $i => [$titre, $texte])
                        <div>
                            <span class="font-mono text-3xl font-semibold text-primary-600">0{{ $i + 1 }}</span>
                            <h3 class="mt-3 text-lg font-semibold text-slate-900">{{ $titre }}</h3>
                            <p class="mt-1.5 text-slate-600">{{ $texte }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Tarifs --}}
        <section id="tarifs" class="mx-auto max-w-6xl scroll-mt-20 px-4 py-20 sm:px-6">
            <div class="max-w-2xl">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Des tarifs simples, sans surprise</h2>
                <p class="mt-3 text-lg text-slate-600">Toutes les fonctionnalités dans chaque formule.</p>
            </div>
            <div class="mt-12 grid gap-6 lg:grid-cols-3">
                @foreach ($formules as $formule)
                    <div @class([
                        'relative flex flex-col rounded-2xl bg-white p-7',
                        'border-2 border-primary-600 shadow-xl shadow-primary-900/10' => $formule['mise_en_avant'],
                        'border border-slate-200' => !$formule['mise_en_avant'],
                    ])>
                        @if ($formule['mise_en_avant'])
                            <span class="absolute -top-3 right-6 rounded-full bg-primary-600 px-3 py-1 text-xs font-semibold text-white">Le plus avantageux</span>
                        @endif
                        <h3 class="text-sm font-semibold text-slate-500">{{ $formule['nom'] }}</h3>
                        <p class="mt-3 flex flex-wrap items-baseline gap-x-2">
                            <span class="whitespace-nowrap font-mono text-4xl font-semibold tracking-tight text-slate-900">{{ Montant::format($formule['prix']) }}</span>
                            <span class="text-sm text-slate-500">FCFA / {{ $formule['periode'] }}</span>
                        </p>
                        <p class="mt-2 min-h-[1.25rem] text-sm font-semibold text-emerald-600">
                            @if ($formule['economie'] > 0)
                                Économisez {{ Montant::format($formule['economie']) }} FCFA
                                @if ($formule['mois'] >= 12)
                                    <span class="font-normal text-slate-500">· soit {{ Montant::format($formule['prix_par_mois']) }} FCFA / mois</span>
                                @endif
                            @endif
                        </p>
                        <ul class="mt-6 flex-1 space-y-3 text-sm text-slate-700">
                            <li class="flex gap-2"><i data-lucide="check" class="h-5 w-5 shrink-0 text-primary-600"></i>Toutes les fonctionnalités</li>
                            <li class="flex gap-2"><i data-lucide="check" class="h-5 w-5 shrink-0 text-primary-600"></i>{{ config('thevie.utilisateurs') }}</li>
                            <li class="flex gap-2"><i data-lucide="check" class="h-5 w-5 shrink-0 text-primary-600"></i>Démo gratuite avant de vous engager</li>
                        </ul>
                        <x-ui.button :href="Contact::whatsappUrl('Bonjour TheVie, je suis intéressé(e) par la formule ' . $formule['nom'] . '.')"
                            :variant="$formule['mise_en_avant'] ? 'primary' : 'secondary'" class="mt-8 w-full" target="_blank" rel="noopener">
                            Choisir
                        </x-ui.button>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="scroll-mt-20 bg-slate-50">
            <div class="mx-auto max-w-3xl px-4 py-20 sm:px-6">
                <h2 class="text-3xl font-extrabold tracking-tight text-slate-900">Questions fréquentes</h2>
                <div class="mt-10 divide-y divide-slate-200 rounded-2xl border border-slate-200 bg-white">
                    @foreach ($faq as [$question, $reponse])
                        <div x-data="{ open: false }">
                            <button type="button" class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left font-semibold text-slate-900" x-on:click="open = !open" :aria-expanded="open">
                                {{ $question }}
                                <i data-lucide="chevron-down" class="h-5 w-5 shrink-0 text-slate-400 transition" :class="open && 'rotate-180'"></i>
                            </button>
                            <div x-cloak x-show="open" x-transition class="px-6 pb-5 text-slate-600">{{ $reponse }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Contact --}}
        <section id="contact" class="scroll-mt-20 px-4 py-20 sm:px-6">
            <div class="mx-auto max-w-5xl rounded-3xl bg-gradient-to-br from-primary-600 to-primary-800 px-6 py-14 text-center text-white sm:px-12">
                <h2 class="text-3xl font-extrabold tracking-tight">Prêt à moderniser votre boutique ?</h2>
                <p class="mt-3 text-primary-100">Démo gratuite et sans engagement. Réponse rapide sur WhatsApp.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3">
                    <a href="{{ $demo }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-semibold text-primary-700 shadow-sm hover:bg-primary-50">
                        <i data-lucide="message-circle" class="h-4 w-4"></i>WhatsApp · {{ $contact['telephone'] }}
                    </a>
                    <a href="tel:{{ $contact['telephone_lien'] }}" class="inline-flex items-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold ring-1 ring-inset ring-white/40 hover:bg-white/10">
                        <i data-lucide="phone" class="h-4 w-4"></i>Appeler
                    </a>
                    <a href="mailto:{{ $contact['email'] }}" class="inline-flex items-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold ring-1 ring-inset ring-white/40 hover:bg-white/10">
                        <i data-lucide="mail" class="h-4 w-4"></i>{{ $contact['email'] }}
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="border-t border-slate-100">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:px-6">
            <x-ui.logo class="text-sm" />
            <p>© {{ date('Y') }} {{ config('thevie.nom') }} · <a href="{{ route('login') }}" class="hover:text-slate-900">Se connecter</a></p>
        </div>
    </footer>
@endsection
```

- [ ] **Étape 5 : lancer les tests**

Run : `php artisan test --filter="LandingPageTest|ExampleTest"`
Expected : PASS (5 tests).

- [ ] **Étape 6 : point de contrôle**

Run : `npm run build && php artisan view:cache && php artisan view:clear`
Expected : réussite.

---

### Task 5 : Pages de connexion

**Files:**
- Create : `resources/views/layouts/tw/guest.blade.php`
- Modify (réécriture complète) : `resources/views/auth/login.blade.php`, `forgot-password.blade.php`, `reset-password.blade.php`, `confirm-password.blade.php`
- Test : `tests/Feature/Front/AuthPagesTest.php`, plus les tests `tests/Feature/Auth/*` existants

**Interfaces :**
- Consomme :
  - le partiel `layouts.tw.partials.head` et la route `accueil` (tâche 4) ;
  - les composants `<x-ui.input>`, `<x-ui.button>` et `<x-ui.logo>` (tâche 2).
- Produit : le gabarit `layouts.tw.guest`, qui expose `@section('title')` et `@section('content')`.

- [ ] **Étape 1 : écrire le test qui échoue**

```php
<?php

namespace Tests\Feature\Front;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_de_connexion_nouveau_style_sans_inscription(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('data-layout="tw-guest"', false)
            ->assertSee('Demandez une démo gratuite')
            ->assertSee(route('password.request'), false)
            ->assertDontSee(route('register'), false);
    }

    public function test_erreur_d_identifiants_affichee_sous_le_champ(): void
    {
        $user = User::factory()->create();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'mauvais']);

        $this->get('/login')->assertSee('text-red-600', false);
    }

    public function test_pages_mot_de_passe(): void
    {
        $this->get('/forgot-password')->assertOk()->assertSee('data-layout="tw-guest"', false);
        $this->get('/reset-password/jeton-test?email=a@b.c')
            ->assertOk()
            ->assertSee('value="jeton-test"', false)
            ->assertSee('value="a@b.c"', false);
    }

    public function test_message_de_statut_affiche(): void
    {
        $this->withSession(['status' => 'Lien envoyé'])->get('/forgot-password')->assertSee('Lien envoyé');
    }
}
```

- [ ] **Étape 2 : lancer le test et vérifier qu'il échoue**

Run : `php artisan test --filter=AuthPagesTest`
Expected : FAIL, car `data-layout="tw-guest"` est absent.

- [ ] **Étape 3 : gabarit `layouts/tw/guest.blade.php`**

```blade
<!DOCTYPE html>
<html lang="fr" class="theme-default h-full">
<head>
    @include('layouts.tw.partials.head')
</head>
<body class="h-full bg-white" data-layout="tw-guest">
    <div class="grid min-h-full lg:grid-cols-2">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-gradient-to-br from-primary-600 to-primary-800 p-12 text-white lg:flex">
            <div class="pointer-events-none absolute -right-24 -top-24 h-96 w-96 rounded-full bg-white/10 blur-3xl"></div>
            <a href="{{ route('accueil') }}"><x-ui.logo class="text-xl !text-white" /></a>
            <div class="relative">
                <h1 class="text-4xl font-extrabold leading-tight tracking-tight">Votre boutique,<br>sous contrôle.</h1>
                <p class="mt-4 max-w-sm text-primary-100">Ventes, stock et bénéfices en temps réel, depuis n'importe quel appareil.</p>
            </div>
            <a href="{{ route('accueil') }}#contact" class="relative rounded-2xl bg-white/10 p-4 text-sm ring-1 ring-inset ring-white/15 transition hover:bg-white/15">
                Pas encore client ? <span class="font-semibold">Demandez une démo gratuite →</span>
            </a>
        </aside>

        <main class="flex items-center justify-center px-6 py-12 sm:px-12">
            <div class="w-full max-w-sm">
                <a href="{{ route('accueil') }}" class="mb-10 block lg:hidden"><x-ui.logo class="text-xl" /></a>
                @yield('content')
                <p class="mt-10 text-center text-sm text-slate-500 lg:hidden">
                    Pas encore client ? <a href="{{ route('accueil') }}#contact" class="font-semibold text-primary-600">Demandez une démo gratuite</a>
                </p>
            </div>
        </main>
    </div>
</body>
</html>
```

Le lien « Demandez une démo gratuite » apparaît deux fois dans le HTML : une fois dans le panneau pour ordinateur, une fois sous le formulaire sur mobile. C'est voulu.

- [ ] **Étape 4 : réécrire les 4 vues**

`resources/views/auth/login.blade.php` :

```blade
@extends('layouts.tw.guest')

@section('title', 'Connexion')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Connexion</h2>
    <p class="mt-1 text-sm text-slate-500">Heureux de vous revoir.</p>

    @if (session('status'))
        <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email')" required autofocus autocomplete="username" placeholder="vous@boutique.com" />
        <x-ui.input name="password" type="password" label="Mot de passe" required autocomplete="current-password" />

        <div class="flex items-center justify-between gap-3 text-sm">
            <label class="inline-flex items-center gap-2 text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500">
                Se souvenir de moi
            </label>
            <a href="{{ route('password.request') }}" class="font-medium text-primary-600 hover:text-primary-700">Mot de passe oublié ?</a>
        </div>

        <x-ui.button type="submit" class="w-full">Se connecter</x-ui.button>
    </form>
@endsection
```

`resources/views/auth/forgot-password.blade.php` :

```blade
@extends('layouts.tw.guest')

@section('title', 'Mot de passe oublié')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Mot de passe oublié</h2>
    <p class="mt-1 text-sm text-slate-500">Indiquez votre adresse email : nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>

    @if (session('status'))
        <div class="mt-6 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-inset ring-emerald-600/20">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email')" required autofocus />
        <x-ui.button type="submit" class="w-full">Envoyer le lien</x-ui.button>
    </form>

    <p class="mt-6 text-center text-sm"><a href="{{ route('login') }}" class="font-medium text-primary-600 hover:text-primary-700">← Retour à la connexion</a></p>
@endsection
```

`resources/views/auth/reset-password.blade.php` :

```blade
@extends('layouts.tw.guest')

@section('title', 'Nouveau mot de passe')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Nouveau mot de passe</h2>
    <p class="mt-1 text-sm text-slate-500">Choisissez un mot de passe d'au moins 8 caractères.</p>

    <form method="POST" action="{{ route('password.store') }}" class="mt-8 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-ui.input name="email" type="email" label="Adresse email" :value="old('email', $request->email)" required autocomplete="username" />
        <x-ui.input name="password" type="password" label="Nouveau mot de passe" required autocomplete="new-password" />
        <x-ui.input name="password_confirmation" type="password" label="Confirmer le mot de passe" required autocomplete="new-password" />
        <x-ui.button type="submit" class="w-full">Enregistrer</x-ui.button>
    </form>
@endsection
```

`resources/views/auth/confirm-password.blade.php` :

```blade
@extends('layouts.tw.guest')

@section('title', 'Confirmation')

@section('content')
    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Confirmez votre mot de passe</h2>
    <p class="mt-1 text-sm text-slate-500">Cette zone est sécurisée : confirmez votre mot de passe pour continuer.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <x-ui.input name="password" type="password" label="Mot de passe" required autocomplete="current-password" />
        <x-ui.button type="submit" class="w-full">Confirmer</x-ui.button>
    </form>
@endsection
```

- [ ] **Étape 5 : lancer les tests**

Run : `php artisan test --filter="AuthPagesTest|Auth"`
Expected : `AuthPagesTest` PASS (4 tests). Tous les tests `tests/Feature/Auth/*` restent verts, sauf l'échec connu de `PasswordUpdateTest`.

Run : `php artisan test`
Expected : seulement les 4 échecs connus.

- [ ] **Étape 6 : point de contrôle**

Run : `npm run build && php artisan view:cache && php artisan view:clear`
Expected : réussite.

---

### Task 6 : Gabarit de l'application et tableau de bord

**Files:**
- Create : `resources/views/layouts/tw/app.blade.php`, `resources/views/layouts/tw/partials/sidebar.blade.php`, `resources/views/layouts/tw/partials/topbar.blade.php`
- Modify : `app/Providers/AppServiceProvider.php` (ajout des partiels au view composer)
- Modify (réécriture complète) : `resources/views/dashboard.blade.php`
- Test : `tests/Feature/Front/AppLayoutTest.php`

**Interfaces :**
- Consomme :
  - les composants `<x-ui.*>` (tâche 2), `Montant::format()` et `config('thevie.themes')` (tâche 3) ;
  - `$notificationCount` et `$notifications`, fournis par le view composer de `AppServiceProvider` ;
  - `$theme` et `$boutiqueActive`, partagés par `ThemeMiddleware`.
- Produit : le gabarit `layouts.tw.app`, avec :
  - `@section('title')` ;
  - `@section('content')` ;
  - `@stack('scripts')` ;
  - un état Alpine `sidebar` (tiroir mobile).

- [ ] **Étape 1 : écrire le test qui échoue**

```php
<?php

namespace Tests\Feature\Front;

use App\Models\Boutique;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppLayoutTest extends TestCase
{
    use RefreshDatabase;

    private string $page = "@extends('layouts.tw.app') @section('title', 'Essai') @section('content') Contenu de test @endsection";

    private function proprietaire(): User
    {
        $owner = User::factory()->create(['role' => 'admin']);
        $boutique = Boutique::factory()->create(['owner_id' => $owner->id, 'nom' => str_repeat('Boutique très longue ', 4)]);
        $owner->update(['boutique_id' => $boutique->id]);

        return $owner->fresh();
    }

    public function test_employe_ne_voit_que_les_menus_autorises(): void
    {
        $owner = $this->proprietaire();
        $employe = User::factory()->create(['role' => 'employe', 'boutique_id' => $owner->boutique_id]);
        $permission = Permission::firstOrCreate(
            ['nom' => 'sidebar.produits'],
            ['module' => 'sidebar', 'action' => 'produits', 'description' => 'Produits', 'active' => true]
        );
        $employe->permissions()->attach($permission->id);

        $this->actingAs($employe);
        $this->blade($this->page)
            ->assertSee('Produits / articles')
            ->assertDontSee('Employés')
            ->assertDontSee('Rapports')
            ->assertDontSee('Dashboard Admin')
            ->assertSee('Employé')
            ->assertSee('Contenu de test');
    }

    public function test_proprietaire_voit_l_administration_et_nom_tronque(): void
    {
        $this->actingAs($this->proprietaire());
        $this->blade($this->page)
            ->assertSee('Employés')
            ->assertSee('Archivage')
            ->assertSee('Bugs ou Assistance')
            ->assertSee('Nouvelle vente')
            ->assertSee('truncate', false)
            ->assertDontSee('Dashboard Admin');
    }

    public function test_super_admin_sans_boutique_selectionnee(): void
    {
        $super = User::factory()->create(['role' => 'admin', 'email' => User::SUPER_ADMIN_EMAIL]);

        $this->actingAs($super);
        $this->blade($this->page)
            ->assertSee('Dashboard Admin')
            ->assertSee('Choisir une boutique')
            ->assertSee('Super administrateur')
            ->assertDontSee('Nouvelle vente');
    }

    public function test_theme_de_boutique_et_repli_sur_default(): void
    {
        $this->actingAs($this->proprietaire());

        $this->blade($this->page, ['theme' => 'abaya'])->assertSee('class="theme-abaya', false);
        $this->blade($this->page, ['theme' => 'inconnu'])->assertSee('class="theme-default', false);
        $this->blade($this->page, ['theme' => null])->assertSee('class="theme-default', false);
    }
}
```

- [ ] **Étape 2 : lancer le test et vérifier qu'il échoue**

Run : `php artisan test --filter=AppLayoutTest`
Expected : FAIL avec `View [layouts.tw.app] not found`.

- [ ] **Étape 3 : gabarit `layouts/tw/app.blade.php`**

```blade
@php
    $themeClasse = in_array($theme ?? null, config('thevie.themes'), true) ? $theme : 'default';
@endphp
<!DOCTYPE html>
<html lang="fr" class="theme-{{ $themeClasse }} h-full">
<head>
    @include('layouts.tw.partials.head')
</head>
<body class="h-full" x-data="{ sidebar: false }" data-layout="tw-app">
    {{-- Fond du tiroir mobile --}}
    <div x-cloak x-show="sidebar" x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40 lg:hidden" x-on:click="sidebar = false"></div>

    @include('layouts.tw.partials.sidebar')

    <div class="lg:pl-72">
        @include('layouts.tw.partials.topbar')
        <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            <x-ui.flash />
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
```

- [ ] **Étape 4 : barre latérale `layouts/tw/partials/sidebar.blade.php`**

Les menus et leurs conditions reprennent exactement `layouts/sidebar.blade.php`.

```blade
@php
    $u = auth()->user();
    $item = fn (string $label, string $route, string|array $actif, string $icone, bool $badge = false) =>
        compact('label', 'route', 'actif', 'icone', 'badge');

    if ($u->isSuperAdmin()) {
        $groupes = [
            'Administration' => [
                $item('Dashboard Admin', 'admin.dashboard', 'admin.dashboard', 'layout-dashboard'),
                $item('Boutiques', 'admin.boutiques.index', 'admin.boutiques.*', 'store'),
                $item('Paiements', 'admin.paiements.index', 'admin.paiements.*', 'wallet'),
                $item('Contrats', 'admin.contrats.index', 'admin.contrats.*', 'file-text'),
                $item('Statistiques', 'admin.statistiques.index', 'admin.statistiques.*', 'trending-up'),
                $item('Notifications', 'admin.notifications.index', 'admin.notifications.*', 'bell', true),
                $item('Support & Assistance', 'admin.support.index', 'admin.support.*', 'life-buoy'),
                $item('Paramètres Système', 'admin.parametres.index', 'admin.parametres.*', 'settings'),
                $item('Archivage', 'archives.index', 'archives.*', 'archive'),
            ],
        ];
    } else {
        $peut = fn (string $onglet) => $u->canAccessSidebarItem($onglet);
        $groupes = [
            '' => array_filter([
                $item('Notifications', 'notifications.index', 'notifications.*', 'bell', true),
                $peut('dashboard') ? $item('Tableau de bord', 'dashboard', 'dashboard', 'layout-dashboard') : null,
            ]),
            'Ventes' => array_filter([
                $peut('point_vente') ? $item('Point de vente', 'ventes.pos', 'ventes.pos', 'shopping-cart') : null,
                $peut('historique_ventes') ? $item('Historique ventes', 'ventes.index', ['ventes.index', 'ventes.show'], 'history') : null,
                $peut('recapitulatif_ventes') ? $item('Récapitulatif ventes', 'factures.index', 'factures.*', 'receipt') : null,
            ]),
            'Gestion' => array_filter([
                $peut('produits') ? $item('Produits / articles', 'produits.index', 'produits.*', 'package') : null,
                $peut('categories') ? $item('Catégories', 'categories.index', 'categories.*', 'tags') : null,
                $peut('stock') ? $item('Stock', 'stock.index', 'stock.*', 'warehouse') : null,
                $peut('clients') ? $item('Clients', 'clients.index', 'clients.*', 'users') : null,
                $peut('fournisseurs') ? $item('Fournisseurs', 'fournisseurs.index', 'fournisseurs.*', 'truck') : null,
            ]),
            'Financier' => array_filter([
                $peut('caisse') ? $item('Caisse', 'caisse.index', 'caisse.*', 'banknote') : null,
                $peut('depenses') ? $item('Dépenses', 'depenses.index', 'depenses.*', 'wallet') : null,
                $peut('rapports') ? $item('Rapports', 'rapports.index', 'rapports.*', 'trending-up') : null,
            ]),
            'Administration' => $u->isOwner() ? array_filter([
                $peut('archivage') ? $item('Archivage', 'archives.index', 'archives.*', 'archive') : null,
                $peut('boutiques') ? $item('Boutiques', 'boutiques.index', 'boutiques.*', 'store') : null,
                $peut('employes') ? $item('Employés', 'employes.index', 'employes.*', 'user-cog') : null,
                $item('Historique des modifications', 'historique.ventes.index', 'historique.*', 'history'),
                $item('Bugs ou Assistance', 'tickets.index', 'tickets.*', 'life-buoy'),
                $item('Conditions générales', 'conditions-generales.index', 'conditions-generales.*', 'file-text'),
            ]) : [],
        ];
    }

    $role = $u->isSuperAdmin() ? 'Super administrateur' : ($u->isOwner() ? 'Administrateur' : 'Employé');
    $initiales = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
    $boutiqueNom = $u->isSuperAdmin() ? ($boutiqueActive->nom ?? null) : ($u->boutique->nom ?? null);
@endphp

<aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
    :class="sidebar && '!translate-x-0'">
    <div class="flex h-16 shrink-0 items-center justify-between px-6">
        <a href="{{ $u->isSuperAdmin() ? route('admin.dashboard') : route('dashboard') }}"><x-ui.logo class="text-lg" /></a>
        <button type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden" x-on:click="sidebar = false" aria-label="Fermer le menu">
            <i data-lucide="x" class="h-5 w-5"></i>
        </button>
    </div>

    {{-- Boutique active --}}
    <div class="px-4">
        @if ($u->isSuperAdmin())
            <a href="{{ route('boutiques.index') }}" class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 hover:bg-slate-100">
                <span @class(['h-2 w-2 shrink-0 rounded-full', 'bg-emerald-500' => $boutiqueNom, 'bg-slate-300' => !$boutiqueNom])></span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-semibold text-slate-900">{{ $boutiqueNom ?? 'Choisir une boutique' }}</span>
                    <span class="block text-xs text-slate-500">{{ $boutiqueNom ? 'Changer de boutique' : 'Aucune boutique sélectionnée' }}</span>
                </span>
                <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
            </a>
        @elseif ($boutiqueNom)
            <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                <span class="h-2 w-2 shrink-0 rounded-full bg-emerald-500"></span>
                <span class="block min-w-0 truncate text-sm font-semibold text-slate-900" title="{{ $boutiqueNom }}">{{ $boutiqueNom }}</span>
            </div>
        @endif
    </div>

    <nav class="mt-4 flex-1 space-y-6 overflow-y-auto px-4 pb-4">
        @foreach ($groupes as $titre => $liens)
            @if (count($liens))
                <div>
                    @if ($titre)
                        <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">{{ $titre }}</p>
                    @endif
                    <ul class="space-y-0.5">
                        @foreach ($liens as $lien)
                            @php $actif = request()->routeIs(...(array) $lien['actif']); @endphp
                            <li>
                                <a href="{{ route($lien['route']) }}" @class([
                                    'group flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                    'bg-primary-50 text-primary-700' => $actif,
                                    'text-slate-600 hover:bg-slate-50 hover:text-slate-900' => !$actif,
                                ])>
                                    <i data-lucide="{{ $lien['icone'] }}" @class(['h-[18px] w-[18px]', 'text-primary-600' => $actif, 'text-slate-400 group-hover:text-slate-600' => !$actif])></i>
                                    <span class="flex-1 truncate">{{ $lien['label'] }}</span>
                                    @if ($lien['badge'] && ($notificationCount ?? 0) > 0)
                                        <span class="rounded-full bg-red-500 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-white">{{ $notificationCount }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        @endforeach
    </nav>

    {{-- Utilisateur connecté --}}
    <div class="border-t border-slate-100 p-4">
        <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">{{ $initiales }}</span>
            <span class="min-w-0">
                <span class="block truncate text-sm font-semibold text-slate-900">{{ $u->name }}</span>
                <span class="block truncate text-xs text-slate-500">{{ $role }}</span>
            </span>
        </div>
    </div>
</aside>
```

- [ ] **Étape 5 : barre du haut `layouts/tw/partials/topbar.blade.php`**

```blade
@php
    $u = auth()->user();
    $role = $u->isSuperAdmin() ? 'Super administrateur' : ($u->isOwner() ? 'Administrateur' : 'Employé');
    $initiales = collect(explode(' ', trim($u->name)))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
    $peutVendre = !$u->isSuperAdmin() && $u->canAccessSidebarItem('point_vente');
    $routeNotifications = $u->isSuperAdmin() ? 'admin.notifications.index' : 'notifications.index';
@endphp
<header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur sm:px-6 lg:px-8">
    <button type="button" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" x-on:click="sidebar = true" aria-label="Ouvrir le menu">
        <i data-lucide="menu" class="h-5 w-5"></i>
    </button>

    {{-- Fil d'Ariane --}}
    <nav class="flex min-w-0 items-center gap-2 text-sm">
        <span class="hidden text-slate-500 sm:inline">{{ $u->isSuperAdmin() ? 'Administration' : 'Ma boutique' }}</span>
        <i data-lucide="chevron-right" class="hidden h-4 w-4 text-slate-300 sm:inline"></i>
        <span class="truncate font-medium text-slate-900">@yield('title', 'Tableau de bord')</span>
    </nav>

    <div class="ml-auto flex items-center gap-2">
        @if ($peutVendre)
            <x-ui.button :href="route('ventes.pos')" icon="plus" class="hidden sm:inline-flex">Nouvelle vente</x-ui.button>
            <a href="{{ route('ventes.pos') }}" class="grid h-10 w-10 place-items-center rounded-xl bg-primary-600 text-white sm:hidden" aria-label="Nouvelle vente">
                <i data-lucide="plus" class="h-5 w-5"></i>
            </a>
        @endif

        {{-- Notifications --}}
        <x-ui.dropdown width="w-80">
            <x-slot:trigger>
                <button type="button" class="relative grid h-10 w-10 place-items-center rounded-xl text-slate-500 hover:bg-slate-100" aria-label="Notifications">
                    <i data-lucide="bell" class="h-5 w-5"></i>
                    @if (($notificationCount ?? 0) > 0)
                        <span class="absolute right-2 top-2 h-2 w-2 rounded-full bg-red-500 ring-2 ring-white"></span>
                    @endif
                </button>
            </x-slot:trigger>
            <x-slot:content>
                <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-slate-400">Notifications</p>
                @forelse (($notifications ?? collect())->take(5) as $notification)
                    <a href="{{ route($routeNotifications) }}" class="block rounded-xl px-3 py-2 hover:bg-slate-50">
                        <span class="block truncate text-sm font-medium text-slate-900">{{ $notification->titre }}</span>
                        <span class="block text-xs text-slate-500">{{ optional($notification->created_at)->diffForHumans() }}</span>
                    </a>
                @empty
                    <p class="px-3 py-4 text-center text-sm text-slate-500">Aucune notification</p>
                @endforelse
                <a href="{{ route($routeNotifications) }}" class="mt-1 block rounded-xl px-3 py-2 text-center text-sm font-semibold text-primary-600 hover:bg-primary-50">Tout voir</a>
            </x-slot:content>
        </x-ui.dropdown>

        {{-- Utilisateur --}}
        <x-ui.dropdown width="w-56">
            <x-slot:trigger>
                <button type="button" class="flex items-center gap-2 rounded-xl p-1 pr-2 hover:bg-slate-100">
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-primary-100 text-xs font-bold text-primary-700">{{ $initiales }}</span>
                    <span class="hidden text-left md:block">
                        <span class="block max-w-[10rem] truncate text-sm font-semibold leading-tight text-slate-900">{{ $u->name }}</span>
                        <span class="block text-xs leading-tight text-slate-500">{{ $role }}</span>
                    </span>
                    <i data-lucide="chevron-down" class="hidden h-4 w-4 text-slate-400 md:block"></i>
                </button>
            </x-slot:trigger>
            <x-slot:content>
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50">
                    <i data-lucide="user" class="h-4 w-4 text-slate-400"></i>Mon profil
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-red-600 hover:bg-red-50">
                        <i data-lucide="log-out" class="h-4 w-4"></i>Déconnexion
                    </button>
                </form>
            </x-slot:content>
        </x-ui.dropdown>
    </div>
</header>
```

- [ ] **Étape 6 : brancher les notifications**

Dans `app/Providers/AppServiceProvider.php`, remplacer la ligne :

```php
        view()->composer(['layouts.topbar', 'layouts.sidebar'], function ($view) {
```

par :

```php
        view()->composer(['layouts.topbar', 'layouts.sidebar', 'layouts.tw.partials.topbar', 'layouts.tw.partials.sidebar'], function ($view) {
```

- [ ] **Étape 7 : lancer les tests du gabarit**

Run : `php artisan test --filter=AppLayoutTest`
Expected : PASS (4 tests).

En cas d'erreur `Route [xxx] not defined`, comparer le nom avec `php artisan route:list --name=xxx` et corriger le nom de route dans la barre latérale.

- [ ] **Étape 8 : réécrire `resources/views/dashboard.blade.php`**

Les variables du contrôleur restent les mêmes :
- `$stats` : `ventes_aujourdhui`, `ventes_semaine`, `ventes_mois`, `depenses_mois`, `total_ventes`, `benefice_mois` ;
- `$totaux` : `chiffre_affaires`, `depenses_totales`, `nombre_ventes`, `nombre_produits`, `nombre_categories` ;
- `$ventesChart` et `$produitsChart` : `labels` et `data` ;
- `$dernieresVentes`, `$produitsRupture`, `$topProduits`, `$abonnementActif`, `$boutiqueActive`, `$user`.

```blade
@extends('layouts.tw.app')

@php
    use App\Support\Montant;

    $devise = $boutiqueActive->devise ?? 'FCFA';
    $prenom = explode(' ', trim($user->name))[0] ?? $user->name;
    $statuts = [
        'complet' => ['Payée', 'success'],
        'partiel' => ['Partiel', 'warning'],
        'impaye' => ['Impayée', 'danger'],
        'impayé' => ['Impayée', 'danger'],
    ];
    $benefice = (float) ($stats['benefice_mois'] ?? 0);
@endphp

@section('title', 'Tableau de bord')

@section('content')
    <x-ui.page-header :title="'Bonjour, ' . $prenom" :subtitle="ucfirst(now()->locale('fr')->translatedFormat('l j F Y')) . ($boutiqueActive ? ' · ' . $boutiqueActive->nom : '')">
        @if ($abonnementActif)
            <x-ui.badge tone="info" dot>
                {{ $abonnementActif->type_label }}
                @if ($abonnementActif->date_expiration && $abonnementActif->type_abonnement !== 'acquisition_definitive')
                    · jusqu'au {{ $abonnementActif->date_expiration->format('d/m/Y') }}
                @endif
            </x-ui.badge>
        @endif
        @if (auth()->user()->canAccessSidebarItem('rapports'))
            <x-ui.button :href="route('rapports.index')" variant="secondary" icon="trending-up">Rapports</x-ui.button>
        @endif
    </x-ui.page-header>

    {{-- Chiffres clés --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Ventes du jour" :value="Montant::format($stats['ventes_aujourdhui'] ?? 0)" :unit="$devise" icon="shopping-cart"
            :hint="'Semaine : ' . Montant::format($stats['ventes_semaine'] ?? 0) . ' ' . $devise" />
        <x-ui.stat label="Ventes du mois" :value="Montant::format($stats['ventes_mois'] ?? 0)" :unit="$devise" icon="trending-up" tone="success"
            :hint="Montant::format($totaux['nombre_ventes'] ?? 0) . ' ventes au total'" />
        <x-ui.stat label="Bénéfice du mois" :value="Montant::format($benefice)" :unit="$devise" icon="wallet"
            :tone="$benefice >= 0 ? 'success' : 'danger'" :trend="$benefice >= 0 ? 'up' : 'down'"
            :hint="$benefice >= 0 ? 'Ventes − dépenses du mois' : 'Dépenses supérieures aux ventes'" />
        <x-ui.stat label="Dépenses du mois" :value="Montant::format($stats['depenses_mois'] ?? 0)" :unit="$devise" icon="banknote" tone="warning"
            :hint="'Total : ' . Montant::format($totaux['depenses_totales'] ?? 0) . ' ' . $devise" />
    </div>

    {{-- Graphiques --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <x-ui.card title="Ventes des 7 derniers jours" class="lg:col-span-2">
            <div class="h-72"><canvas id="graphique-ventes"></canvas></div>
        </x-ui.card>
        <x-ui.card title="Produits par catégorie">
            @if (count($produitsChart['data'] ?? []))
                <div class="h-72"><canvas id="graphique-categories"></canvas></div>
            @else
                <x-ui.empty-state icon="package" title="Aucun produit">Ajoutez vos premiers produits.</x-ui.empty-state>
            @endif
        </x-ui.card>
    </div>

    {{-- Listes --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card title="Dernières ventes" :padding="false">
            <x-slot:actions>
                @if (auth()->user()->canAccessSidebarItem('historique_ventes'))
                    <a href="{{ route('ventes.index') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-700">Tout voir</a>
                @endif
            </x-slot:actions>
            @forelse ($dernieresVentes as $vente)
                @php [$libelle, $ton] = $statuts[$vente->statut_paiement ?? ''] ?? [ucfirst((string) ($vente->statut_paiement ?? 'Payée')), 'neutral']; @endphp
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-3.5 last:border-0">
                    <div class="min-w-0">
                        <p class="truncate font-mono text-sm font-semibold text-slate-900">{{ $vente->numero_vente }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $vente->created_at->format('d/m H:i') }} · {{ $vente->user->name ?? '—' }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-3">
                        <span class="font-mono text-sm font-semibold text-slate-900">{{ Montant::format($vente->total_final) }}</span>
                        <x-ui.badge :tone="$ton">{{ $libelle }}</x-ui.badge>
                    </div>
                </div>
            @empty
                <x-ui.empty-state icon="receipt" title="Aucune vente">Les ventes apparaîtront ici.</x-ui.empty-state>
            @endforelse
        </x-ui.card>

        <x-ui.card title="Stock à surveiller" :padding="false">
            <x-slot:actions>
                @if (auth()->user()->canAccessSidebarItem('stock'))
                    <a href="{{ route('stock.alertes') }}" class="text-sm font-semibold text-primary-600 hover:text-primary-700">Alertes</a>
                @endif
            </x-slot:actions>
            @forelse ($produitsRupture as $produit)
                <div class="flex items-center gap-4 border-b border-slate-100 px-5 py-3.5 last:border-0">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $produit->nom }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $produit->categorie }}</p>
                    </div>
                    <div class="w-32 shrink-0">
                        <p class="mb-1 flex justify-between text-xs"><span class="font-mono font-semibold">{{ $produit->quantite_stock }}</span><span class="text-slate-400">seuil {{ $produit->stock_minimum }}</span></p>
                        <x-ui.progress :value="$produit->quantite_stock" :max="max(1, $produit->stock_minimum * 2)" :threshold="$produit->stock_minimum" />
                    </div>
                </div>
            @empty
                <x-ui.empty-state icon="check" title="Stock en ordre">Aucun produit sous le seuil.</x-ui.empty-state>
            @endforelse
        </x-ui.card>
    </div>

    {{-- Meilleures ventes --}}
    @if (count($topProduits))
        <x-ui.card title="Produits les plus vendus" :padding="false" class="mt-6">
            <x-ui.table class="!rounded-none !border-0">
                <x-slot:head><th>#</th><th>Produit</th><th>Catégorie</th><th class="!text-right">Quantité vendue</th></x-slot:head>
                @foreach ($topProduits as $index => $produit)
                    <tr>
                        <td class="font-mono text-slate-400">{{ $index + 1 }}</td>
                        <td class="font-semibold text-slate-900">{{ $produit->nom }}</td>
                        <td><x-ui.badge>{{ $produit->categorie ?? '—' }}</x-ui.badge></td>
                        <td class="text-right font-mono font-semibold">{{ Montant::format($produit->total_quantite) }}</td>
                    </tr>
                @endforeach
            </x-ui.table>
        </x-ui.card>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const rgb = (n) => getComputedStyle(document.documentElement).getPropertyValue('--primary-' + n).trim();
            const primaire = `rgb(${rgb(600)})`;
            Chart.defaults.font.family = '"Plus Jakarta Sans", sans-serif';
            Chart.defaults.color = '#64748b';

            const ventes = document.getElementById('graphique-ventes');
            if (ventes) {
                new Chart(ventes, {
                    type: 'bar',
                    data: {
                        labels: @json($ventesChart['labels'] ?? []),
                        datasets: [{ data: @json($ventesChart['data'] ?? []), backgroundColor: `rgb(${rgb(500)} / 0.85)`, hoverBackgroundColor: primaire, borderRadius: 8, maxBarThickness: 42 }],
                    },
                    options: {
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => new Intl.NumberFormat('fr-FR').format(c.parsed.y) + ' {{ $devise }}' } } },
                        scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: '#f1f5f9' }, border: { display: false } } },
                    },
                });
            }

            const categories = document.getElementById('graphique-categories');
            if (categories) {
                new Chart(categories, {
                    type: 'doughnut',
                    data: {
                        labels: @json($produitsChart['labels'] ?? []),
                        datasets: [{ data: @json($produitsChart['data'] ?? []), backgroundColor: [600, 400, 300, 200, 800, 500, 100].map((n) => `rgb(${rgb(n)})`), borderWidth: 0 }],
                    },
                    options: { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } } },
                });
            }
        });
    </script>
@endpush
```

- [ ] **Étape 9 : compiler et vérifier les vues**

Run : `npm run build && php artisan view:cache && php artisan view:clear`
Expected : réussite.

Run : `php artisan test`
Expected : seulement les 4 échecs connus. `DashboardTotalsTest` échoue toujours pour la même raison : `DATE_SUB` sous SQLite.

- [ ] **Étape 10 : point de contrôle**

`php -l app/Providers/AppServiceProvider.php` → aucune erreur.

---

### Task 7 : Recette sur MySQL, vérification visuelle et guide de déploiement

**Files:**
- Modify : `DEPLOIEMENT_LWS.md` (section « Compiler le front »)
- Utilise :
  - la base locale `caisse_principale` et ses comptes de test (`proprioA@test.local`, `employeA@test.local`, `thevie06@gmail.com`, tous avec le mot de passe `Test@12345`) ;
  - les scripts `recette.sh` et `ecritures.sh` du dossier temporaire de la session. S'ils ont disparu, refaire la même recette : chaque profil appelle chaque page et vérifie le code HTTP.

- [ ] **Étape 1 : compiler et lancer le serveur**

Run : `npm run build`, puis, en arrière-plan, `php artisan serve --port=8765`.

- [ ] **Étape 2 : recette HTTP**

Relancer `recette.sh`.
Expected :
- mêmes résultats que lors de l'audit : seuls les 3 rapports sans paramètres renvoient 302, comme avant ;
- `/` renvoie désormais **200** pour un visiteur ;
- `/dashboard` renvoie 200 pour le propriétaire, l'employé et le super admin avec une boutique sélectionnée ;
- aucune erreur 500, aucune alerte `XSS!`.

Vérifier aussi : `curl -s http://127.0.0.1:8765/ | grep -c "Économisez 70 800 FCFA"` → `1`.

- [ ] **Étape 3 : vérification visuelle**

1. Prendre des captures de `/` et `/login` avec Chrome sans interface, s'il est installé :
   `"C:/Program Files/Google/Chrome/Application/chrome.exe" --headless=new --window-size=1440,2400 --screenshot=landing-1440.png http://127.0.0.1:8765/`
   Faire de même en 375 px de large et pour `/login`, en enregistrant les images dans le dossier temporaire de la session.
2. Les relire et comparer avec la référence : alignements, aucun débordement horizontal à 375 px, polices chargées (pas de police système).
3. Pour `/dashboard`, qui demande d'être connecté : demander à l'utilisateur d'ouvrir `http://127.0.0.1:8765/login` avec `proprioA@test.local` / `Test@12345`.
4. Pour tester le thème `abaya`, exécuter `UPDATE boutiques SET theme_color='abaya' WHERE id=1`, vider le cache (`php artisan cache:clear`) et contrôler la couleur.

- [ ] **Étape 4 : guide de déploiement**

Ajouter à `DEPLOIEMENT_LWS.md`, après la configuration du fichier `.env` :

````markdown
### Compiler le front (Tailwind)

Le style des nouvelles pages est compilé sur votre PC, pas sur l'hébergement :

```bash
npm install      # une seule fois
npm run build    # à chaque modification des vues ou du CSS
```

Envoyez ensuite le dossier `public/build/` sur LWS avec le reste du projet. Sans lui, les pages en
nouveau style affichent une erreur « Vite manifest not found ». Ne lancez jamais `npm run dev` en production.
````

- [ ] **Étape 5 : point de contrôle final**

- `php artisan test` → seulement les 4 échecs connus. Tous les tests `tests/Feature/Front/*` sont verts.
- `npm run build` → OK.
- Arrêter le serveur de test.
