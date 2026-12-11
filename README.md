# Tsena — supérette en ligne

Tsena est une application web de vente et de gestion pour une supérette. Les visiteurs peuvent parcourir le catalogue et remplir un panier; les clients peuvent commander et suivre leurs commandes; le personnel gère les produits, les catégories et les commandes selon son rôle.

## Prérequis

Installez les outils suivants :

- PHP 8.0 ou supérieur, avec les extensions `pdo_sqlite`, `fileinfo` et `mbstring`
- [Composer](https://getcomposer.org/)
- Git

Vérifiez PHP et ses extensions dans PowerShell :

```powershell
php -v
php -m
```

Si une extension requise est absente, activez-la dans le `php.ini` utilisé par PHP (par exemple `extension=pdo_sqlite`, `extension=fileinfo` et `extension=mbstring`), puis rouvrez le terminal. `composer install` signale également les extensions manquantes.

## Installation sur une nouvelle machine

Dans PowerShell, clonez le dépôt puis entrez dans le dossier du projet :

```powershell
git clone https://github.com/funaki302/Tsena.git
Set-Location Tsena
```

Installez les dépendances PHP :

```powershell
composer install
```

Créez la configuration locale à partir du modèle si elle n'existe pas déjà :

```powershell
if (-not (Test-Path 'app/config/config.php')) {
    Copy-Item 'app/config/config_sample.php' 'app/config/config.php'
}
```

Créez la base de données SQLite avec son jeu de démonstration :

```powershell
php DATA-BASE/init.php
```

Ce script crée `DATA-BASE/supermarche.sqlite` à partir de `schema.sql` et `seed.sql`. **Il supprime et recrée la base si elle existe déjà : les données locales ajoutées seront perdues.** Pour ajouter les 5 000 produits de test, utilisez `php DATA-BASE/init.php --masse` à la place.

## Lancer l'application

Depuis la racine du projet, démarrez le serveur de développement :

```powershell
composer start
```

Ouvrez ensuite [http://localhost:8000](http://localhost:8000). Pour arrêter le serveur, revenez dans le terminal et appuyez sur `Ctrl+C`.

Si le port 8000 est déjà utilisé, lancez directement PHP sur un autre port :

```powershell
php -S localhost:8010 -t public
```

Puis ouvrez [http://localhost:8010](http://localhost:8010). Si vous utilisez un port différent, mettez aussi à jour `url_site` dans `app/config/config.php` pour les liens écrits dans les e-mails simulés (voir « Envoi des e-mails (simulé) »).

## Comptes de démonstration

Ces comptes sont créés par `DATA-BASE/seed.sql` :

| Rôle | Adresse e-mail | Mot de passe |
|---|---|---|
| Administrateur | `admin@supermarche.test` | `Admin123!` |
| Gestionnaire | `gestion@supermarche.test` | `Gestion123!` |
| Client | `client1@supermarche.test` | `Client123!` |

Les autres comptes clients de démonstration utilisent le mot de passe `Client123!`. Ce sont des identifiants de développement uniquement : ne les réutilisez pas en production.

`client4@supermarche.test` a une adresse e-mail **non vérifiée**. Il sert à tester le blocage de la validation de commande et l'envoi du lien de vérification.

## Envoi des e-mails (simulé)

Le projet n'utilise pas de serveur d'envoi (SMTP). Les e-mails sont **simulés** : chaque message est écrit dans le fichier `app/log/mails.log`, avec la date, le destinataire, le sujet et le texte. Cela concerne la vérification de l'adresse, le mot de passe oublié, le changement d'adresse et la création d'un compte gestionnaire.

Pour lire les e-mails envoyés pendant une démonstration, ouvrez `app/log/mails.log`. Le fichier est recréé à chaque envoi s'il a été supprimé.

Deux réglages de `app/config/config.php` (copie de `config_sample.php`) concernent ces e-mails :

| Réglage | Rôle |
|---|---|
| `url_site` | Début des liens écrits dans les e-mails, par exemple `http://localhost:8000`. Les liens ne sont jamais construits à partir de l'en-tête `Host` de la requête. Changez cette valeur si le site tourne sur un autre port. |
| `afficher_liens_mail` | `true` en développement : un message « [Développement] » avec un bouton **Ouvrir le lien** apparaît à l'écran après l'envoi. |

Le bouton **Ouvrir le lien** est **seulement une aide pour la simulation**. Il évite d'aller chercher le lien dans `mails.log` pendant les tests et la démonstration. Il ouvre la page du lien sur le site en cours, quel que soit le port. Ce n'est pas une fonctionnalité de l'application : un vrai utilisateur reçoit le lien uniquement par e-mail. Ce bouton apparaît seulement pour un compte qui existe, donc il révèle si une adresse a un compte. C'est pourquoi `afficher_liens_mail` doit valoir **`false` en production**, et pourquoi le test « même message pour une adresse inconnue » se fait avec ce réglage à `false`.

Les demandes « mot de passe oublié » sont limitées à 3 par compte et par heure (`reset_mdp_max`, `reset_mdp_fenetre_min`). Au-delà, aucun lien n'est créé et le message affiché reste le même.

## Fonctions non terminées

| Fonction | État |
|---|---|
| Choix de la langue | La langue choisie est enregistrée dans le profil, mais le site reste en français. La traduction n'a pas été faite. |
| Saisir une commande par téléphone (bouton « Saisir une commande » sur la fiche d'un client) | Pas faite : le bouton mène à une page qui n'existe pas encore. Les commandes se passent seulement depuis la boutique. |
| Prévenir les gestionnaires à chaque nouvelle commande | Pas faite : la notification est prête dans le code, mais elle n'est pas encore envoyée quand une commande est passée. |
| Espace gestion sur téléphone | Utilisable, mais le menu prend tout le premier écran : il faut descendre pour voir la page. L'espace gestion est surtout prévu pour l'ordinateur. |
| Perte de connexion | Faite pour le cas courant : rien n'est envoyé si le serveur ne répond pas. Si le réseau coupe pendant l'envoi lui-même, le navigateur affiche sa propre page d'erreur. Pour les commandes, un numéro unique empêche quand même le doublon. |

## Réinitialiser la base de démonstration

Pour repartir du jeu de données initial, depuis la racine :

```powershell
php DATA-BASE/init.php
```

Cette opération efface les données enregistrées dans la base locale avant de la recréer.

## Tests automatiques

Un script teste les parcours importants : connexion, droits sur les pages, mot de passe oublié, changements de statut des commandes, commande bloquée sans e-mail vérifié, page 404. Depuis la racine (avec Git Bash) :

```bash
bash tests/parcours.sh
```

Il lance lui-même un serveur sur le port 8765 et affiche `[OK]` ou `[ÉCHEC]` pour chaque test. **Il recrée la base de démonstration au début et à la fin** : les données ajoutées à la main seront perdues.

## Structure utile

- `app/config/` : configuration locale, services et routes
- `app/controllers/` : traitement des requêtes
- `app/models/` : accès aux données
- `app/views/` : pages HTML
- `DATA-BASE/schema.sql` et `DATA-BASE/seed.sql` : schéma et données de démonstration
- `design/` : maquettes de référence
- `tests/` : script de tests automatiques
- `docs/` : note de recherche
- `public/` : point d'entrée HTTP, feuilles de style, scripts et fichiers publics

## Règles de travail du binôme

- Créer une branche par fonctionnalité, par exemple `feat/catalogue`, `feat/panier` ou `feat/commandes`.
- Ne jamais pousser directement sur `master` : faire relire les changements par l'autre membre avant la fusion.
- Rédiger les messages de commit en français, à l'impératif, par exemple `Ajoute la pagination du catalogue`.
- Faire `git pull` avant chaque séance et `git push` à la fin de chaque séance.
