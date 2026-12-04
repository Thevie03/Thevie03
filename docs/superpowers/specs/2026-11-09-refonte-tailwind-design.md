# Refonte du front TheVie avec Tailwind CSS — Document de conception

**Date :** 09/11/2026
**Statut :** à valider

## 1. Objectif

Donner à TheVie une **image professionnelle qui aide à vendre** l'application :

- une landing page publique qui présente le produit et pousse le prospect à vous contacter ;
- une interface interne moderne et épurée, cohérente du premier au dernier écran.

**Référence visuelle :** la capture « Gestion des Produits & Stocks » fournie le 09/11/2026. On reprend **uniquement son style**, jamais ses fonctions. Aucune fonction absente de l'application n'est affichée : pas d'import CSV, pas de « Fermer la caisse », pas d'indicateur « Synchronisé ».

**Critère de réussite :** un prospect voit la landing page, la connexion puis le tableau de bord, et l'ensemble paraît être un seul produit, moderne et soigné.

## 2. Découpage

Ce document couvre les **étapes 1 à 3**. L'étape 4 fera l'objet d'un document séparé.

| Étape | Contenu |
|---|---|
| 1. Fondations | Tailwind via Vite, charte (couleurs, polices, icônes), thèmes par boutique, bibliothèque de composants Blade |
| 2. Pages publiques | Landing page, connexion, mot de passe oublié, réinitialisation |
| 3. Gabarit de l'application | Barre latérale, barre du haut, tableau de bord |
| 4. Migration (document séparé) | Les autres écrans, module par module, puis suppression de Bootstrap |

**Coexistence :** les écrans pas encore migrés gardent l'ancien gabarit Bootstrap (`layouts.app`). Les écrans migrés utilisent le nouveau gabarit (`layouts.tw`). Une page ne charge jamais les deux feuilles de style.

## 3. Choix techniques

| Sujet | Choix | Raison |
|---|---|---|
| CSS | **Tailwind CSS 3.4** + PostCSS + plugin `@tailwindcss/forms` | Compatible avec Laravel 9 et Vite 4 ; Tailwind 4 demande Vite 5+, risqué sur Laravel 9 |
| Compilation | **Vite 4** + `laravel-vite-plugin` 0.8, directive `@vite` | Méthode standard de Laravel 9.52 |
| JavaScript | **Alpine.js** (menus, modales, onglets) et **Chart.js**, installés par npm et compilés | Remplace le JavaScript de Bootstrap ; plus de CDN pour ces bibliothèques |
| Icônes | **Lucide** (traits fins, comme sur la référence), via le paquet npm `lucide` : `<i data-lucide="nom">` | Remplace Font Awesome sur les écrans migrés |
| Polices | **Plus Jakarta Sans** (texte et titres) et **JetBrains Mono** (montants, références), hébergées dans le projet via `@fontsource` | Pas de dépendance à Google Fonts ; compatibles avec la politique de sécurité (CSP) actuelle |
| Déploiement | `npm run build` sur le poste, puis envoi de `public/build/` sur LWS | Pas besoin de Node.js sur l'hébergement |

**Politique de sécurité (CSP) :** en mode développement (`npm run dev`), le middleware `SecurityHeaders` autorise le serveur Vite local (`localhost:5173`, avec son websocket). Il ne l'autorise jamais en production.

## 4. Charte graphique

### Couleurs

- **Neutres :** palette `slate` de Tailwind.
  - Fond de page : `slate-50`.
  - Cartes : blanc, bordure `slate-200`.
  - Texte : `slate-900`, et `slate-500` pour le texte secondaire.
- **Couleur principale (`primary`) :** définie par des variables CSS. Elle change selon la boutique.

| Thème boutique (`theme_color`) | Couleur principale |
|---|---|
| `default` | Indigo (`#4F46E5`), comme sur la référence |
| `blue` | Bleu |
| `green` | Émeraude |
| `purple` | Violet |
| `orange` | Orange |
| `abaya` | Rouge (`#DC2626`), comme aujourd'hui |

**Fonctionnement :**
- Tailwind déclare `primary-50` à `primary-900` sous la forme `rgb(var(--primary-600) / <alpha-value>)`.
- Une classe `theme-xxx` placée sur `<html>` change les variables.
- La landing page et la connexion utilisent toujours le thème `default`.

**Couleurs d'état :**
- succès : `emerald` ;
- alerte : `amber` ;
- danger : `red` ;
- information : `primary`.

### Typographie

- **Titres de page :** Plus Jakarta Sans, gras (`font-bold`), serrés (`tracking-tight`), environ 28 px.
- **Libellés de carte :** petites majuscules espacées (`text-xs uppercase tracking-wide text-slate-500`).
- **Montants, quantités et références :** JetBrains Mono avec chiffres tabulaires. Par exemple `8 450 000 FCFA`, `SKU: BZ-9042-BL`.

### Formes

