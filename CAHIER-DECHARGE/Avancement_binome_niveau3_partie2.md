# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | funaki302 |
| ETU 1 (numéro étudiant du membre 1) | ETU004169 |
| Membre 2 (nom, prénom) | RAKOTOMALALA Sanorana Coralie |
| ETU 2 (numéro étudiant du membre 2) | ETU004250 |
| Contexte choisi (gargote, papeterie, autre) | Supérette |
| Nom du projet | Tsena |
| Adresse du dépôt Git | https://github.com/funaki302/Tsena.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** Aucun : les 6 tests de sécurité de la partie 1 passent.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 08/12/2026 |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | En cours | … |
| 4 | Gestion de la perte de connexion | Terminé | 11/12/2026 |
| 5 | Contrôle qualité final | Terminé | 11/12/2026 |
| 6 | Jalon final du niveau 3 et démonstration | En cours | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 08/12/2026 | les deux |
| Restauration d'un élément | [x] | 08/12/2026 | les deux |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 08/12/2026 | les deux |
| Restauration et suppression définitive écrites dans le journal | [x] | 08/12/2026 | ETU 1 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 08/12/2026 | les deux |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Restaurer un élément ne ramène que cet élément.

- Un client restauré retrouve ses commandes telles quelles : les commandes ne vont jamais dans la corbeille. Une commande s'annule, elle ne se supprime pas, pour garder l'historique des ventes.
- Une catégorie ne peut pas aller dans la corbeille tant qu'elle contient des produits.
- Un produit restauré revient dans la gestion. S'il est dans une catégorie encore dans la corbeille, il reste caché dans la boutique jusqu'à ce que la catégorie soit restaurée.
- La suppression définitive est refusée si l'élément est encore utilisé : un produit déjà commandé, un client qui a des commandes, une catégorie qui a des produits. Un compte n'est jamais supprimé définitivement, car le journal doit toujours dire qui a fait quoi.

Pourquoi : on ne veut jamais perdre ni fausser l'historique des commandes.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non. Une suppression définitive est irréversible. Elle doit être une décision de l'administrateur, prise élément par élément, avec une page de confirmation, et elle est notée dans le journal. Un vidage automatique effacerait des données sans que personne ne l'ait décidé. Une corbeille qui grossit ne gêne pas : les éléments supprimés n'apparaissent plus dans les listes.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 08/12/2026 | ETU 1 |
| Alerte de commandes en retard | [x] | 08/12/2026 | ETU 1 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 08/12/2026 | ETU 1 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11/12/2026 | ETU 1 |
| Calcul des alertes réalisé côté base de données | [x] | 08/12/2026 | ETU 1 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : propre à chaque produit (`seuil_alerte`). Un produit est en rupture à 0, et en stock bas entre 1 et son seuil.
- Critère d'une commande en retard : une commande encore « en attente » plus de 24 heures après avoir été passée. Personne ne l'a confirmée à temps.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
-- Nombre de produits en rupture et en stock bas (produits non supprimés)
SELECT COALESCE(SUM(stock = 0), 0)                          AS rupture,
       COALESCE(SUM(stock > 0 AND stock <= seuil_alerte), 0) AS faible
  FROM products
 WHERE deleted_at IS NULL;

-- Liste affichée dans l'alerte (les 5 produits les plus touchés)
SELECT id, nom, reference, stock
  FROM products
 WHERE deleted_at IS NULL AND stock > 0 AND stock <= seuil_alerte
 ORDER BY stock, nom
 LIMIT 5;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [x] | … | ETU 1 |
| Préférences enregistrées côté serveur | [x] | … | ETU 1 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | … | ETU 1 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11/12/2026 | ETU 1 |
| Saisie du formulaire conservée après l'échec | [x] | 11/12/2026 | ETU 1 |
| Bouton pour réessayer | [x] | 11/12/2026 | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [x] | 11/12/2026 | ETU 1 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11/12/2026 | ETU 1 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

On ouvre le formulaire « Mot de passe oublié », on remplit l'e-mail, puis on arrête le serveur avant de cliquer sur « Envoyer ». Résultat : la page ne change pas, la saisie est gardée, et un message dit « Pas de connexion : rien n'a été envoyé » avec un bouton « Réessayer ». On relance le serveur et on clique sur « Réessayer » : la demande part une seule fois (1 seul e-mail, 1 seul lien en base).

