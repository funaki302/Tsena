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
| 4 | Historique des changements de statut des commandes | Terminé | 08/12/2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 11/12/2026 |
| 6 | Jalon de la partie 1 | En cours | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 07/12/2026 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 07/12/2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 07/12/2026 | ETU 1 |
| Page de saisie du nouveau mot de passe | [x] | 07/12/2026 | ETU 1 |
| Jeton à usage unique, invalidé après emploi | [x] | 07/12/2026 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 07/12/2026 | ETU 1 |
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
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 07/12/2026 | ETU 1 |
| Lien de vérification envoyé à l'inscription | [x] | 07/12/2026 | ETU 1 |
| Renvoi possible du lien | [x] | 07/12/2026 | ETU 1 |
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
| Table `AuditLog` ajoutée au schéma | [x] | 07/12/2026 | ETU 1 |
| Connexions échouées enregistrées | [x] | 11/12/2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [x] | 07/12/2026 et 08/12/2026 | les deux |
| Changements de rôle enregistrés | [x] | 07/12/2026 | ETU 1 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 07/12/2026 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 07/12/2026 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 07/12/2026 et 08/12/2026 | les deux |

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
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 07/12/2026 | les deux |
| Enregistrement automatique à chaque changement de statut | [x] | 08/12/2026 | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | 08/12/2026 | ETU 2 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 08/12/2026 | ETU 2 |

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
| Jeton de réinitialisation expiré | Refusé avec un message clair | OK (11/12/2026) : le lien renvoie vers « Mot de passe oublié » avec le message « Ce lien est invalide ou a expiré. Demandez-en un nouveau. » |
| Jeton de réinitialisation déjà utilisé | Refusé | OK (11/12/2026) : le 1er usage change bien le mot de passe. Le 2e usage est refusé avec le même message, et le mot de passe ne change pas. |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | OK (11/12/2026, test fait avec `afficher_liens_mail` à `false`) : le message est le même. Pour l'adresse inconnue, aucun lien n'est créé et aucun e-mail n'est envoyé. |
| Plusieurs demandes rapprochées | Limite appliquée | OK (11/12/2026) : sur 5 demandes de suite, seules les 3 premières envoient un lien. Le message reste le même. Limite : 3 demandes par heure. |
| Accès au journal avec un compte non administrateur | Refus (403) | OK (11/12/2026) : le visiteur est renvoyé vers la connexion. Le client et le gestionnaire reçoivent un refus (403). L'admin y a accès. |
| Changement de statut non autorisé par un utilisateur | Refus | OK (11/12/2026) : « Livrée → En attente » et « En attente → Livrée » sont refusés avec un message. Un client ne peut pas changer le statut (403), ni annuler une commande déjà livrée. Statut et historique ne changent pas. |

**Autres tests réalisés :** le 11/12/2026, tous OK.

- Un client dont l'e-mail n'est pas vérifié ne peut pas valider de commande. Après avoir cliqué sur le lien, il le peut.
- Changement d'e-mail : l'ancienne adresse marche jusqu'au clic sur le lien, puis c'est la nouvelle. Un lien ne sert qu'une fois.
- Une demande de changement annulée rend le lien inutilisable.
- Si la nouvelle adresse est prise par quelqu'un d'autre entre-temps, rien ne change.
- Chaque connexion ratée apparaît dans le journal, sans le mot de passe tapé.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Verification du code actuel | Cline | Verifier les to-do realiser et faire un topo sur ce qui manque par rapport aux attentes de cet avancement | Lecture du fichier `demande.md`, et teste sur l'app pour verifier les etapes deja existant sur le code | … |
| Étapes 1, 2 et 3 | Claude (Anthropic) | Conseils et idées pour finir ce qui manquait : limite des demandes de mot de passe oublié, vérification de la nouvelle adresse avant de la changer, connexions ratées dans le journal. Explications sur les risques (par exemple ne pas dire si un compte existe).  | Chaque fonction a été testée dans l'application (bons cas et cas d'erreur). | Choix gardés : bloquer seulement la validation de commande, garder le message identique pour tout le monde. |
| Étape 5 et README | Claude (Anthropic) | Aide pour préparer les tests de sécurité et expliquer dans le README l'envoi simulé des e-mails. | Les 6 tests ont été lancés et leurs résultats notés. | Texte simplifié. Le bouton « Ouvrir le lien » est présenté comme une simple aide pour la simulation. |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour le premier test de la limite des demandes, le script proposé par l'IA ne marchait pas : aucun lien n'était créé. On l'a vu parce que le résultat était 0 alors que la page marchait à la main. Le problème venait du script de test et non de l'application. Il a été corrigé, puis le test a été relancé.

