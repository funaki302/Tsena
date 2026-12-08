# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | funaki302 |
| ETU 1 (numéro étudiant du membre 1) | ETU004169 |
| Membre 2 (nom, prénom) | RAKOTOMALALA Sanorana Coralie Christnah |
| ETU 2 (numéro étudiant du membre 2) | ETU004250 |
| Contexte choisi (gargote, papeterie, autre) | Supérette |
| Nom du projet | Tsena |
| Adresse du dépôt Git | https://github.com/funaki302/Tsena.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 07/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 07/12/2026 |
| 6 | Première entité de bout en bout (clients) | Terminé | 08/12/2026 |
| 7 | Authentification et rôles | Terminé | 08/12/2026 |
| 8 | Maquettes et retours visuels | Terminé | 08/12/2026 |
| 9 | Jalon de fin de séance | En cours | — |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** ETU004169 prend le socle technique, l'authentification, les comptes, les clients et le tableau de bord. ETU004250 prend le design, la navigation, le catalogue, le panier et les commandes.

**Difficultés rencontrées :** Le `config.php` local était encore le modèle Flight ; il a été remplacé par `config_sample.php`. Connexion avec base sqlite, quelque erreurs de configuration.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.3.32)
- [x] Composer installé (version : 2.10.3)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** La base SQLite n'existait pas encore ; elle a été créée avec `php DATA-BASE/init.php`.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : squelette FlightPHP structuré
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur appelle `public/index.php`, qui charge `app/config/bootstrap.php` ; celui-ci charge la configuration, les services et les routes.
Flight exécute la route correspondante avec ses middlewares, puis le contrôleur traite la requête et appelle les modèles si nécessaire.
Le contrôleur rend une vue dans le layout ; Flight renvoie la réponse HTML au navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Matrice d'autorisation** — ✓ autorisé ; — non prévu pour ce rôle :

| Action | Visiteur | Utilisateur (client en ligne) | Gestionnaire | Administrateur |
|---|:---:|:---:|:---:|:---:|
| Parcourir, rechercher et filtrer le catalogue | ✓ | ✓ | ✓ | ✓ |
| Remplir un panier | ✓ | ✓ | — | — |
| Créer un compte et se connecter | ✓ | ✓ | — | — |
| Passer une commande en ligne | — | ✓ | — | — |
| Consulter ses propres commandes | — | ✓ | — | — |
| Annuler ses propres commandes en attente | — | ✓ | — | — |
| Consulter et modifier son profil | — | ✓ | ✓ | ✓ |
| Gérer les catégories, produits et stocks | — | — | ✓ | ✓ |
| Gérer les fiches clients | — | — | ✓ | ✓ |
| Gérer toutes les commandes et saisir une commande téléphonique | — | — | ✓ | ✓ |
| Consulter le tableau de bord | — | — | ✓ | ✓ |
| Gérer les comptes et les rôles | — | — | — | ✓ |
| Consulter et gérer la corbeille | — | — | — | ✓ |
| Consulter le journal des actions | — | — | — | ✓ |


