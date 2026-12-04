# PWA et ventes hors connexion — plan de réalisation

> **Pour les agents :** sous-compétence REQUISE : superpowers:subagent-driven-development (recommandé) ou superpowers:executing-plans, tâche par tâche. Les étapes utilisent des cases à cocher (`- [ ]`).

**Objectif :** TheVie s'installe comme une application, et le point de vente continue d'encaisser et d'imprimer le ticket sans internet. Les ventes sont envoyées automatiquement au retour de la connexion, sans perte ni doublon.

**Architecture :**
- Un service worker statique (`public/sw.js`) met en cache les fichiers compilés et la page du point de vente (réseau d'abord, cache en secours). Hors connexion, le point de vente s'ouvre donc depuis le cache, avec ses produits et ses clients intégrés.
- Une vente encaissée hors ligne est placée dans une file IndexedDB, puis son ticket est imprimé sur l'appareil.
- Un module de synchronisation envoie la file en JSON à `POST /ventes/hors-ligne`. Côté serveur, un service enregistre ces ventes sans jamais les refuser pour une raison métier : il les marque « à vérifier » et notifie le propriétaire.

**Technologies :** Laravel 9, Blade, Alpine, Tailwind 3.4, Vite 4, `idb-keyval@6.2.1` (nouvelle dépendance), API Service Worker / Cache.

**Conception :** `docs/superpowers/specs/2026-11-11-pwa-hors-ligne-design.md`. À lire avant toute tâche.

## Contraintes globales
- Textes visibles en français. Composants `x-ui.*`. Toute icône Lucide utilisée est déclarée dans `resources/js/icons.js`.
- Tests : `php artisan test` (SQLite en mémoire, forcé dans `phpunit.xml`). 4 échecs anciens connus et tolérés : ProfileTest x2, PasswordUpdateTest, DashboardTotalsTest.
- Fichiers écrits avec les outils Edit/Write (UTF-8), jamais via PowerShell `Set-Content`.
- Pas de git dans ce projet : les étapes « commit » sont remplacées par une ligne dans le registre de la session.
- Hébergement LWS sans Node : `npm run build` en local. Le service worker et le manifeste sont des fichiers statiques de `public/`, servis à la racine (portée `/`).
- La production doit être en HTTPS (à rappeler dans le compte rendu final).
- Les notifications « à vérifier » vont au **propriétaire de la boutique** uniquement (`boutiques.owner_id`), via `NotificationService::notifierUser($userId, $titre, $message, $type, $priorite, $module, $data)`.
- Une vente hors ligne n'est **jamais refusée pour une raison métier**. Seuls les cas de sécurité sont refusés (vendeur ≠ utilisateur connecté, produit d'une autre boutique) et la vente reste alors sur l'appareil.

## Points d'attention pour la relecture
1. **Coupure pendant l'envoi** (le serveur a enregistré, la réponse est perdue) : le renvoi du même `uuid` renvoie la vente existante, sans doublon. → test `test_renvoi_meme_uuid_ne_cree_pas_de_doublon` (Tâche 2).
2. **Session expirée au retour d'internet** (réponse 401 ou 419) : la file reste intacte et le bandeau demande de se reconnecter. → vérification Chrome, étape 7.4 (Tâche 7).
3. **Navigateur fermé puis rouvert sans internet** : le point de vente s'ouvre depuis le cache, la file est toujours là, et le stock affiché tient compte des ventes en attente. → vérification Chrome, étape 7.3.
4. **Déconnexion avec des ventes en attente** : la page du point de vente en cache est effacée, mais la file est conservée. → vérification Chrome, étape 7.5.
5. **Deux caisses, ventes arrivées dans le désordre** : c'est la vente la plus tardive en heure réelle qui est marquée, même si elle est arrivée la première. → test `test_conflit_stock_marque_la_vente_la_plus_tardive_meme_arrivee_avant` (Tâche 2).

---

### Tâche 1 : schéma des ventes hors ligne et numérotation à la date réelle

**Fichiers :**
- Créer : `database/migrations/2026_11_11_100000_add_hors_ligne_to_ventes_table.php`
- Modifier : `app/Models/Vente.php` (`$fillable`, `$casts`, `boot()` lignes ~186-215)
- Test : `tests/Feature/VenteHorsLigneModeleTest.php`