- **Cartes :** arrondi `rounded-2xl`, bordure fine, ombre quasi nulle (`shadow-sm` au maximum).
- **Boutons et champs :** arrondi `rounded-xl`. Halo `primary` au focus.
- **Pastilles :** arrondi `rounded-full`, fond pâle et texte foncé de la même couleur.

## 5. Bibliothèque de composants Blade

Les composants sont rangés dans `resources/views/components/ui/` et s'utilisent sous la forme `<x-ui.xxx>`. Chaque composant a une seule responsabilité et ne contient aucune logique métier.

| Composant | Rôle |
|---|---|
| `button` | Variantes `primary`, `secondary`, `ghost`, `danger` ; tailles `sm`/`md` ; icône facultative ; rendu en `<a>` ou `<button>` |
| `card` | Conteneur blanc avec bordure ; titre et actions facultatifs |
| `stat` | Carte de chiffre clé : libellé, icône dans une pastille colorée, valeur (police mono), ligne de détail (tendance verte ou rouge) |
| `badge` | Pastille de statut : `success`, `warning`, `danger`, `info`, `neutral` |
| `page-header` | Titre, sous-titre et zone d'actions à droite |
| `input`, `select`, `textarea`, `label`, `field-error` | Champs de formulaire uniformes, avec affichage des erreurs Laravel |
| `table` | Tableau aéré : en-tête gris clair, lignes séparées, ligne teintée possible (par exemple en cas de rupture) |
| `progress` | Barre de niveau (stock), couleur selon le seuil |
| `filter-chips` | Raccourcis de filtre en pastilles avec compteur (« Tous (142) ») |
| `modal`, `dropdown` | Fonctionnent avec Alpine.js |
| `empty-state` | Message quand une liste est vide |
| `flash` | Messages de succès ou d'erreur de la session |

## 6. Pages publiques (étape 2)

### Landing page — `/`

**Route :** un visiteur non connecté voit la landing page. Un utilisateur connecté est redirigé vers le tableau de bord, comme aujourd'hui.

**Configuration :** les prix et les coordonnées sont dans `config/thevie.php`, faciles à modifier :

```php
'contact' => ['email' => 'thevie06@gmail.com', 'telephone' => '07 09 68 67 51', 'whatsapp' => '2250709686751'],
'formules' => [
    ['nom' => 'Mensuel', 'prix' => 20900, 'periode' => 'mois', 'mois' => 1],
    ['nom' => 'Trimestriel', 'prix' => 56000, 'periode' => '3 mois', 'mois' => 3],
    ['nom' => 'Annuel', 'prix' => 180000, 'periode' => 'an', 'mois' => 12, 'mise_en_avant' => true],
],
'utilisateurs_par_boutique' => '3 utilisateurs : vous + 2 employés',
```

L'économie affichée est calculée et non écrite en dur : `prix mensuel × mois − prix`. Cela donne 6 700 FCFA pour le trimestriel et 70 800 FCFA pour l'annuel, soit 15 000 FCFA par mois.

**Sections :**
1. **En-tête** : logo, liens vers les sections (Fonctionnalités, Tarifs, FAQ), « Se connecter », bouton « Demander une démo ».
2. **Accueil** :
   - accroche « La caisse qui fait grandir votre boutique. » ;
   - texte de présentation ;
   - boutons « Demander une démo » (vers la section Contact) et « Écrire sur WhatsApp » (lien `wa.me`) ;
   - bandeau « Démo gratuite · Données sécurisées · Ordinateur, tablette et téléphone » ;
   - aperçu stylisé du tableau de bord, réalisé en HTML et CSS, sans capture d'écran.
3. **Fonctionnalités** : 6 cartes.
   - Point de vente : espèces, Mobile Money, carte ; paiements partiels.
   - Stock en temps réel et alertes.
   - Rapports et bénéfices, avec export PDF et Excel.
   - Employés et droits d'accès.
   - Factures professionnelles.
   - Clients et fournisseurs.
4. **Comment ça marche** :
   - 01 Contactez-nous (démo gratuite) ;
   - 02 Nous créons votre compte et votre boutique ;
   - 03 Vous vendez.
5. **Tarifs** :
   - 3 cartes, avec l'annuelle mise en avant (« Le plus avantageux ») ;
   - mêmes avantages pour toutes : toutes les fonctionnalités, 3 utilisateurs ;
   - bouton « Choisir » qui ouvre WhatsApp avec un message prérempli indiquant la formule.
6. **FAQ** : accordéon Alpine.js.
   - *Internet ?* Oui, l'application est en ligne : vos données sont accessibles partout et ne se perdent pas si votre appareil tombe en panne.
   - *Sécurité ?* Accès par mot de passe ; chaque boutique ne voit que ses propres données ; sauvegardes possibles.
   - *Plusieurs boutiques ?* Un abonnement couvre une boutique ; contactez-nous pour en ajouter.
   - *Paiement ?* Contactez-nous, nous vous indiquerons les modes de paiement.
