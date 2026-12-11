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
| 1 | Corbeille et restauration | À faire | … |
| 2 | Alertes du tableau de bord | Terminé | 11/12/2026 |
| 3 | Préférences de l'utilisateur | En cours | … |
| 4 | Gestion de la perte de connexion | Terminé | 11/12/2026 |
| 5 | Contrôle qualité final | En cours | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | … | ETU 1 |
| Restauration d'un élément | [x] | … | ETU 1 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | … | ETU 1 |
| Restauration et suppression définitive écrites dans le journal | [x] | … | ETU 1 |
| Règle appliquée aux données liées lors d'une restauration | [x] | … | ETU 1 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

…

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

…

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
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Corbeille et restauration |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** Corbeille et restauration, Alertes du tableau de bord, Gestion de la perte de connexion

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