**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| **Comment stocker un mot de passe en sécurité ?** | Un mot de passe ne doit être ni conservé en clair ni chiffré de façon réversible : on stocke son hachage avec une fonction dédiée, puis on le vérifie avec son équivalent de vérification. Le projet utilise `password_hash()` et `password_verify()`. | `password_hash` |
| **Session ou jeton : quelle différence ?** | Une session conserve l’état côté serveur et transmet au navigateur un identifiant de session protégé par cookie. Un jeton est une preuve présentée par le client; il peut être opaque ou autoporteur comme un JWT, donc « jeton » ne signifie pas toujours *stateless*. | OWASP |
| **Authentification et autorisation : quelle différence ?** | L'authentification vérifie l'identité d'une personne. L'autorisation décide ensuite quelles actions et données lui sont accessibles selon son rôle et ses droits. | … |
| **Où vérifier les droits ?** | Les droits doivent être contrôlés côté serveur à chaque requête, car masquer un bouton ne protège pas la route. Le rôle et la propriété des données sont vérifiés côté serveur, et non acceptés depuis un champ modifiable par le client. | OWASP — Authorization Cheat Sheet |
| **Que désigne une route ?** | Une route associe une méthode HTTP et un motif d'URL à une action, par exemple un contrôleur Flight. Le routeur sélectionne l'action correspondant à la requête reçue. | Flight PHP — Routing |
| **Comment traiter une adresse inexistante ?** | Une URL sans ressource correspondante doit renvoyer `404 Not Found` et une page claire avec une action de retour. La réponse ne doit pas exposer de détails internes. | Flight PHP — Routing |
| **Pagination côté client ou côté serveur ?** | La pagination serveur ne charge que la tranche demandée avec `LIMIT` et `OFFSET`, ce qui évite de transférer toutes les lignes au navigateur. Elle convient aux listes volumineuses du projet. | SQLite — SELECT et LIMIT |
| **Comment trier et filtrer sans tout charger ?** | La base applique les filtres (`WHERE`) et le tri (`ORDER BY`) avant la pagination. Les valeurs sont liées par paramètres et les colonnes de tri proviennent d'une liste blanche. | … |
| **En quoi consiste le problème $N+1$ ?** | Le problème survient quand une requête charge une liste, puis qu'une requête supplémentaire est exécutée pour chaque ligne afin d'obtenir ses données liées. Un `JOIN` ou une agrégation groupée réduit ces appels et évite les requêtes dans une boucle. | … |
| **Comment réagir à un identifiant inexistant ?** | Le contrôleur vérifie que l'identifiant désigne une ressource existante et accessible; sinon, il renvoie une 404 avec une page utile. Une ressource appartenant à un autre client ne révèle pas son existence. | 404 Not Found |
| **Où valider les données ?** | Les contrôles HTML améliorent la saisie, mais ne sont pas une barrière de sécurité. Le serveur valide et normalise chaque valeur avant toute opération métier ou écriture en base. | … |
| **Comment éviter le double envoi ?** | L'interface désactive le bouton après le premier envoi et le serveur redirige après un POST réussi. Pour les opérations sensibles, un jeton idempotent et une contrainte `UNIQUE` empêchent la création en double; CSRF protège contre les requêtes intersites, mais ne remplace pas l'idempotence. | … |
| **Suppression logique ou définitive ?** | La suppression logique marque une ligne avec `deleted_at` et permet de la restaurer sans rompre l'historique. La suppression définitive efface la ligne et n'est permise que lorsque les dépendances métier l'autorisent. | SQLite — DELETE |
| **Que devient une donnée liée ?** | Les clés étrangères protègent les relations : `ON DELETE RESTRICT` bloque la suppression d'une donnée encore référencée, tandis que `SET NULL` convient à une référence facultative. Le choix dépend de la conservation nécessaire de l'historique. | SQLite — Foreign Key Support |
| **Quels indicateurs pour ce métier ?** | Les indicateurs utiles sont le chiffre d'affaires sur une période, les commandes à traiter et les produits en rupture ou sous le seuil d'alerte. Ils répondent aux besoins de suivi commercial et de réapprovisionnement d'une supérette. | Cahier des charges — fonctionnalités attendues |
| **Quel graphique pour quelle donnée ?** | Une courbe ou des barres conviennent à l'évolution du chiffre d'affaires dans le temps; des barres horizontales facilitent la comparaison des produits ou catégories. Un graphique circulaire devient difficile à comparer lorsque les catégories sont nombreuses ou proches. | … |
| **Quelles modifications demandent une vérification supplémentaire ?** | Le changement de mot de passe ou d'adresse e-mail doit demander une réauthentification, par exemple le mot de passe actuel. Cette mesure limite les changements sensibles après le vol d'une session. | … |
| **Quels états prévoir pour chaque écran ?** | Chaque écran doit prévoir l'état normal, l'état vide avec une action utile, le chargement et l'erreur. Le texte et la sémantique accessible accompagnent la couleur pour rendre les retours compréhensibles. | … |
| **Comment présenter une erreur sans détail technique ?** | L'interface affiche un message compréhensible et une marche à suivre, sans exception ni trace technique. Les détails utiles au diagnostic restent dans les journaux côté serveur. | OWASP |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [En cours] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Le schéma sépare les comptes `users` des fiches `customers` (un client peut ne pas avoir de compte), puis relie catégories, produits, commandes et lignes de commande. Les lignes conservent le libellé et le prix au moment de la commande; des tables complètent le modèle pour les statuts, jetons, notifications, tentatives de connexion et journaux. Les clés étrangères, contraintes `CHECK`/`UNIQUE`, suppressions logiques et montants entiers en Ariary protègent l'intégrité des données.