Quand le navigateur passe hors ligne, un bandeau s'affiche en haut de l'écran et disparaît quand le réseau revient. Un double clic sur « Se connecter » ne fait qu'une seule connexion.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si le réseau coupe après l'arrivée de la demande au serveur, l'utilisateur ne voit pas la réponse et renvoie : le serveur reçoit alors la même demande deux fois. Pour l'éviter, on vérifie d'abord que le serveur répond (`/ping`) avant d'envoyer, et le bouton est bloqué pendant l'envoi. Pour les commandes, un numéro unique est envoyé avec le formulaire : la même commande ne peut pas être enregistrée deux fois.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Relecture téléphone et ordinateur (11/12/2026) :** toutes les pages principales des trois rôles ont été ouvertes en largeur téléphone (375 px) et ordinateur (1280 px). Aucune page ne dépasse de l'écran ; les grands tableaux défilent dans leur cadre. Seul défaut vu : le menu de l'espace gestion sur téléphone (voir les faiblesses).

**Tests automatiques :** le script `tests/parcours.sh` fait 25 vérifications (connexion, droits, mot de passe oublié, statuts des commandes, commande bloquée sans e-mail vérifié, page 404). Résultat : 25 réussies, 0 échec.

**Faiblesses connues du projet, expliquées honnêtement :**

- Le site est seulement en français. On peut choisir une langue dans le profil, mais elle ne change rien à l'affichage.
- Le gestionnaire ne peut pas saisir une commande prise par téléphone : le bouton existe, mais la page n'est pas faite.
- Les gestionnaires ne sont pas prévenus quand une nouvelle commande arrive : ils doivent regarder le tableau de bord.
- Si le réseau coupe pendant l'envoi lui-même d'un formulaire, le navigateur affiche sa propre page d'erreur.
- Les e-mails ne partent pas vraiment : ils sont écrits dans un fichier (`app/log/mails.log`).
- Les tests automatiques (`tests/parcours.sh`) couvrent les parcours importants, mais pas tout : le reste a été testé à la main.
- Sur téléphone, dans l'espace gestion, le menu prend tout le premier écran : il faut descendre pour voir la page.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :** chaque étape a été essayée une par une le 11/12/2026, sans erreur. La répétition complète, d'un seul trait, reste à faire à deux.

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion (non fait : la traduction a été abandonnée)
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Vérification de la partie 2 | Claude (Anthropic) | Conseils pour savoir ce qui était déjà fait dans le code et ce qui manquait encore. | Chaque point a été vérifié dans l'application avant d'être coché. | Des cases cochées par erreur (perte de connexion) ont été repérées et corrigées. |
| Étape 2 (commandes en retard) | Claude (Anthropic) | Idée pour définir une commande en retard et pour que l'alerte mène à la bonne liste. Le code proposé par l'IA a été relu et compris. | La liste filtrée ne montre que la commande en retard de la base de démo. | Même règle que l'alerte du tableau de bord : en attente depuis plus de 24 h. |
| Étape 4 (perte de connexion) | Claude (Anthropic) | Conseils et explications : comment savoir que le réseau est coupé, comment garder la saisie, comment éviter un doublon. Le code proposé par l'IA a été relu et compris. | Test dans le navigateur en arrêtant le serveur : message affiché, saisie gardée, « Réessayer » n'envoie qu'une fois. | Le message a été corrigé : il était trop serré à l'écran. |
| Étape 5 (tests automatiques et relecture téléphone) | Claude (Anthropic) | Aide pour écrire le script de tests et pour mesurer si les pages dépassent de l'écran. Le code proposé par l'IA a été relu et compris. | Le script a été lancé : 25 tests réussis. Les pages ont aussi été regardées à l'œil. | Une première mesure était fausse (la barre de débogage et une session restée ouverte faussaient le résultat) : elle a été refaite. |
| Étape 6 (note de recherche) | Claude (Anthropic) | Conseils et explications pour les pistes de ETU 1 (mot de passe, session, droits, validation, suppression, graphiques…). | Chaque réponse a été comparée au code du projet. | Texte simplifié, sources officielles ajoutées (PHP, OWASP, SQLite, MDN). |
| Étapes 1, 5 et 6, README | Claude (Anthropic) | Aide pour écrire simplement la règle de la corbeille, les faiblesses du projet et la liste des fonctions non terminées. | Chaque règle a été vérifiée dans le code avant d'être écrite. | Texte simplifié. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour la perte de connexion, la première version proposée par l'IA cassait tout le site (erreur 500 sur toutes les pages) : une variable n'existait pas à l'endroit où elle était utilisée. On l'a vu tout de suite en testant, et le message d'erreur indiquait la ligne en cause. C'est corrigé.

