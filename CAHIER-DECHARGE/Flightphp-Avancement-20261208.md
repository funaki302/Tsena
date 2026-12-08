# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | funaki302 |
| ETU 1 (numéro étudiant du membre 1) | ETU004169 |
| Membre 2 (user git) | RAKOTOMALALA Sanorana Coralie Christnah |
| ETU 2 (numéro étudiant du membre 2) | ETU004250 |
| Contexte choisi (gargote, papeterie, autre) | Supérette |
| Nom du projet | Tsena |
| Adresse du dépôt Git | https://github.com/funaki302/Tsena.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** suppression avec confirmation.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 07/12/2026 |
| 2 | Commandes et lignes de commande | En cours | — |
| 3 | Tri, recherche et filtres | Terminé | 07/12/2026 |
| 4 | Formulaires complets | Terminé  | 07/12/2026 |
| 5 | Suppression logique et suppression definitive | Terminé | 07/12/2026 |  
| 6 | Tableau de bord | Terminé | 08/12/2026 |
| 7 | Profil et paramètres | Terminé | Date non notée |
| 8 | Navigation et retours à l'utilisateu| Terminé | 08/12/2026 |
| 9 | Design finalisé | En cours | — |
| 10 | Jalon final et démonstration | En cours | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 07/12/2026 | ETU 1 |
| Liste des produits avec leur catégorie | [x] | 07/12/2026 | ETU 2 |
| Détail d'un produit | [x] | 07/12/2026 | ETU 2 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 07/12/2026 | ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 07/12/2026 | les deux |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Chaque produit référence une catégorie par clé étrangère avec `ON DELETE RESTRICT`; une catégorie utilisée ne peut donc pas être supprimée définitivement. Le schéma impose un prix strictement positif, un stock et un seuil d'alerte positifs ou nuls, ainsi qu'une référence de produit unique.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 07/12/2026 | ETU 1 |
| Création d'une commande avec plusieurs lignes | [x] | 07/12/2026 | ETU 2 |
| Prix unitaire copié dans la ligne (`prix_unitaire`) | [x] | 07/12/2026 | ETU 2 |
| Total de la commande recalculé à chaque modification des lignes | [ ] | — | — |
| Statuts et changements de statut (attente, confirmée, préparation, prête, livrée, annulée) | [x] | 07/12/2026 | ETU 2 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 07/12/2026 | ETU 2 |
| Un utilisateur ne modifie que ses propres commandes | [x] | 07/12/2026 | les deux |
| Annulation d'une commande par le gestionnaire | [x] | 07/12/2026 | ETU 2 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