**Interfaces produites :** colonnes de `ventes` :
- `uuid_hors_ligne` : string(36), nullable, unique ;
- `numero_provisoire` : string(20), nullable ;
- `a_verifier` : boolean, défaut false ;
- `motifs_verification` : json, nullable (tableau de chaînes, cast `array`) ;
- `verifiee_par` : foreignId nullable vers `users`, nullOnDelete ;
- `verifiee_le` : timestamp nullable.

Méthode `Vente::ajouterMotifVerification(string $motif): void` : ajoute le motif sans doublon, met `a_verifier = true` et sauvegarde.

- [ ] **1.1 Écrire les tests**
  - `test_numero_vente_suit_la_date_reelle` : `Vente::factory()->create(['created_at' => '2026-11-09 18:30:00', 'numero_vente' => ''])` donne un `numero_vente` qui commence par `V-20261109-`. Une deuxième vente au même `created_at` donne `V-20261109-0002`.
  - `test_ajouter_motif_verification` : deux appels avec « Prix modifié » et un appel avec « Caisse fermée » donnent `a_verifier === true` et `motifs_verification === ['Prix modifié', 'Caisse fermée']`.
- [ ] **1.2 Lancer** `php artisan test --filter=VenteHorsLigneModeleTest` → ÉCHEC (colonnes absentes).
- [ ] **1.3 Implémenter** la migration (avec `down()`), les fillable et casts, et `ajouterMotifVerification`. Dans `boot()`, la date du numéro et le `whereDate` utilisent `Carbon::parse($vente->created_at ?? now())` au lieu de `date('Ymd')` et `today()`.
- [ ] **1.4 Lancer** le filtre → SUCCÈS. Puis `php artisan migrate`. Puis la suite complète → seulement les 4 échecs connus.

### Tâche 2 : service d'enregistrement d'une vente hors ligne

**Fichiers :**
- Créer : `app/Services/VenteHorsLigneService.php`
- Test : `tests/Feature/VenteHorsLigneServiceTest.php`

**Interfaces :**
- Utilise : les colonnes et `ajouterMotifVerification` de la Tâche 1.
- Produit : `VenteHorsLigneService::enregistrer(User $vendeur, array $donnees): Vente`. Lève `App\Exceptions\VenteHorsLigneRefusee` (à créer, `extends \RuntimeException`) dans les seuls cas de sécurité.
- Format de `$donnees` (déjà validé structurellement par la Tâche 3) :
  - `uuid` : string ;
  - `numero_provisoire` : string ;
  - `vendu_le` : chaîne ISO 8601 ;
  - `client_id` : ?int ;
  - `remise` : int ;
  - `notes` : ?string ;
  - `lignes` : `[{produit_id:int, nom:string, prix_unitaire:int, quantite:int}]` ;
  - `paiements` : `[{mode:'especes'|'mobile_money'|'carte', montant:int}]`.

**Règles (issues de la conception, section D) :**
- Idempotence : si une vente avec ce `uuid_hors_ligne` existe, la retourner sans rien modifier.
- Boutique = `$vendeur->boutique_id`. Un produit qui existe (`withoutGlobalScopes`) dans une autre boutique déclenche `VenteHorsLigneRefusee('Produit d\'une autre boutique')`.
- `created_at` = `vendu_le`, ramené à `now()` s'il est dans le futur.
- Totaux calculés à partir des prix envoyés : `total = Σ prix_unitaire × quantite`, et `total_final = total − min(remise, total)`.
- Paiements : même logique que `VenteController::store` (statut `complet` ou `partiel`). Les paiements au-delà du total sont plafonnés au total.
- Une transaction. Le stock est décrémenté sans contrôle. Mouvement de stock avec le motif `Vente #{numero_vente} (hors ligne {numero_provisoire})`.
- Motifs, en copie exacte. Chaque motif ajouté envoie aussi une notification au propriétaire : titre « Vente à vérifier », message `Vente {numero_provisoire} de {vendeur->name} : {motif}`, type `warning`, module `ventes`, data `['vente_id' => id]`.
  - Prix différent du prix actuel arrondi : `Prix modifié pour {nom} : vendu {prix} FCFA, prix actuel {actuel} FCFA`.
  - Produit inactif : `Produit désactivé : {nom}`.
  - Produit supprimé (introuvable) : pas de ligne `vente_details` ni de stock. La note de la vente est complétée par `Article supprimé du catalogue : {nom} × {quantite} à {prix_unitaire} FCFA`, et le motif `Produit supprimé : {nom}` est ajouté. Les totaux incluent cette ligne.
  - Client introuvable ou inactif : `client_id = null` et motif `Client introuvable ou désactivé`.
  - Caisse de ce jour déjà fermée (`Caisse` de la boutique, `date` = jour de `vendu_le`, `solde_fermeture` non nul) : `Caisse du {d/m/Y} déjà fermée : écart à prévoir`.
  - `vendu_le` de plus de 7 jours : `Vente de plus de 7 jours`.
  - Stock négatif après décrément : parmi les ventes avec `uuid_hors_ligne` non nul, de cette boutique, des 7 derniers jours et contenant ce produit, prendre celle au `created_at` le plus tardif. Lui ajouter `Stock insuffisant pour {nom}`.

