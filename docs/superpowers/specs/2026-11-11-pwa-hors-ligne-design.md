# TheVie — Application installable (PWA) et ventes hors connexion

Date : 2026-11-11 · Statut : à valider par l'utilisateur

## Intention

Les logiciels de caisse du marché s'installent comme une application et continuent d'encaisser quand internet coupe. TheVie doit faire de même :

1. **S'installer** sur téléphone, tablette ou ordinateur depuis le site, avec sa propre icône, et s'ouvrir en plein écran, sans barre d'adresse.
2. **Continuer à vendre et à imprimer le ticket** pendant une coupure d'internet, puis envoyer automatiquement les ventes au serveur au retour de la connexion.

Ce qui compte pour l'utilisateur : qu'un client ne reparte jamais sans être encaissé ni sans ticket à cause d'une coupure, et que les comptes restent justes ensuite.

## Objectifs

### A. Installation (PWA)
- Fichier manifeste : nom « TheVie », icônes tirées de `public/images/logos/logo_thevie.png` (192, 512 et une version « maskable »), couleur indigo de l'app, affichage `standalone`, page de démarrage = tableau de bord. Une icône Apple (`apple-touch-icon`) est aussi prévue.
- Service worker enregistré sur toutes les pages connectées.
- Bouton « Installer l'application » discret dans le menu utilisateur, visible seulement quand le navigateur le permet (`beforeinstallprompt`) et que l'app n'est pas déjà installée.
- Sur iPhone/iPad, où cet événement n'existe pas : un encart expliquant « Partager → Sur l'écran d'accueil ».
- *Décision de Claude :* pas de publication sur le Play Store ni l'App Store.

### B. Ventes hors connexion (point de vente uniquement)
Pendant une coupure :
- **Le point de vente reste utilisable**, avec les produits, prix, codes-barres et clients du dernier chargement en ligne. La recherche, les catégories et le scan à la douchette fonctionnent.
- Le caissier encaisse normalement : remise, client, plusieurs modes de paiement, paiement partiel, notes.
- **Le ticket s'imprime immédiatement**, généré sur l'appareil, avec la même présentation que le ticket actuel (`ventes/facture.blade.php`). *Décision de Claude :* il porte un numéro provisoire (`HL-` suivi d'un compteur propre à l'appareil, par exemple `HL-0003`) et la mention « Vente hors ligne ».
- Un bandeau orange s'affiche : « Hors connexion — N vente(s) en attente d'envoi ».
- Les autres écrans affichent une page « Indisponible hors connexion » avec un lien vers le point de vente.
- Le stock affiché au point de vente diminue localement à chaque vente hors ligne, pour ne pas revendre ce que cet appareil a déjà vendu.

Au retour d'internet :
- Les ventes en attente sont envoyées automatiquement, dans l'ordre, sans action du caissier. Il y a aussi un bouton « Envoyer maintenant » dans le bandeau.
- Chaque vente est enregistrée avec **son heure réelle**, **le prix pratiqué au moment de la vente** et le vendeur. Le stock est décrémenté avec un mouvement de stock « Vente #… (hors ligne) ».
- Le bandeau confirme « N vente(s) envoyée(s) ». La vente reçoit son numéro définitif, et la correspondance avec le numéro provisoire est conservée et visible dans le détail de la vente.

### C. Conflit de stock (décidé par l'utilisateur)
Deux caisses vendent pendant la coupure plus d'unités qu'il n'y en avait en stock :
- **La vente faite en premier (heure réelle) est prioritaire**, quel que soit l'ordre d'arrivée au serveur.
- La ou les ventes suivantes **sont enregistrées quand même** : l'article est parti et l'argent est en caisse. Le stock peut donc devenir négatif.
- Le propriétaire reçoit une notification, par exemple : « Vente HL-0003 de Moussa : stock insuffisant pour Pagne Wax, à vérifier ». La vente porte un indicateur visible « Stock à vérifier » dans l'historique. Il régularise lui-même : recompte, entrée de stock ou annulation.
- La notification désigne la vente la plus tardive en heure réelle, même si elle est arrivée au serveur avant l'autre.

