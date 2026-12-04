# Mettre à jour l'application TheVie sur LWS

Procédure à suivre à chaque fois que vous avez modifié l'application sur votre PC et que vous voulez mettre la nouvelle version en ligne sur **thevie.gestion-caisse.com**.

Elle se fait en **2 parties** :

1. **Sur votre PC** : envoyer les modifications sur GitHub.
2. **Sur le serveur LWS** : récupérer les modifications depuis GitHub.

Temps total : environ 5 minutes.

---

## Partie 1 : sur votre PC

Ouvrez le terminal de VS Code (menu **Terminal → Nouveau terminal**). Il doit afficher :

```
PS C:\Users\WMC\Desktop\CLE SANDISK\APP GESTIONCAISSE THEVIE>
```

Tapez ces commandes **une par une** (appuyez sur Entrée après chaque ligne) :

```powershell
npm run build
git add .
git commit -m "description de la modification"
git push
```

| Commande | Ce qu'elle fait |
|---|---|
| `npm run build` | Prépare le style des pages (couleurs, mise en page). |
| `git add .` | Sélectionne tous les fichiers modifiés. |
| `git commit -m "..."` | Enregistre la version. Remplacez le texte entre guillemets par ce que vous avez changé, par exemple `"Ajout du rapport mensuel"`. |
| `git push` | Envoie la version sur GitHub. |

**Résultat attendu** après `git push` : une ligne du type `main -> main`.

> Si `git commit` répond `nothing to commit, working tree clean`, ce n'est pas une erreur : rien n'a changé depuis le dernier envoi.

---

## Partie 2 : sur le serveur LWS

### Étape 1 : sauvegarder la base de données

À faire **avant chaque mise à jour**, au cas où quelque chose se passerait mal.

1. Connectez-vous à cPanel.
2. Ouvrez **phpMyAdmin**.
3. Cliquez sur votre base de données à gauche.
4. Onglet **Exporter**, puis bouton **Exécuter**.
5. Gardez le fichier téléchargé sur votre PC.

### Étape 2 : ouvrir le terminal

Dans cPanel, cherchez **Terminal** et ouvrez-le.

### Étape 3 : lancer la mise à jour

Collez ces commandes **une par une** :

```bash
cd ~/public_html/thevie
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan up
```

| Commande | Ce qu'elle fait |
|---|---|
| `cd ~/public_html/thevie` | Va dans le dossier de l'application. |
| `php artisan down` | Met le site en maintenance. Les clients voient une page « en maintenance ». |
| `git pull` | Télécharge la nouvelle version depuis GitHub. |
| `composer install ...` | Installe les librairies PHP nécessaires. |
| `php artisan migrate --force` | Met à jour la base de données si besoin. |
| `php artisan optimize:clear` | Vide les anciens caches. |
| `php artisan config:cache` / `route:cache` / `view:cache` | Recrée les caches pour que le site soit rapide. |
| `php artisan up` | Remet le site en ligne. |

> **Important :** si une commande affiche une erreur, arrêtez-vous et ne passez pas à la suivante. Lancez d'abord `php artisan up` pour remettre le site en ligne, puis faites une capture de l'erreur.

### Étape 4 : vérifier

1. Ouvrez **thevie.gestion-caisse.com**.
2. Appuyez sur **Ctrl + F5** pour recharger sans le cache du navigateur.
3. Vérifiez que votre modification apparaît.
4. Connectez-vous et testez une vente rapide.

---

## En cas de problème

| Problème | Solution |
|---|---|
| Le site affiche « Service Unavailable » ou « en maintenance » | La commande `php artisan up` n'a pas été lancée. Lancez-la. |
| Erreur 500 | Lancez `php artisan optimize:clear`, puis regardez le fichier `storage/logs/laravel.log` (dans le gestionnaire de fichiers cPanel) et envoyez la fin du fichier. |
| Le site affiche toujours l'ancienne version | Rechargez avec **Ctrl + F5**. Puis vérifiez que `git pull` n'a pas affiché d'erreur. |
| « Vite manifest not found » | Vous avez oublié `npm run build` sur votre PC. Refaites la partie 1, puis `git pull` sur le serveur. |
| `git pull` affiche `Your local changes ... would be overwritten` | Un fichier a été modifié directement sur le serveur. Lancez `git checkout -- .` puis à nouveau `git pull`. **Attention :** cette commande efface les modifications faites directement sur le serveur ; ne modifiez jamais le code dans cPanel. |
| `fatal: not a git repository` | Vous n'êtes pas dans le bon dossier. Lancez `cd ~/public_html/thevie` puis recommencez. |
| La base de données est abîmée après `migrate` | Dans phpMyAdmin, onglet **Importer**, choisissez la sauvegarde de l'étape 1. |

---

## Règles à retenir

- **Ne jamais modifier le code directement sur le serveur.** Toujours modifier sur le PC, puis suivre cette procédure.
- **Ne jamais envoyer le fichier `.env`** de votre PC sur le serveur. Celui du serveur contient les accès à la base de données en ligne.
- **Toujours sauvegarder la base de données** avant la mise à jour.
- **Faire les mises à jour aux heures creuses** (le soir ou tôt le matin), quand personne n'encaisse.