- [ ] **2.1 Écrire les tests**
  - `test_enregistre_avec_heure_et_prix_reels` : `created_at` = `vendu_le`, `prix_unitaire` = prix envoyé, le stock diminue, `numero_provisoire` est conservé.
  - `test_renvoi_meme_uuid_ne_cree_pas_de_doublon` : deux appels donnent 1 vente et un stock décrémenté une seule fois.
  - `test_stock_insuffisant_est_enregistre_et_marque` : stock 1, vente de 2 → stock −1, `a_verifier`, motif `Stock insuffisant pour …`, 1 notification pour l'owner.
  - `test_conflit_stock_marque_la_vente_la_plus_tardive_meme_arrivee_avant` : stock 1. Vente B (10:05) envoyée d'abord, puis vente A (10:00). B est marquée, A ne l'est pas.
  - `test_prix_modifie_produit_inactif_client_inactif_vieille_vente_caisse_fermee` : un cas par motif, chacun vérifiant le texte exact.
  - `test_produit_supprime_est_note_sans_ligne` : la note et le motif sont présents, aucun `vente_details` n'est créé, `total` inclut la ligne.
  - `test_produit_d_une_autre_boutique_est_refuse` : `expectException(VenteHorsLigneRefusee::class)` et aucune vente créée.
  - `test_vendu_le_futur_ramene_a_maintenant`.
- [ ] **2.2 Lancer** `php artisan test --filter=VenteHorsLigneServiceTest` → ÉCHEC.
- [ ] **2.3 Implémenter** le service et l'exception.
- [ ] **2.4 Lancer** le filtre → SUCCÈS.

### Tâche 3 : routes JSON d'envoi et de jeton

**Fichiers :**
- Créer : `app/Http/Controllers/VenteHorsLigneController.php`
- Modifier : `routes/web.php`. Dans le groupe `ventes.` (ligne ~181), **avant** `/{vente}` : `Route::post('/hors-ligne', …@store)->name('hors-ligne.store')` et `Route::get('/hors-ligne/jeton', …@jeton)->name('hors-ligne.jeton')`.
- Test : `tests/Feature/VenteHorsLigneRouteTest.php`

**Interfaces :**
- Utilise : `VenteHorsLigneService::enregistrer` et `VenteHorsLigneRefusee`.
- Produit :
  - `POST /ventes/hors-ligne` avec le corps JSON = le format de la Tâche 2 plus `vendeur_id:int`. Réponses :
    - 200 `{uuid, numero_vente, a_verifier}` ;
    - 403 `{message}` si `vendeur_id !== auth()->id()` ;
    - 409 `{message}` pour `VenteHorsLigneRefusee` ;
    - 422 pour une structure invalide.
  - `GET /ventes/hors-ligne/jeton` → `{jeton: csrf_token(), utilisateur_id}`.
- Validation structurelle :
  - `uuid` : `required|uuid` ;
  - `numero_provisoire` : `required|string|max:20` ;
  - `vendu_le` : `required|date` ;
  - `vendeur_id` : `required|integer` ;
  - `client_id` : `nullable|integer` ;
  - `remise` : `nullable|integer|min:0` ;
  - `notes` : `nullable|string|max:500` ;
  - `lignes` : `required|array|min:1` ;
  - `lignes.*.produit_id` : `required|integer` ;
  - `lignes.*.nom` : `required|string|max:255` ;
  - `lignes.*.prix_unitaire` : `required|integer|min:0` ;
  - `lignes.*.quantite` : `required|integer|min:1` ;
  - `paiements` : `array` ;
  - `paiements.*.mode` : `in:especes,mobile_money,carte` ;
  - `paiements.*.montant` : `integer|min:0`.

