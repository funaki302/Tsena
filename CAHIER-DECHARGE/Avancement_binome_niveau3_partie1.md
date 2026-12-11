# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | funaki302 |
| ETU 1 (numéro étudiant du membre 1) | ETU004169 |
| Membre 2 (user git) | RAKOTOMALALA Sanorana Coralie |
| ETU 2 (numéro étudiant du membre 2) | ETU004250 |
| Contexte choisi (gargote, papeterie, autre) | Supérette |
| Nom du projet | Tsena |
| Adresse du dépôt Git | https://github.com/funaki302/Tsena.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** 5/5

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11/12/2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11/12/2026 |
| 3 | Journal des actions sensibles | Terminé | 11/12/2026 |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | … | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | … | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | … | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | … | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | … | ETU 1 |
| Message identique que le compte existe ou non | [x] | … | ETU 1 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/2026 | ETU 1 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure (60 minutes), durée assez longue pour ouvrir sa messagerie et cliquer, mais assez courte pour limiter la fenêtre d'utilisation en cas d'interception du lien.
- Jeton stocké en clair ou haché, avec la raison : jeton **haché** (SHA-256) : seul le hash est stocké (`tokens.token_hash`), le jeton en clair n'existe que dans le lien envoyé, donc une fuite de la base ne permet pas de réutiliser les liens.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi **simulé** (pas de serveur SMTP dans le projet) : chaque e-mail est écrit dans `app/log/mails.log` via `Mail::envoyer()` ; en développement, le lien est aussi affiché en message flash (`afficher_liens_mail` dans `config.php`).

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Si le lien n'expirait pas, un ancien e-mail intercepté ou oublié resterait utilisable indéfiniment pour prendre le contrôle du compte. L'usage unique garantit qu'après un premier changement de mot de passe réussi, le même lien ne peut plus être rejoué, ni par un tiers ni par un double envoi. Expiration et usage unique limitent donc la fenêtre d'attaque au seul moment où l'utilisateur vient de demander le lien.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | … | ETU 1 |
| Lien de vérification envoyé à l'inscription | [x] | … | ETU 1 |
| Renvoi possible du lien | [x] | … | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/2026 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/2026 | ETU 1 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/2026 | ETU 1 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Seule la **validation d'une commande** est bloquée tant que l'adresse n'est pas vérifiée. Le catalogue, le panier et le profil restent libres. L'inscription connecte directement, ce qui garde le panier rempli avant l'inscription, mais `GET` et `POST /commander` renvoient au panier, qui est conservé, avec le message « Confirmez votre adresse e-mail avant de valider une commande » et un bouton « Renvoyer le lien ». Justification : c'est à cette adresse que partent les suivis de commande, et une commande engage le magasin (préparation, stock réservé). On ne gêne donc pas la découverte du site, et on exige une adresse prouvée au moment où elle sert vraiment.