**Difficultés rencontrées :** La base locale n'existait pas au démarrage; elle a été créée avec `DATA-BASE/init.php`. Le diagramme entité-association reste à produire et à ajouter au dépôt.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 08/12/2026 | ETU 1 |
| Pagination | [x] | 08/12/2026 | ETU 1 |
| Détail | [x] | 08/12/2026 | ETU 1 |
| Page 404 pour un identifiant inexistant | [x] | 08/12/2026 | ETU 1 |
| Formulaire de création avec validation côté serveur | [x] | 08/12/2026 | ETU 1 |
| Modification | [x] | 08/12/2026 | ETU 1 |
| Suppression avec confirmation | [x] | 08/12/2026 | ETU 1 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le SQL est regroupé dans `CustomerModel`, tandis que `CustomerController` valide les entrées, orchestre les opérations et renvoie une 404 pour une fiche absente. La pagination et les filtres sont exécutés en base; les formulaires utilisent CSRF, la suppression est logique et les erreurs de relation sont présentées clairement.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 08/12/2026 | ETU 1 |
| Connexion avec mot de passe haché | [x] | 08/12/2026 | ETU 1 |
| Déconnexion | [x] | 08/12/2026 | ETU 1 |
| Protection des pages selon le rôle | [x] | 08/12/2026 | ETU 1 |
| Contrôle des droits sur chaque route | [x] | 08/12/2026 | ETU 1 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Une requête avec un rôle client vers `/gestion` est refusée en 403. L'accès d'un client à la commande d'un autre renvoie 404; les POST sans jeton CSRF valide sont également rejetés.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** La charte utilise le rouge `#C93A3A`, des tons neutres, Inter pour les titres et Poppins pour le texte. Les maquettes définissent des cartes et tableaux responsives, des espacements cohérents, un focus clavier visible et des états explicites pour les composants.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit :** `9748ad810e00fda4b498739a5ed47502efb610c4` (HEAD local; des modifications après ce commit restent à valider et pousser).

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | Environ 35 min | Lecture des consignes dans le pdf et les .md | Adaptaer le projet aux conditions imposer par le cahier de charges | Reorganisation du projet toout entier |
| 07–08/12/2026 | Environ 4 h 10 | Phase 1 a Phase 10 environ (dans Todo.md) | Tableau de bord, schema sql en dessin, amelioration des filtres | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 — ETU004169 | Socle Flight/SQLite, sécurité, sessions, CSRF, validation, authentification et autorisation; gestion des clients, du profil, des comptes, des rôles, de la corbeille et du journal. Les notifications destinées au client et plusieurs fonctions de base ont été intégrées. |
| Membre 2 — ETU004250 | Charte et maquettes, navigation, catalogue public, panier, catégories et produits du back-office, commandes client/gestionnaire et règles de suppression des produits/catégories. A aussi fourni le jeu de données, l'intégration des notifications client. |

---

## Bilan du binôme

**Points réussis :** Le projet couvre les principaux parcours d'une supérette en ligne, depuis le catalogue jusqu'au suivi des commandes, avec un back-office par rôle. Les tests ciblés ont vérifié notamment les données de démonstration, les règles de stock, les transitions de commande et les contrôles d'accès.

**Difficultés principales du projet :** Le squelette Flight initial et l'absence de base locale ce qui a fallu faire une mise de SQLite. Le diagramme de données, le README de livraison et plusieurs tâches partagées restent à finaliser.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route associe méthode et URL à un contrôleur; les middlewares contrôlent l'accès avant son exécution. Les contrôleurs valident les données et délèguent le SQL paramétré aux modèles; les vues échappent les valeurs affichées. Les requêtes POST, les jetons CSRF, les transactions et les contraintes SQLite protègent les opérations qui modifient les données.

**Points à reprendre avec l'enseignant :** Confirmer le diagramme de données et les livrables encore ouverts, puis organiser la démonstration et les tests qui nécessitent les deux membres.