- [ ] **3.1 Écrire les tests** : 200 avec `numero_vente` renvoyé ; 403 pour un autre `vendeur_id` ; 409 pour un produit d'une autre boutique ; 422 sans `lignes` ; invité redirigé (302) ou 401 ; le jeton est renvoyé.
- [ ] **3.2 Lancer** → ÉCHEC. **3.3 Implémenter.** **3.4 Lancer** → SUCCÈS.

### Tâche 4 : historique — indicateur « À vérifier » et « Marquer comme vérifiée »

**Fichiers :**
- Modifier :
  - `app/Http/Controllers/VenteController.php` : `index()` filtre `a_verifier=1` ; nouvelle méthode `verifier(Vente $vente)` ;
  - `routes/web.php` : `Route::patch('/{vente}/verifier', …@verifier)->name('verifier')` ;
  - `resources/views/ventes/index.blade.php` : chip « À vérifier » dans les filtres existants et `x-ui.badge tone="warning"` « À vérifier » sur les lignes concernées ;
  - `resources/views/ventes/show.blade.php` : encart d'alerte avec la liste des motifs, le numéro provisoire « Hors ligne : HL-0003 », le bouton « Marquer comme vérifiée », et « Vérifiée par {nom} le {d/m/Y H:i} » une fois fait.
- Test : `tests/Feature/VenteVerificationTest.php`

**Règles :** `verifier` est réservé au propriétaire de la boutique de la vente ou au super admin, sinon 403. Elle met `a_verifier = false`, `verifiee_par`, `verifiee_le`, garde les motifs, et redirige vers `ventes.show` avec le message « Vente marquée comme vérifiée. ».

- [ ] **4.1 Tests** : le filtre ne liste que les ventes à vérifier ; la fiche affiche les motifs et le bouton ; le propriétaire peut vérifier ; un employé reçoit 403 ; le propriétaire d'une autre boutique reçoit 403 ou 404.
- [ ] **4.2 ÉCHEC → 4.3 implémenter → 4.4 SUCCÈS.**

### Tâche 5 : application installable (manifeste, icônes, service worker, bouton)

**Fichiers :**
- Créer :
  - `public/manifest.webmanifest` : `name` « TheVie — Gestion de caisse », `short_name` « TheVie », `start_url` `/dashboard`, `scope` `/`, `display` `standalone`, `background_color` `#ffffff`, `theme_color` `#4f46e5`, `lang` `fr` ;
  - `public/icons/icon-192.png`, `icon-512.png`, `icon-maskable-512.png` (logo centré sur fond blanc avec 20 % de marge), `apple-touch-icon.png` (180). Générés une fois depuis `public/images/logos/logo_thevie.png` par un script PHP GD jetable placé dans le dossier temporaire de la session (pas dans le projet) ;
  - `public/sw.js` ;
  - `public/hors-ligne.html` : page statique autonome, avec ses styles en ligne, le texte « Vous êtes hors connexion » / « Cette page n'est pas disponible sans internet. Le point de vente, lui, reste utilisable. » et un lien vers `/ventes/pos/interface` ;
  - `resources/js/pwa.js`.
- Modifier :
  - `resources/views/layouts/tw/partials/head.blade.php` : `<link rel="manifest">`, `<meta name="theme-color" content="#4f46e5">`, `apple-touch-icon`, et `<meta name="utilisateur" content="{{ auth()->id() }}" data-nom="{{ auth()->user()?->name }}">` si connecté ;
  - `resources/js/app.js` : `import './pwa'` ;
  - `resources/views/layouts/tw/partials/topbar.blade.php` : dans le menu utilisateur, avant « Déconnexion », un bouton « Installer l'application » (`x-data`, visible si l'installation est possible) et, sur iOS non installé, l'aide « Sur iPhone : Partager → Sur l'écran d'accueil ».

