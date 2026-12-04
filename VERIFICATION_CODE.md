# Rapport d'audit et de vérification du code

**Date :** 09/11/2026
**Périmètre :** tout le code applicatif (contrôleurs, middlewares, modèles, services, vues, routes, configuration, commandes, scripts racine).

## 1. Failles corrigées

### Critiques
| Problème | Correction |
|---|---|
| Un employé pouvait changer de boutique via `/boutiques/select/{id}` et lire les données d'une autre boutique | La boutique active est imposée à chaque requête pour tout utilisateur non super admin (`SetTenantContext`) |
| `isAdmin()` est vrai pour les propriétaires : beaucoup de contrôles `isOwner() && !isAdmin()` ne s'appliquaient jamais | Contrôles réécrits avec `isSuperAdmin()` et vérification de la boutique de chaque objet (ventes, factures, paiements, produits, clients, fournisseurs, catégories, dépenses, historique, archives, employés) |
| Les employés passaient le middleware `admin` (gestion des employés, modification des factures) | Middleware `admin` : propriétaire ou super admin uniquement |
| Un propriétaire pouvait prendre l'email du super admin et devenir super admin | Email réservé au niveau du modèle `User` et des formulaires |
| Archives : export de toute la base (avec les mots de passe hachés), accès aux archives des autres boutiques, import pouvant déposer du PHP exécutable | Politique d'accès corrigée, dump limité aux archives globales, contrôle « zip slip », extensions exécutables refusées, import réservé au super admin |
| Envoi de fichiers : SVG et extension fournie par le client (logos, images produits) | SVG refusé, extension déduite du contenu, exécution PHP interdite dans `images/logos` |
| Contrats PDF accessibles publiquement via `/storage` | Nouveaux contrats stockés en privé, téléchargement contrôlé |
| Modification d'une vente : l'identifiant produit venait du formulaire (stock d'une autre boutique modifiable) | Produit lu depuis la ligne de vente, verrouillé et limité à la boutique |
| Les comptes suspendus pouvaient se connecter | Connexion refusée et sessions ouvertes coupées |
| `php artisan test` vidait la base MySQL réelle | Les tests utilisent SQLite en mémoire (`phpunit.xml`) |

### Hautes et moyennes
- **XSS** : notifications (noms de produits), boîtes de confirmation (`onclick`), panier du point de vente, interface admin.
- **Mass assignment** : `$request->all()` remplacé par des champs validés (boutiques, produits, fournisseurs).
- **Ventes concurrentes** : verrouillage du stock (`lockForUpdate`) contre la survente. La remise ne peut plus dépasser le total.
- **Paiements** : verrouillage contre le double paiement. La double confirmation d'un paiement d'abonnement est bloquée.
- **Messages d'erreur** : le détail technique n'est plus affiché aux utilisateurs.
- **Exports Excel** : protection contre l'injection de formules.
- **Limitation de débit** : connexion, inscription et réinitialisation du mot de passe. En-tête HSTS en HTTPS.
- **Scripts racine** (`reset_passwords.php`, `clean_database.php`…) : exécutables uniquement en ligne de commande.
- **Commandes artisan** : plus de mot de passe `password` par défaut ; les commandes de test sont refusées en production.

## 2. Bugs corrigés (exemples)
- **`public/.htaccess`** : il ne contenait pas la règle Laravel. Avec le document root sur `public/`, toutes les pages renvoyaient 404.
- **Routes masquées** : `/notifications/api` et `admin/notifications/delete-all-read` étaient capturées par `/{notification}`.
- **Pages en erreur 500** :
  - la caisse dès qu'une caisse était fermée ;
  - `ventes/create` ;
  - la fiche fournisseur ;
  - les statistiques de dépenses ;
  - le PDF financier.
- **Tickets** : la fonctionnalité était inutilisable pour les propriétaires.
- **Suppression de facture** : elle ne remettait pas le stock.
- **Suppressions en cascade** : supprimer un employé depuis l'admin supprimait la boutique de son employeur.
- **Commandes en console** : le filtre multi-boutique masquait toutes les données (alertes de stock planifiées).
- **Formulaire de thème du profil** : il envoyait une adresse, un téléphone et une description vides.

## 3. Vérifications effectuées
- **Syntaxe** : `php -l` passe sur tous les fichiers PHP.
- **Vues** : `php artisan view:cache` compile toutes les vues.
- **Routes** : `php artisan route:list` charge les 201 routes.
- **Migrations** : toutes s'appliquent sur une base MySQL vide.
- **Tests automatisés** : 24/28 passent. Les 4 échecs existaient avant l'audit : 3 tests attendent une redirection vers `/profile` alors que l'application redirige vers le tableau de bord, et 1 test utilise du SQL propre à MySQL que SQLite ne comprend pas.
- **Recette HTTP** sur une base locale (2 boutiques ; super admin, propriétaires et employés) :
  - plus de 100 pages et exports (PDF et Excel) testés pour chaque profil, sans aucune erreur 500 ;
  - tous les accès à une autre boutique sont refusés (403/404) ;
  - les employés n'ont plus accès à la gestion des employés, à la création de produits ni à la suppression de ventes ;
  - le stock est décrémenté à la vente, restauré à la suppression, et inchangé en cas de stock insuffisant ;
  - les paiements partiels, le solde, et le refus d'un paiement au-delà du solde fonctionnent ;
  - aucun nom de produit piégé (`<img onerror>`) n'est rendu non échappé ;
  - un compte suspendu est déconnecté et ne peut plus se connecter.

## 4. Actions manuelles avant la mise en production
- [ ] `.env` de production : `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` (en HTTPS).
- [ ] Déplacer les anciens contrats de `storage/app/public/contrats` vers `storage/app/contrats`.
- [ ] Ne jamais lancer `php artisan db:seed` en production : `UserSeeder` contient des mots de passe connus.
- [ ] Ne pas déployer les fichiers `LISTE_UTILISATEURS_*.txt` : ils contiennent des données personnelles.
- [ ] Vérifier que le compte `thevie06@gmail.com` existe en production, avec le rôle `admin` ou `super_admin`. C'est le seul reconnu comme super admin.

## 5. Décisions métier en suspens
1. **Permissions des employés pour les ventes et la caisse** : elles ne sont pas encore vérifiées côté serveur. Les autres modules le sont.
2. **Statut de paiement modifié à la main** : « partiel » sans paiement enregistré fixe le montant payé à la moitié du total, et « complet » ne crée aucun paiement.
3. **Mot de passe propriétaire généré** à la création d'une boutique sans mot de passe : il n'est communiqué nulle part.
4. **Clients créés depuis l'admin** : ils ont le rôle `admin` et n'apparaissent pas dans la liste des utilisateurs.
5. **Inscription publique `/register`** : elle est ouverte, mais le compte créé n'a accès à rien.
6. **Import d'archive** : il remplace toute la base. N'importer que des archives de confiance.
7. **Chiffrement des archives** : l'option est proposée dans l'interface mais n'est pas implémentée.