Autre cas : le message « Pas de connexion » était illisible, parce que l'icône prenait autant de place que le texte. On l'a vu sur une capture d'écran, et le style a été corrigé.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Quand on clique deux fois ou qu'on réessaie après une coupure, le serveur peut recevoir la même demande deux fois et l'enregistrer deux fois. Il faut donc vérifier que le serveur répond avant d'envoyer, bloquer le bouton pendant l'envoi, et donner un numéro unique à chaque commande pour qu'elle ne soit jamais enregistrée deux fois.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | ≈ 2 h | Corbeille et restauration, alertes du tableau de bord (stock bas, commandes en attente) | Commandes en retard, perte de connexion | Aucun |
| 11/12/2026 | ≈ 15 min | Vérification de la partie 2 : ce qui est fait, ce qui manque | Coder les manques | Aucun |
| 11/12/2026 | ≈ 45 min | Filtre « commandes en retard ». Perte de connexion : message, saisie gardée, « Réessayer », bandeau hors ligne. Tests dans le navigateur. | Rédaction des étapes 1, 5 et 6 | Une erreur qui cassait tout le site, corrigée tout de suite |
| 11/12/2026 | ≈ 30 min | Droits vérifiés sur chaque route. Étapes 1, 5 et 6 remplies. Liste des fonctions non terminées dans le README. | Relecture sur téléphone, note de recherche, démo complète, bilan | Aucun |
| 11/12/2026 | ≈ 45 min | Relecture sur téléphone et ordinateur. Script de tests automatiques (25 tests). Note de recherche : pistes de ETU 1 et points laissés ouverts. | Démonstration complète à deux, commit final | Aucun |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Écran de la corbeille et restauration (clients, comptes), alertes du tableau de bord (stock bas, commandes en retard), gestion de la perte de connexion, vérification des droits sur chaque route, liste des fonctions non terminées dans le README, script de tests automatiques, relecture téléphone et ordinateur, pistes de ETU 1 de la note de recherche |
| Membre 2 (ETU 2) | Corbeille des produits et des catégories, blocage du double clic sur les boutons et numéro unique pour chaque commande (pas de doublon), vérification de ce qui manquait et suivi de l'avancement de la partie 2 |

---

## Bilan final du projet

**Points réussis :** Corbeille et restauration, Alertes du tableau de bord (stock bas et commandes en retard), Gestion de la perte de connexion. Sur tout le projet : les comptes et leur sécurité, la boutique avec panier et commandes, l'espace gestion, le journal des actions. Chaque rôle n'a accès qu'à ce qui le concerne.

**Tests :** un script de tests automatiques (`tests/parcours.sh`) vérifie 25 points importants : connexion, droits sur les pages, mot de passe oublié, statuts des commandes, commande bloquée sans e-mail vérifié, page 404. Résultat : 25 réussis, 0 échec. Le reste a été testé à la main, dans le navigateur, sur téléphone et sur ordinateur.

**Difficultés principales du projet :**

- Garder des données justes : le stock, les commandes et leur historique ne doivent jamais être faussés, même après une suppression.
- Penser aux cas où ça se passe mal : double clic, coupure du réseau, lien expiré, adresse déjà prise.
- Travailler à deux sur les mêmes fichiers : il y a eu des conflits de fusion à régler à la main.
- Le temps : la traduction du site a été abandonnée pour finir le reste correctement.
- Bien tester : un test peut réussir pour une mauvaise raison (par exemple une page refusée au lieu de la vraie page). Il a fallu vérifier ce que chaque test regardait vraiment.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**

- Une route relie une adresse (par exemple `/gestion/commandes`) à une action du serveur. On vérifie toujours qui a le droit d'y aller.
- Les données envoyées par un formulaire peuvent être modifiées par n'importe qui : le serveur doit tout revérifier, même si la page le fait déjà.
- On lit une page avec GET, et on modifie des données avec POST, protégé par un jeton contre les envois venant d'un autre site.
- La base fait les calculs (totaux, alertes) avec des requêtes préparées, ce qui évite les injections SQL.
- On peut tester un site sans navigateur : on envoie les demandes avec un script et on regarde la réponse du serveur (code 200, 403, 404, redirection).

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** Au début, on demandait surtout des explications et de l'aide pour organiser les tâches. Au niveau 3, on s'en sert comme d'un conseiller : on lui demande des idées et des explications, mais on garde les décisions (par exemple ne pas dire si un compte existe, ou abandonner la traduction). On vérifie chaque proposition en testant dans l'application, et on déclare chaque usage. Les tests ont plusieurs fois montré des erreurs de l'IA, qui ont été corrigées.

**Points à reprendre avec l'enseignant :**

- Est-ce acceptable d'avoir abandonné la traduction du site ?
- La gestion de la perte de connexion est-elle suffisante, sachant qu'une coupure pendant l'envoi lui-même n'est pas rattrapée ?
- Le bouton « Ouvrir le lien », qui sert à simuler les e-mails : est-ce acceptable pour la démonstration ?
- Les tests automatiques couvrent les parcours importants, mais pas tout : est-ce suffisant ?