### D. Ventes « à vérifier » (décisions de Claude après relecture, même principe que C : on enregistre, on signale, le propriétaire régularise)
Une vente hors ligne n'est **jamais refusée** pour une raison métier. Elle est enregistrée et marquée « à vérifier », avec un motif, une notification au **propriétaire de la boutique** (pas au super admin), et un indicateur dans l'historique et sur le détail de la vente. Les motifs :
- **Stock insuffisant** : après application de la vente, le stock du produit est négatif. La vente marquée est la plus tardive en heure réelle parmi les ventes hors ligne de ce produit. Si elle était déjà enregistrée, le marquage est déplacé vers elle. Règle volontairement simple : on ne reconstitue pas l'historique du stock, on compare les heures réelles des ventes hors ligne de ce produit envoyées sur les 7 derniers jours.
- **Prix différent** du prix actuel du produit.
- **Produit ou client désactivé** pendant la coupure. La vente est enregistrée normalement. Un produit supprimé entre-temps (seul un produit jamais vendu peut l'être) : l'article est inscrit dans les notes de la vente (nom, quantité, prix), compté dans le total, sans ligne de détail ni stock touché.
- **Caisse du jour déjà fermée** : la vente compte au jour réel de la vente (`created_at` = heure réelle). Si la caisse de ce jour est déjà fermée, l'écart de clôture est signalé dans le motif. La clôture enregistrée n'est pas modifiée.
- **Vente de plus de 7 jours** : enregistrée et marquée, sans limite de refus.

Ne sont **pas** enregistrées (sécurité) : une vente d'une autre boutique que celle du vendeur, ou envoyée par un autre utilisateur que son vendeur. Elles restent sur l'appareil avec un message d'erreur clair. Un abonnement expiré ou un compte désactivé empêchent déjà de se connecter : la file reste sur l'appareil, et elle part dès qu'une connexion est de nouveau possible. La route d'envoi est donc soumise aux mêmes contrôles d'accès que les ventes aujourd'hui.

**Effacer l'indicateur (décidé par l'utilisateur)** : sur le détail d'une vente « à vérifier », le propriétaire dispose d'un bouton « Marquer comme vérifiée ». Il efface l'indicateur et garde la trace de qui l'a fait et quand. L'historique des ventes propose un filtre « À vérifier ».

## Hors périmètre (non-objectifs)
- Hors connexion : créer ou modifier des produits, des clients ou des dépenses, ouvrir ou fermer la caisse, consulter l'historique, les rapports ou le stock.
- Se connecter pour la première fois sur un appareil sans internet : il faut s'être connecté au moins une fois en ligne sur cet appareil.
- Notifications push et synchronisation en arrière-plan quand l'application est fermée.
- Applications natives publiées sur les stores.

## Anti-objectifs (échec même si « ça marche »)
- **Une vente perdue** : une vente encaissée hors ligne qui n'arrive jamais au serveur, par exemple après une fermeture de l'onglet, un redémarrage, une session expirée ou une erreur serveur.
- **Une vente en double** : une même vente enregistrée deux fois, par exemple parce que la connexion a coupé pendant l'envoi.
- Une vente hors ligne refusée par le serveur pour « stock insuffisant ».
- Un caissier qui ne comprend pas s'il est en ligne ou non, ou si ses ventes sont parties.
- Des données d'une boutique visibles ou envoyées dans une autre boutique.
- Un utilisateur qui voit des données en cache après s'être déconnecté (appareil partagé).