À la création, le service relit les prix en base, additionne prix × quantité pour chaque ligne et ajoute les frais de livraison. Chaque ligne conserve le nom et le prix au moment de l'achat afin que l'historique reste exact si le catalogue change. Comme l'application ne permet pas de modifier les lignes après création, le recalcul demandé reste à faire.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Un client qui demande le détail d'une commande appartenant à un autre client reçoit une réponse 404. La propriété est vérifiée côté serveur et les commandes personnelles sont filtrées par l'identifiant du client connecté.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [x] | 07/12/2026 | ETU 2 |
| Recherche textuelle avec délai de déclenchement | [x] | 07/12/2026 | ETU 2 |
| Filtres (statut, date, catégorie) | [x] | 07/12/2026 | ETU 2 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 07/12/2026 | ETU 2 |
| Message clair quand aucun résultat ne correspond | [x] | 07/12/2026 | ETU 2 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Le formulaire envoie les filtres par paramètres GET, qui restent visibles dans l'adresse et peuvent être conservés pendant la pagination. Le contrôleur valide ces valeurs puis les transmet au modèle, qui construit un `WHERE` paramétré et un tri issu d'une liste blanche. SQLite filtre et trie avant le `LIMIT/OFFSET`; un état vide est affiché si aucun résultat ne correspond.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** …

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [ ] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription client (ETU004169) | Nom/prénom requis (100 caractères max), numero de téléphone malagasr, e-mail valide, mot de passe requis (8 caractères minimum) et confirmation identique. | Erreurs affichées sous le champ concerné; adresse déjà utilisée signalée clairement. |
| Création/modification d'un client (ETU004169) | Nom/prénom requis (100 max), téléphone valide, e-mail facultatif valide, adresse (255 max), quartier (100 max) et ville requise (100 max). | Erreurs de validation sous les champs concernés; les valeurs saisies sont conservées. |
| Création/modification d'une catégorie (ETU004250) | Nom requis (80 max) et unique, description (1000 max), ordre entier de 0 à 9999. | « Une catégorie porte déjà ce nom » ou erreur de validation près du champ; saisie conservée. |
| Création/modification d'un produit (ETU004250) | Catégorie existante, référence unique (40 caractères max, lettres/chiffres/tiret/tiret bas), nom requis (120 max), prix entier positif, unité autorisée, stock/seuil entiers non négatifs et disponibilité 0/1. | Référence déjà utilisée, catégorie invalide ou message de validation sous le champ concerné; saisie conservée. |
| Ajout/modification d'un article au panier (ETU004250) | Identifiant produit valide, quantité entière positive, article en vente et quantité cumulée ne dépassant ni le stock ni la limite configurée; les boutons +/− n'acceptent qu'une variation de 1. | Produit indisponible, quantité hors limite ou action invalide signalés par un message clair. |
| Passage de commande client (ETU004250) | Panier non vide, produits disponibles, quantités conformes au stock et à la limite configurée, mode valide, adresse requise pour la livraison (300 caractères max) et minimum de commande respecté. | Message humain en flash ou sur le formulaire; panier et valeurs utiles sont conservés pour correction. |
| Changement de statut/annulation de commande (ETU004250) | Transition autorisée uniquement; motif d'annulation gestionnaire requis et limité à 500 caractères; client limité à l'annulation d'une commande en attente. | Transition refusée avec explication; motif manquant ou trop long signalé avant traitement. |
| Connexion (ETU004169) | E-mail et mot de passe requis; 5 échecs en 15 minutes bloquent la connexion; compte désactivé refusé. | « E-mail ou mot de passe incorrect » sans dire lequel des deux est faux; blocage et compte désactivé expliqués; l'e-mail saisi est conservé. |
| Mot de passe oublié (ETU004169) | E-mail requis et valide; un seul lien valable à la fois, pendant 1 heure. | Erreur sous le champ; le même message de confirmation s'affiche que le compte existe ou non. |
| Choix d'un nouveau mot de passe (ETU004169) | Lien valide, non expiré et non utilisé; mot de passe requis (8 caractères minimum, 72 octets maximum) et confirmation identique. | Erreur sous le champ; lien invalide, expiré ou déjà utilisé signalé avec la marche à suivre. |
| Création d'un compte gestionnaire (ETU004169) | Nom/prénom requis (100 max), e-mail valide et non utilisé; rôle imposé par le serveur; lien pour choisir le mot de passe valable 7 jours. | Erreurs sous les champs; saisie conservée; « Un compte existe déjà avec cette adresse e-mail ». |
| Changement de rôle, désactivation, suppression d'un compte (ETU004169) | Rôle dans la liste autorisée; interdit sur son propre compte et sur le dernier administrateur actif. | Refus expliqué en message, par exemple « c'est le dernier administrateur actif »; action inscrite au journal. |
| Profil (ETU004169) | Nom/prénom requis (100 max); numero de téléphone malgache et ville requise pour un client; e-mail valide avec mot de passe actuel pour le changer; nouveau mot de passe confirmé, différent de l'ancien, 8 caractères minimum; langue dans la liste autorisée et préférence e-mail booléenne; rôle absent des champs modifiables. | Erreur près du champ concerné, par exemple mot de passe actuel incorrect, e-mail déjà utilisé ou confirmation différente. |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` présent sur les entités concernées
- [x] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [x] Les listes et les recherches ignorent les lignes supprimées
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Une catégorie qui contient des produits ne peut pas être supprimée. Un produit déjà présent dans une commande ne peut pas être supprimé définitivement; cela protège l'historique des ventes.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | 08/12/2026 | ETU 1 |
| Chiffre d'affaires | [x] | 08/12/2026 | ETU 1 |
| Commandes en attente | [x] | 08/12/2026 | ETU 1 |
| Choix de la période | [x] | 08/12/2026 | ETU 1 |
| Graphique d'évolution adapté à la donnée | [x] | 08/12/2026 | ETU 1 |
| Totaux identiques à ceux des listes | [x] | 08/12/2026 | les deux |

**Type de graphique choisi et justification :** Un graphique en barres verticales pour le chiffre d'affaires par jour. Chaque jour est une valeur distincte, et les barres permettent de comparer les jours entre eux. Les jours sans vente restent visibles à 0. Une courbe laisserait croire à des valeurs entre deux jours. Le top 5 des produits vendus utilise des barres horizontales, car les noms de produits sont longs. Les graphiques sont dessinés en SVG sans JavaScript, car la politique de sécurité du site interdit les styles en ligne. Un tableau caché donne les mêmes chiffres aux lecteurs d'écran.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
-- Chiffre d'affaires par jour (heure locale d'Antananarivo, UTC+3) sur la période choisie.
-- Le WHERE est construit par OrderModel::construireWhere() : c'est le même que celui de la liste des commandes.
-- Le total de la période vient de OrderModel::total(), d'où un CA identique au total de /gestion/commandes.
SELECT date(o.created_at, '+10800 seconds') AS jour, SUM(o.total) AS ca
  FROM orders o
  JOIN customers c ON c.id = o.customer_id
 WHERE o.deleted_at IS NULL
   AND o.created_at >= ?   -- début de période (minuit local, converti en UTC)
   AND o.created_at <  ?   -- lendemain de la fin de période (minuit local, converti en UTC)
   AND o.statut <> 'annulee'
 GROUP BY jour;