Autre cas : l'IA a d'abord proposé un message trop précis (« 3 demandes faites, réessayez dans 1 heure »). Ce message aurait montré qu'un compte existe avec cette adresse. Le message est donc resté le même pour tout le monde.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | ≈ 1 h | renvoi du lien de vérification, changement d'e-mail et de mot de passe, logique/corbeille/journal des actions | Connexions échouées absentes de `audit_logs` | … |
| 08/12/2026 | ≈ 3 h | suppressions journalisées, corbeille, notifications, finitions, avancement du projet | Tests de l'étape 5 et jalon de l'étape 6 à finir | … |
| 11/12/2026 | 5 min | Lecture de l'avancement partie 1 et des TO-DO (général + ETU004169 + ETU004250) | Verification etat actuel | Aucun blocage technique |
| 11/12/2026 | 15 min | vérification du code existant par rapport aux étapes 1 à 4 | Implémenter les manques relevés | … |
| 11/12/2026 | 5 min | rédaction de `CAHIER-DECHARGE/TO-DO/demande.md` (topo des points manquants et tâches restantes) | remplisage de avancement partie 3 | … |
| 11/12/2026 | 10 min | remplissage des étapes 1 à 4 de ce fichier selon l'état réel du code | remplir les etapes 5, 6, et les case manquantes | … |
| 11/12/2026 | ≈ 20 min | Limite de 3 demandes « mot de passe oublié » par heure. Bouton « Ouvrir le lien » pour la simulation. | Vérification de l'e-mail | Aucun |
| 11/12/2026 | ≈ 40 min | Commande bloquée tant que l'e-mail n'est pas vérifié. Nouvelle adresse confirmée avant de remplacer l'ancienne. | Connexions ratées dans le journal | Aucun |
| 11/12/2026 | ≈ 20 min | Connexions ratées dans le journal. Section « envoi des e-mails » dans le README. | Tests de l'étape 5 | Un conflit de fusion avec la branche Coralie sur ce fichier, réglé à la main |
| 11/12/2026 | ≈ 20 min | Les 6 tests de sécurité de l'étape 5, résultats notés | Jalon (étape 6) et bilan | Aucun |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) |  Mot de passe oublié, Vérification de l'adresse e-mail, Journal des actions |
| Membre 2 (ETU 2) | Historique des changements de statut des commandes, Verification etat actuel du projet par rapport aux attentes, completer et gerer avancement |

---

## Bilan de la partie 1

**Points réussis :** Mot de passe oublié, Vérification de l'adresse e-mail, Journal des actions, Historique des changements de statut des commandes. Les 6 tests de sécurité passent.

**Difficultés principales :**

- Le changement d'adresse e-mail : il fallait garder l'ancienne adresse tant que la nouvelle n'était pas confirmée.
- Donner des messages clairs sans révéler si un compte existe.
- Travailler à deux sur les mêmes fichiers : il y a eu des conflits de fusion à régler à la main.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** Un lien envoyé par e-mail est comme une clé. Il doit donc s'arrêter au bout d'un moment et ne servir qu'une fois. Et le site ne doit jamais dire à un inconnu si une adresse a un compte : sinon, quelqu'un pourrait deviner qui est client.

**Points à reprendre avec l'enseignant :**

- Le bouton « Ouvrir le lien » de la simulation : est-ce acceptable pour la démonstration ?