Changement d'adresse : la nouvelle adresse est rangée dans `users.email_en_attente`. L'ancienne reste l'adresse de connexion, et elle reste vérifiée. Chaque lien de vérification enregistre l'adresse qu'il confirme (`tokens.email`). Le remplacement n'a lieu qu'au clic sur le lien envoyé à la nouvelle adresse, et la fiche client suit. L'ancienne adresse est prévenue de la demande, puis du changement. La demande peut être annulée ou renvoyée depuis le profil. Si l'adresse a été prise par un autre compte entre-temps, rien ne change et un message l'explique.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | … | ETU 1 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [x] | … | les deux |
| Changements de rôle enregistrés | [x] | … | ETU 1 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | … | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | … | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | … | les deux |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Suppression (logique, corbeille) | Savoir qui a retiré un élément et pouvoir retrouver son auteur dans la corbeille |
| Suppression définitive | Action irréversible : garder la trace de qui l'a faite et sur quel élément |
| Restauration | Retracer les remises en service après une suppression |
| Annulation de commande | Changement métier important (stock remis), avec le motif de l'annulation |
| Changement de rôle | Action de sécurité : elle modifie les droits d'un compte |
| Désactivation / réactivation de compte | Elle coupe ou rétablit l'accès d'un compte |
| Ajustement de stock | Expliquer les entrées/sorties de stock hors commande |
| Création de compte (gestionnaire par l'admin) | Savoir qui a créé un compte du personnel |
| Connexion échouée (e-mail inconnu, mauvais mot de passe, compte désactivé, mot de passe actuel faux sur le profil) | Repérer une attaque par essais successifs sur un compte ou depuis une adresse IP. On note l'e-mail saisi, l'IP et le motif, jamais le mot de passe tapé. L'auteur est « Visiteur non connecté », puisque personne n'est connecté (`user_id` NULL). |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | … | les deux |
| Enregistrement automatique à chaque changement de statut | [x] | … | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | … | ETU 2 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | … | ETU 2 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `en_attente` | `confirmee`, `annulee` | Gestionnaire, administrateur (annulation par le client propriétaire de sa commande) |
| `confirmee` | `en_preparation`, `annulee` | Gestionnaire, administrateur |
| `en_preparation` | `prete`, `annulee` | Gestionnaire, administrateur |
| `prete` | `livree`, `annulee` | Gestionnaire, administrateur |
| `livree` | aucune | — |
| `annulee` | aucune | — |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | … |
| Jeton de réinitialisation déjà utilisé | Refusé | … |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | … |
| Plusieurs demandes rapprochées | Limite appliquée | Conforme (11/12/2026, ETU 1) : 5 demandes de suite pour client1. Les 3 premières créent un lien, les 4ᵉ et 5ᵉ ne créent ni jeton ni e-mail (3 jetons en base, 3 e-mails dans `mails.log`), et le message affiché reste le même. Limite : 3 demandes par compte et par heure (`reset_mdp_max`, `reset_mdp_fenetre_min`). |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** Vérification de l'e-mail, le 11/12/2026 par ETU 1, tous conformes :

- client4, dont l'adresse n'est pas vérifiée, est renvoyé au panier sur `GET` et sur `POST /commander`. Après « Renvoyer le lien » et le clic, l'adresse est vérifiée et la commande n'est plus bloquée.
- client1 demande une nouvelle adresse. L'ancienne permet toujours de se connecter, pas la nouvelle, et le profil affiche « Changement en attente ». Après le clic, c'est l'inverse : la fiche client est mise à jour et l'ancienne adresse reçoit l'e-mail « adresse changée ». Recliquer sur le même lien est refusé.
- client2 annule sa demande : le lien envoyé est alors refusé et l'adresse ne change pas.
- La nouvelle adresse est prise par un autre compte avant le clic : rien n'est remplacé et un message clair s'affiche.
- Le lien de l'adresse actuelle reste valable même si un changement est en cours.

Journal des connexions échouées, le 11/12/2026 par ETU 1, tous conformes : un e-mail inconnu, un mauvais mot de passe pour client1, un compte désactivé (client3) et un mot de passe actuel faux sur le profil (client2) donnent chacun une ligne « Connexion échouée » sur `/admin/journal`, filtrable par action. La ligne indique le motif, l'e-mail saisi et l'IP. Une recherche des trois mots de passe tapés dans `audit_logs` ne trouve aucun résultat.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | 5 min | Lecture de l'avancement partie 1 et des TO-DO (général + ETU004169 + ETU004250) | Verification etat actuel | Aucun blocage technique |
| 11/12/2026 | 15 min | vérification du code existant par rapport aux étapes 1 à 4 | Implémenter les manques relevés | … |
| 11/12/2026 | 5 min | rédaction de `CAHIER-DECHARGE/TO-DO/demande.md` (topo des points manquants et tâches restantes) | remplisage de avancement partie 3 | … |
| 11/12/2026 | 10 min | remplissage des étapes 1 à 4 de ce fichier selon l'état réel du code | remplir les etapes 5, 6, et les case manquantes | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