```

**Test de cohérence :** sur la période du 09/11 au 08/12/2026, le tableau de bord affiche un chiffre d'affaires de 529 500 Ar. Le total en bas de `/gestion/commandes` est le même pour les mêmes dates, tout comme la somme calculée directement en SQL et la somme des 30 barres. Les « Commandes du jour » (2) correspondent à la liste filtrée sur la date du jour (2 commandes).

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** Les tests de la phase 14 sont terminés. Le profil n'accepte que les champs autorisés et utilise l'identifiant du compte connecté.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [x] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** Catalogue, panier et commandes.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [x] Contraste du texte vérifié avec un outil (valeur mesurée : 5,06:1 au minimum, bouton rouge blanc sur #C93A3A; texte principal 18,88:1, texte secondaire 9,74:1, texte discret #666 5,74:1 sur blanc et 5,27:1 sur #F5F5F5, liens 6,78:1; formule de contraste WCAG appliquée aux 20 couples de couleurs de `style.css` et `gestion.css`, tous ≥ 4,5:1)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Aucun test par une personne extérieure n'est noté. Ce test reste à faire.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
t
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :** La démonstration complète reste à faire.

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [x] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Phases 1 à 18 | Copilot (assistant IA) | Aide pour réaliser et expliquer des tâches des deux TO-DO. | Les tests indiqués dans les phases terminées ont été notés dans les deux TO-DO. | Les changements retenus ont été adaptés au projet; la compréhension des deux membres reste à confirmer. |
| Panier et README | Copilot (assistant IA) | Remplacer la mise à jour manuelle du panier et écrire un guide de lancement. | Tests des boutons +/− et limites du panier; validation Composer et vérification des comptes de démonstration. | Le panier se met à jour côté serveur; le README explique comment lancer l'application. |
| Tableau de bord | Claude Code (assistant IA) | Réaliser la phase 13 d'après la maquette Dashboard. | Cohérence testée : CA = total de la liste des commandes = somme SQL; commandes du jour = liste du jour; accès refusé au client. | Raccourci « Saisir une commande » remplacé par « Nouveau client » (route pas encore faite). |
| Suivi du 08/12 | Copilot (assistant IA) | Comparer les tâches de ETU004169 et ETU004250 et compléter ce suivi. | Relecture des deux TO-DO et vérifications ciblées dans le code. | Les tâches non terminées restent décochées et les phrases ont été simplifiées. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Le navigateur aide à saisir les données, mais le serveur doit aussi les vérifier et contrôler les droits avant d'enregistrer quoi que ce soit.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | Non notée | Comparaison des TO-DO et mise à jour de ce suivi. | Tableau de bord, formulaires, tests de design et démonstration restent à terminer. | Aucun blocage signalé. |
| 08/12/2026 | Non notée | Tableau de bord (phase 13) : chiffres, période, graphiques, alertes, raccourcis; cohérence des totaux vérifiée. | Formulaires, tests de design et démonstration. | Saisie d'une commande par le gestionnaire (`/gestion/commandes/nouvelle`) pas encore faite : raccourci remplacé par « Nouveau client ». |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Base de données, configuration, sécurité, comptes, clients, profils, gestion des utilisateurs et tableau de bord. |
nalé. |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Base de données, configuration, sécurité, comptes, clients, profils et gestion des utilisateurs. Le tableau de bord reste à faire. |
| Membre 2 (ETU 2) | Maquettes et design, données de démonstration, catégories, produits, catalogue, panier et commandes. |

---

## Bilan du binôme

**Points réussis :** Les comptes, les clients, les produits, le panier et les commandes principales fonctionnent. Les accès et plusieurs erreurs ont été testés.

**Difficultés principales du projet :** Garder les stocks et les commandes cohérents, vérifier les droits et traiter correctement les données liées.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** Une route reçoit la demande; le serveur vérifie les données et les droits, puis utilise la base pour lire ou enregistrer les informations.

**Points à reprendre avec l'enseignant :** Confirmer les attentes pour le tableau de bord, les tests de design et la démonstration finale.