**Comportement de `public/sw.js` :**
- `install` : lit `/build/manifest.json` et met en cache, dans le cache `thevie-statique-v1`, tous les fichiers `file` et `css` listés, ainsi que `/hors-ligne.html`, `/manifest.webmanifest` et les icônes.
- `fetch` GET même origine :
  - `/build/*` et `/icons/*` : cache d'abord ;
  - `/ventes/pos/interface` : réseau d'abord, la réponse 200 copiée dans `thevie-pages`, et le cache en secours ;
  - autres navigations : réseau, avec `/hors-ligne.html` en secours ;
  - le reste (et toutes les requêtes non-GET) : réseau uniquement.
- `message` `{type:'vider-pages'}` → supprime le cache `thevie-pages`.
- `activate` : supprime les caches `thevie-*` d'une autre version.

**`resources/js/pwa.js`** enregistre `/sw.js` (si `serviceWorker` est disponible). Il expose `window.pwa = { peutInstaller, installer(), estIOS, estInstallee }` à partir de `beforeinstallprompt` et `display-mode: standalone`. Sur `submit` du formulaire de déconnexion, il envoie `{type:'vider-pages'}` au service worker actif.

- [ ] **5.1 Test** `tests/Feature/PwaTest.php` :
  - `/manifest.webmanifest` est un JSON valide avec `short_name` = « TheVie » et `display` = `standalone` ;
  - les 4 icônes existent ;
  - une page connectée contient `rel="manifest"` et `name="theme-color"` ;
  - `public/sw.js` contient `vider-pages` et `/build/manifest.json`.
- [ ] **5.2 ÉCHEC → 5.3 implémenter → 5.4 SUCCÈS**, puis `npm run build` sans erreur.

### Tâche 6 : point de vente hors ligne (file, synchronisation, ticket, bandeau)

**Fichiers :**
- Créer :
  - `resources/js/hors-ligne/file.js` : `idb-keyval` avec `createStore('thevie', 'ventes-en-attente')` ;
  - `resources/js/hors-ligne/synchro.js` ;
  - `resources/views/components/ui/bandeau-hors-ligne.blade.php` ;
  - `resources/views/ventes/partials/ticket-hors-ligne.blade.php`.
- Modifier :
  - `package.json` (`idb-keyval@6.2.1`) ;
  - `resources/js/app.js` (exposer `window.horsLigne`) ;
  - `resources/views/layouts/tw/app.blade.php` (`<x-ui.bandeau-hors-ligne />` au-dessus de `<x-ui.flash />`) ;
  - `resources/views/ventes/pos.blade.php` (gestionnaire `#finaliser-vente`, ligne ~757, et initialisation du stock) ;
  - `resources/views/ventes/facture.blade.php` : extraire son bloc `<style>` dans `resources/views/ventes/partials/ticket-styles.blade.php`, réutilisé par les deux tickets.

**Interfaces produites (`window.horsLigne`) :**
- `ajouter(vente) : Promise<void>` : la clé est `vente.uuid`.
- `lister() : Promise<Vente[]>` : triées par `vendu_le`.
- `retirer(uuid) : Promise<void>`.
- `prochainNumeroProvisoire() : Promise<string>` : `HL-` + compteur sur 4 chiffres, persistant dans le même store sous la clé `__compteur`, exclue de `lister()`.
- `envoyer() : Promise<{envoyees:number, restantes:number, erreur:?string}>` :
  - récupère d'abord `/ventes/hors-ligne/jeton` ;
  - n'envoie que les ventes dont `vendeur_id` est l'utilisateur de la balise `meta[name=utilisateur]` ;
  - envoie une par une, dans l'ordre ;
  - réponse 200 → `retirer` ;
  - réponse 401, 419 ou redirection vers `/login` → arrêt, `erreur = 'session'` ;
  - réponse 403 ou 409 → la vente est gardée avec `vente.erreur = message` ;
  - erreur réseau → arrêt.
- Événement `window` : `hors-ligne:maj`, émis après chaque changement de la file ou de l'état de connexion.
- Envoi automatique : au chargement si en ligne, sur l'événement `online`, et toutes les 30 s tant que la file n'est pas vide.

**Bandeau (Alpine, masqué s'il n'y a rien à dire), textes exacts :**
- hors ligne : « Hors connexion — {N} vente(s) en attente d'envoi » (fond ambre) ;
- en ligne avec une file : « {N} vente(s) en attente d'envoi » et un bouton « Envoyer maintenant » ;
- après un envoi : « {N} vente(s) envoyée(s) » (vert, 5 s) ;
- `erreur = 'session'` : « Reconnectez-vous pour envoyer {N} vente(s) en attente » ;
- ventes d'un autre vendeur : « {N} vente(s) de {nom} en attente — {nom} doit se reconnecter » (le nom est stocké dans chaque vente : `vendeur_nom`) ;
- vente refusée : « {N} vente(s) refusée(s) : {message} ».