7. **Contact** : bandeau indigo « Prêt à moderniser votre boutique ? » avec le bouton WhatsApp, le téléphone (`tel:`) et l'email (`mailto:`).
8. **Pied de page** : logo, © année, « Se connecter ». Pas de lien vers les conditions d'utilisation : la page existante est réservée aux utilisateurs connectés.

**Logo :** le mot-symbole « THEVIE » est reproduit en texte (police grasse, espacement large). Les fichiers PNG actuels ont un fond intégré.

**Responsive :** la page doit être lisible à partir de 360 px de large. Sur mobile, le menu passe dans un panneau Alpine.js, et les grilles passent sur une seule colonne.

**Référencement :** balises `title`, `meta description` et Open Graph renseignées.

### Pages d'authentification

Elles reprennent la mise en page validée : panneau indigo à gauche (logo, accroche, lien « Demandez une démo gratuite »), formulaire à droite. Sur mobile, le panneau est masqué.

**Gabarit commun :** `layouts/tw/guest.blade.php`.

**Pages concernées :** connexion, mot de passe oublié, réinitialisation du mot de passe, confirmation du mot de passe.

**Inscription publique :** la page `register` n'est plus mise en avant, puisque le prospect doit vous contacter. Le lien « S'inscrire » de la page de connexion est retiré. La route `register` reste en place : la supprimer est une décision à part.

## 7. Gabarit de l'application et tableau de bord (étape 3)

### Gabarit `layouts/tw/app.blade.php`

**Barre latérale claire** (blanche, bordure droite), fixe sur ordinateur et en tiroir Alpine.js sur mobile :
- logo THEVIE ;
- boutique active (pastille verte et nom). Pour le super admin, un menu déroulant permet de changer de boutique via la route existante `boutiques.select` ;
- menus avec icônes Lucide. L'élément actif a un fond `primary-50` et un texte `primary-700` ;
- groupes de menus séparés par un libellé (comme « ADMINISTRATION » sur la référence) ;
- affichage des menus **exactement selon les règles actuelles** : `canAccessSidebarItem` et les rôles. Le nouveau gabarit ne change aucun droit ;
- carte en bas : utilisateur connecté (initiales, nom, rôle « Super administrateur », « Administrateur » ou « Employé »), comme dans l'ancienne barre latérale. Un résumé de caisse demanderait une requête de plus sur chaque page : ce n'est pas retenu.

**Barre du haut :**
- fil d'Ariane ;
- pas de champ de recherche global : il n'existe pas aujourd'hui. Les recherches restent dans les filtres de chaque liste ;
- bouton principal « Nouvelle vente » vers le point de vente, pour les profils qui y ont accès ;
- cloche de notifications avec compteur, à partir des données déjà partagées par `AppServiceProvider` ;
- avatar (initiales), nom, rôle et boutique, avec un menu Profil / Déconnexion.

**Messages flash** : affichés via `<x-ui.flash>`.

### Tableau de bord

La vue `dashboard.blade.php` est réécrite avec les composants. **Les données ne changent pas** : on garde `DashboardController` et ses variables.

- **En-tête** : salutation, date et actions.
- **Chiffres clés** : une rangée de 4 cartes `stat`.
- **Graphique** : Chart.js aux couleurs `primary`.
- **Listes** : dernières ventes avec badges de statut, produits en alerte avec barre de progression.

## 8. Ce qui ne change pas

- Aucune route, aucun contrôleur, aucune règle d'accès n'est modifié, à l'exception de la route `/` pour la landing page.
- Les écrans non migrés restent sur Bootstrap et fonctionnent comme aujourd'hui.

## 9. Gestion des erreurs et états

- Chaque liste du tableau de bord affiche un `empty-state` quand elle est vide.
- Les erreurs de formulaire s'affichent sous chaque champ via `field-error`.
- Si `public/build/manifest.json` est absent (compilation oubliée), Laravel affiche une erreur explicite. Le guide de déploiement rappellera l'étape `npm run build`.

## 10. Vérification

- `npm run build` réussit.
- `php artisan view:cache` compile toutes les vues.
- Les tests existants passent toujours (24/28, les 4 échecs connus étant antérieurs).
- La recette HTTP (`recette.sh`) ne montre aucune régression : mêmes codes de réponse pour tous les profils.
- **Vérification visuelle :**
  - captures de la landing page, de la connexion et du tableau de bord à 1440 px, 768 px et 375 px ;
  - tableau de bord vérifié avec les thèmes `default` et `abaya` ;
  - comparaison avec la référence.
- **Contraste :** le texte respecte un contraste d'au moins 4,5:1, niveau WCAG AA.

## 11. Hors périmètre

- La migration des autres écrans (étape 4, document séparé).
- Les nouvelles fonctions vues sur la référence : import CSV, ouverture et fermeture de caisse, recherche globale ⌘K.
- Le mode sombre.
- La suppression de la route `register`.