## Contraintes
- Laravel 9 / Blade / Alpine / Tailwind / Vite 4. Hébergement LWS mutualisé, sans Node côté serveur : on compile en local et on envoie `public/build`. Le service worker doit être un fichier servi depuis la racine du site (portée `/`).
- **HTTPS obligatoire** pour qu'une PWA s'installe et que le service worker fonctionne. Le site en production doit être en HTTPS (certificat gratuit chez LWS). En local, `127.0.0.1` est accepté par les navigateurs.
- Session Laravel de 120 minutes (`SESSION_LIFETIME`) : une coupure plus longue peut faire expirer la session. Les ventes en attente doivent alors **rester sur l'appareil** jusqu'à la reconnexion de l'utilisateur, puis partir.
- Multi-boutique : une vente hors ligne n'est acceptée que pour la boutique de l'utilisateur, avec les mêmes contrôles qu'aujourd'hui (produits et client de la boutique, permissions `ventes.create`).
- *Décision de Claude :* une vente en attente appartient au vendeur qui l'a faite. Elle n'est envoyée que lorsque ce même utilisateur est connecté sur l'appareil, car le serveur ne fait pas confiance à un vendeur annoncé par le navigateur. Si un autre utilisateur se connecte, le bandeau indique « N vente(s) de Moussa en attente — Moussa doit se reconnecter ».
- Conventions du projet : composants `x-ui.*`, textes en français, icônes Lucide déclarées dans `resources/js/icons.js`, TDD (SQLite en mémoire), vérification dans Chrome à 1440 px et 375 px, aucun ajout de fonction métier au-delà de ce document.

## Ce que l'utilisateur a décidé
- Installation de l'application et fonctionnement hors connexion : les deux.
- Hors connexion, le caissier peut **faire une vente et imprimer le ticket**. Rien d'autre.
- Conflit de stock : la première vente en heure réelle est prioritaire, la suivante est enregistrée quand même avec un stock négatif, et le propriétaire est notifié pour régulariser.
- Bouton « Marquer comme vérifiée » pour effacer l'indicateur « à vérifier ».

## Décisions laissées au constructeur (avec la piste de Claude)
- **Stockage local** : IndexedDB pour la file des ventes, et le catalogue du point de vente (produits, clients) mis en cache à chaque ouverture en ligne du point de vente.
- **Anti-doublon** : chaque vente hors ligne reçoit un identifiant unique (UUID) créé sur l'appareil. Le serveur l'enregistre avec une contrainte d'unicité. Un renvoi renvoie la vente existante au lieu d'en créer une autre.
- **Point d'envoi** : une route dédiée en JSON (par exemple `POST /ventes/hors-ligne`), qui réutilise la logique de `VenteController::store` sans le refus pour stock insuffisant, et qui accepte l'heure réelle (bornée : pas dans le futur, pas plus de 7 jours en arrière).
- **Numéro définitif** : attribué selon la date réelle de la vente (format actuel `V-AAAAMMJJ-NNNN`).
- **Détection de la connexion** : `navigator.onLine` et les événements `online`/`offline`, plus un échec d'appel réseau. On ne se fie pas uniquement à `navigator.onLine`.
- **Cache du service worker** : les fichiers compilés (`public/build`), les polices, les icônes et la page du point de vente sont mis en cache. Les autres pages passent par le réseau, avec une page de repli « hors connexion ».- **Jeton CSRF** expiré au moment de l'envoi : récupérer un jeton frais avant d'envoyer la file.
- **Prix** : il n'existe pas d'historique des prix. Le serveur enregistre donc le prix envoyé par l'appareil (celui du catalogue en cache). S'il diffère du prix actuel du produit, la vente passe en « à vérifier » avec une notification au propriétaire, comme pour le stock.
- **Déconnexion** : à la déconnexion, le catalogue en cache (produits, clients) est effacé. La file des ventes en attente n'est jamais effacée tant qu'elle n'est pas envoyée. Elle ne contient que ce qu'il faut pour l'envoi, et elle est affichée au prochain utilisateur comme indiqué ci-dessus.