**Point de vente :**
- Au clic sur « Encaisser », si `!navigator.onLine` **ou** si l'envoi du formulaire est impossible (test préalable `fetch('/ventes/hors-ligne/jeton')` en échec réseau), passer en mode hors ligne :
  - construire la vente (`uuid` = `crypto.randomUUID()`, `vendu_le` = maintenant en ISO, `vendeur_id` et `vendeur_nom` lus dans la balise meta, lignes = panier avec `prix_unitaire` = prix du panier, paiements, client, remise, notes, et `client_nom` / `boutique` pour le ticket) ;
  - `ajouter`, vider le panier et le `localStorage` du panier ;
  - décrémenter le `data-stock` affiché ;
  - imprimer le ticket.
- Sinon, le comportement en ligne actuel est inchangé.
- Au chargement, soustraire du `data-stock` affiché les quantités des ventes en attente de cet appareil.

**Ticket hors ligne :**
- Un `<template id="ticket-hors-ligne">` rempli en JS (avec `textContent`, jamais `innerHTML` sur des données) puis imprimé via une `iframe` cachée.
- Mêmes informations que `facture.blade.php` (boutique : nom, adresse, téléphone, email ; date ; client ; vendeur ; lignes ; total ; remise ; payé ; reste ; mode).
- Le numéro de facture est remplacé par le numéro provisoire, avec la mention « Vente hors ligne — numéro définitif attribué à la synchronisation ».
- Pas de logo de boutique (l'image peut ne pas être en cache).

- [ ] **6.1 Test** `tests/Feature/PosHorsLigneTest.php` :
  - la page du point de vente contient `id="ticket-hors-ligne"`, la balise `meta name="utilisateur"`, et les données boutique (nom, téléphone) dans le template ;
  - une page connectée contient le composant bandeau (`data-bandeau-hors-ligne`).
- [ ] **6.2 ÉCHEC → 6.3 implémenter → 6.4 SUCCÈS**, `npm run build`, puis la suite complète.

### Tâche 7 : vérification réelle dans Chrome et compte rendu

**Fichiers :** script CDP jetable dans le dossier temporaire de la session (pas dans le projet). Serveur `php artisan serve --port=8765`, Chrome headless `--remote-debugging-port=9333`, compte `proprioA@test.local` / `Test@12345`.

- [ ] **7.1** En ligne : le manifeste est détecté (`Page.getAppManifest` sans erreur), le service worker est actif, et une vente normale fonctionne comme avant.
- [ ] **7.2** `Network.emulateNetworkConditions {offline:true}` : deux ventes au point de vente.
  - Le bandeau affiche « Hors connexion — 2 vente(s) en attente d'envoi ».
  - Les tickets contiennent `HL-0001` et `HL-0002`.
  - Le stock affiché diminue.
- [ ] **7.3** Toujours hors ligne : rechargement complet du point de vente. La page s'ouvre, la file contient toujours 2 ventes, et le stock affiché en tient compte.
- [ ] **7.4** Supprimer le cookie de session, puis repasser en ligne. Le bandeau affiche « Reconnectez-vous… » et la file est intacte. Se reconnecter : « 2 vente(s) envoyée(s) ». En base : 2 ventes avec `numero_provisoire`, `created_at` = heure réelle, aucun doublon.
- [ ] **7.5** Mettre une vente en attente, puis se déconnecter. Le cache `thevie-pages` est vide et la file IndexedDB est intacte.
- [ ] **7.6** Vérifier au point de vente en 375 px : bandeau lisible, pas de défilement horizontal. Captures d'écran relues.
- [ ] **7.7** Suite complète (seulement les 4 échecs connus). Compte rendu en français à l'utilisateur, avec :
  - les fichiers à envoyer sur LWS : `public/build`, `public/sw.js`, `public/manifest.webmanifest`, `public/icons/`, `public/hors-ligne.html` ;
  - la commande `php artisan migrate` ;
  - le rappel HTTPS obligatoire.
