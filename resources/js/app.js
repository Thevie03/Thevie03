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
import JsBarcode from 'jsbarcode';
import './pwa';
import { ajouter, lister, prochainNumeroProvisoire, retirer } from './hors-ligne/file';
import { demarrer, envoyer, etat, testerConnexion, utilisateurCourant } from './hors-ligne/synchro';
import { boutiqueDuTicket, imprimerTicket } from './hors-ligne/ticket';
import bandeauHorsLigne from './hors-ligne/bandeau';

window.Alpine = Alpine;

// Identifiant unique d'une vente hors ligne (crypto.randomUUID exige https ou localhost)
const nouvelUuid = () => {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') return window.crypto.randomUUID();
    const octets = window.crypto.getRandomValues(new Uint8Array(16));
    octets[6] = (octets[6] & 0x0f) | 0x40; // version 4
    octets[8] = (octets[8] & 0x3f) | 0x80; // variante RFC 4122
    const hex = [...octets].map((o) => o.toString(16).padStart(2, '0')).join('');
    return `${hex.slice(0, 8)}-${hex.slice(8, 12)}-${hex.slice(12, 16)}-${hex.slice(16, 20)}-${hex.slice(20)}`;
};

// Point de vente hors ligne : file des ventes, envoi, ticket local
window.horsLigne = {
    ajouter, lister, retirer, prochainNumeroProvisoire, envoyer, etat,
    testerConnexion, utilisateurCourant, imprimerTicket, boutiqueDuTicket, nouvelUuid,
};
Alpine.data('bandeauHorsLigne', bandeauHorsLigne);
demarrer();
window.Chart = Chart;

// Remplace chaque <i data-lucide="nom"> par l'icône SVG correspondante
window.renderIcons = () => createIcons({ icons, attrs: { 'stroke-width': 1.75 } });
document.addEventListener('DOMContentLoaded', () => window.renderIcons());

// Codes-barres : <svg data-code-barre="..." data-format="EAN13|CODE128" data-hauteur="60">
window.renderCodesBarres = () => {
    document.querySelectorAll('svg[data-code-barre]').forEach((svg) => {
        const options = {
            format: svg.dataset.format || 'CODE128',
            height: parseInt(svg.dataset.hauteur || '60', 10),
            width: parseFloat(svg.dataset.largeur || '2'),
            fontSize: parseInt(svg.dataset.taillePolice || '14', 10),
            margin: 6,
            displayValue: true,
            font: 'JetBrains Mono, monospace',
        };
        try {
            JsBarcode(svg, svg.dataset.codeBarre, options);
        } catch (e) {
            JsBarcode(svg, svg.dataset.codeBarre, { ...options, format: 'CODE128' });
        }
    });
};
document.addEventListener('DOMContentLoaded', () => window.renderCodesBarres());

// Nouveau code EAN-13 interne (préfixe 2), même règle que App\Support\CodeBarre::generer()
// (l'unicité est revérifiée par le serveur à l'enregistrement)
window.genererCodeBarre = () => {
    let base = '2';
    for (let i = 0; i < 11; i++) base += Math.floor(Math.random() * 10);
    const somme = [...base].reduce((s, c, i) => s + Number(c) * (i % 2 === 0 ? 1 : 3), 0);
    return base + ((10 - (somme % 10)) % 10);
};

Alpine.start();
