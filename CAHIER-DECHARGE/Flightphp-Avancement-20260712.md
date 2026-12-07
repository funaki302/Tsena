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
| Contexte choisi (gargote, papeterie, autre) | Grossiste |
| Nom du projet | Tsena. |
| Adresse du dépôt Git | https://github.com/funaki302/Grossiste.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | À faire | 07/12/2026 |
| 2 | Environnement installé | À faire | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | À faire | 07/12/2026 |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | 07/12/2026 |
| 5 | Modèle de données et base SQLite | À faire | … |
| 6 | Première entité de bout en bout (clients) | À faire | … |
| 7 | Authentification et rôles | À faire | … |
| 8 | Maquettes et retours visuels | À faire | … |
| 9 | Jalon de fin de séance | À faire | … |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [x] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** ETU004169 prend le socle technique, l'authentification, les comptes, les clients et le tableau de bord. ETU004250 prend le design, la navigation, le catalogue, le panier et les commandes.

**Difficultés rencontrées :** Le `config.php` local était encore le modèle Flight ; il a été remplacé par `config_sample.php`. La page d'accueil Flight d'exemple a déjà été remplacée par la page provisoire de Tsena.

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
- [x] Choix de départ : minimal / squelette (barrer la mention inutile)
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

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Accès défini selon le rôle (détails dans `TO-DO.md`, section 2.3) | Catalogue, recherche, filtres et panier | Droits visiteur + commander, consulter et annuler ses commandes en attente, profil | Catalogue + gestion des catégories, produits, stocks, clients et commandes ; tableau de bord, commandes téléphoniques, profil | Droits gestionnaire + comptes, rôles, corbeille et journal |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| **Comment stocker un mot de passe en sécurité ?** | Un mot de passe ne doit jamais être stocké en clair ni chiffré de manière réversible. Il faut utiliser une fonction de hachage cryptographique. | OWASP Password Storage Cheat Sheet |
| **Session ou jeton : quelle différence ?** | La session est un mécanisme *stateful* : le serveur conserve les données utilisateur en mémoire et ne transmet au navigateur qu'un identifiant via un cookie `HttpOnly` et `SameSite`. Le jeton (ex. JWT) est *stateless* : les informations et la signature sont encodées dans le jeton envoyé par le client à chaque requête. | … |
| **Authentification et autorisation : quelle différence ?** | `L'authentification` consiste à vérifier l'identité d'un utilisateur (qui est-il ?), généralement via un couple identifiant/mot de passe. `L'autorisation` intervient ensuite pour déterminer les ressources et actions auxquelles cet utilisateur authentifié a accès selon son rôle ou la propriété des données (qu'a-t-il le droit de faire ?). | OWASP Authentication & Authorization Cheat Sheets (`cheatsheetseries.owasp.org`) |
| **Où vérifier les droits ?** | Les droits doivent impérativement être vérifiés **côté serveur** à chaque requête, car tout contrôle côté client (masquer un bouton en HTML/CSS ou JS) peut être contourné via l'inspecteur du navigateur ou une requête HTTP directe. Le rôle doit toujours être relu en base de données côté serveur et jamais reçu depuis un champ de formulaire ou un cookie modifiable par le client. | OWASP Broken Access Control — Top 10 (`owasp.org/Top10`) |
| **Que désigne une route ?** | Une route est l'association entre un motif d'URL (chemin HTTP), une méthode HTTP (`GET`, `POST`, `PUT`, `DELETE`) et une action précise de l'application (un contrôleur ou une fonction de rappel). Dans une architecture MVC comme Flight PHP, le routeur analyse la requête entrante pour dispatcher l'exécution vers le bon traitement. | Documentation Flight PHP — Routing (`docs.flightphp.com`) ; MDN Web Docs — HTTP request methods (`developer.mozilla.org`) |
| **Comment traiter une adresse inexistante ?** | Lorsqu'une URL ne correspond à aucune route définie, le serveur doit retourner le code de statut HTTP `404 Not Found` et afficher une page dédiée claire, expliquant que la page demandée n'existe pas. Cette page doit proposer des liens de navigation utiles (retour à l'accueil ou au tableau de bord) afin d'éviter de bloquer l'utilisateur dans une impasse. | MDN Web Docs — `404 Not Found` (`developer.mozilla.org`) ; Nielsen Norman Group — Error 404 Guidelines (`nngroup.com`) |
| **Pagination côté client ou côté serveur ?** | La pagination côté client charge l'ensemble des données dans le navigateur avant de les découper en JavaScript, ce qui convient uniquement aux très petits volumes (quelques centaines de lignes). La pagination côté serveur ne récupère en base de données que la tranche demandée (`LIMIT` et `OFFSET`), garantissant des temps de réponse rapides, une faible consommation mémoire et une bonne montée en charge sur des milliers d'enregistrements. | Documentation SQLite — `LIMIT` and `OFFSET` (`sqlite.org`) ; MDN Web Docs — Pagination (`developer.mozilla.org`) |
| **Comment trier et filtrer sans tout charger ?** | Le tri et le filtrage doivent être délégués au moteur de base de données via des clauses SQL `WHERE` et `ORDER BY` exécutées avant le découpage `LIMIT / OFFSET`. | OWASP SQL Injection Prevention Cheat Sheet (`cheatsheetseries.owasp.org`) ; SQLite Query Planning (`sqlite.org/queryplanner.html`) |
| **En quoi consiste le problème $N+1$ ?** | Le problème $N+1$ survient lorsqu'une application exécute une première requête qui entraine d'autre operations en plus. | … |
| **Comment réagir à un identifiant inexistant ?** | Si l'identifiant passé dans l'URL est mal formé ou ne correspond à aucun enregistrement actif en base de données, le contrôleur doit interrompre le traitement et renvoyer une réponse HTTP `404 Not Found` avec une vue adaptée. | … |
| **Où valider les données ?** | La validation doit être effectuée à deux niveaux : d'abord côté client (attributs HTML5 comme `required`, `type="email"`, `min`), puis **obligatoirement côté serveur** avant toute écriture en base de données. | … |
| **Comment éviter le double envoi ?** | Côté interface, on désactive le bouton de soumission dès le premier clic en affichant un état de chargement. Côté serveur, on redirige vers une page `GET` après un `POST` réussi afin d'éviter la resoumission au rafraîchissement (`F5`), complété par un jeton CSRF à usage unique et des contraintes d'unicité (`UNIQUE`) en base de données. | … |
| **Suppression logique ou définitive ?** | La suppression logique consiste à marquer un enregistrement comme supprimé via un horodatage (`deleted_at`) sans l'effacer physiquement, ce qui préserve l'intégrité des historiques, permet la restauration depuis une corbeille et facilite l'audit. La suppression définitive (`DELETE SQL`) efface irréversiblement la ligne. | Documentation SQLite — `DELETE` |
| **Que devient une donnée liée ?** | Lorsqu'un élément parent est référencé par d'autres tables, il faut éviter les suppressions en cascade involontaires qui détruiraient l'historique comptable. On configure des clés étrangères avec `ON DELETE RESTRICT` pour bloquer la suppression définitive tant que des liens existent, ou `ON DELETE SET NULL` lorsque la référence est facultative, en affichant un message explicite à l'utilisateur. | Foreign Key Support |
| **Quels indicateurs pour ce métier ?** | … | … |
| **Quel graphique pour quelle donnée ?** | Le choix du graphique dépend de la nature des données : un **diagramme en barres** ou une **courbe** est recommandé pour comparer des montants ou suivre une évolution temporelle, tandis qu'un diagramme en barres horizontales convient pour comparer des catégories de biens ou de services. Les diagrammes circulaires (camemberts) sont à éviter dès qu'il y a plus de 3 à 4 catégories ou des valeurs proches. | … |
| **Quelles modifications demandent une vérification supplémentaire ?** | Toute modification affectant la sécurité ou la récupération du compte exige une vérification supplémentaire par la saisie du **mot de passe actuel** : changement de mot de passe, modification de l'adresse e-mail ou suppression du compte. | OWASP Authentication Cheat Sheet |
| **Quels états prévoir pour chaque écran ?** | Pour garantir une interface prévisible, il faut concevoir 3 états d'écran : l'état **normal** (données affichées normalement), l'état **vide** (*empty state*, lorsqu'aucun résultat n'existe, accompagné d'une action corrective) et l'état d'**erreur** (échec réseau, validation ou droits insuffisants). | Scott Hurff — *Designing Products People Love* (UI Stack) ; Material Design — States (`m3.material.io`) |
| **Comment présenter une erreur sans détail technique ?** | Il ne faut jamais exposer d'exceptions brutes. L'application doit journaliser l'erreur technique côté serveur avec un identifiant unique et afficher à l'écran un message clair, indiquant la marche à suivre (ex. « Une erreur est survenue, veuillez réessayer »). | … |

---

## Étape 5 : Modèle de données et base SQLite

- [ ] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ] Fichier `schema.sql` écrit
- [ ] Fichier `seed.sql` avec des données de démonstration
- [ ] Base SQLite créée à partir des scripts
- [ ] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [ ] | … | … |
| Pagination | [ ] | … | … |
| Détail | [ ] | … | … |
| Page 404 pour un identifiant inexistant | [ ] | … | … |
| Formulaire de création avec validation côté serveur | [ ] | … | … |
| Modification | [ ] | … | … |
| Suppression avec confirmation | [ ] | … | … |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [ ] | … | … |
| Connexion avec mot de passe haché | [ ] | … | … |
| Déconnexion | [ ] | … | … |
| Protection des pages selon le rôle | [ ] | … | … |
| Contrôle des droits sur chaque route | [ ] | … | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | … |
| Membre 2 | … |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
