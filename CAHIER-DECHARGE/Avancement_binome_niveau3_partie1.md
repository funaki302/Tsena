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
| 1 | Mot de passe oublié | À faire | … |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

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
| Limite du nombre de demandes par adresse ou par période | [ ] | … | … |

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
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | … | … |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | … | … |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | … | … |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

État actuel : aucune fonction n'est bloquée tant que l'adresse n'est pas vérifiée — catalogue, panier, commande et profil restent accessibles ; l'utilisateur voit seulement un flash d'alerte à la connexion, un badge « Non vérifiée » sur son profil et le bouton de renvoi du lien. Justification provisoire : l'inscription connecte directement (le panier rempli avant l'inscription est conservé) et l'utilisateur peut vérifier ensuite ; le blocage éventuel de la validation de commande reste à trancher. Même limite pour le changement d'adresse : l'e-mail est remplacé immédiatement puis revérifié, l'ancienne adresse est seulement prévenue par e-mail.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 07/12/2026 | ETU 1 |
| Connexions échouées enregistrées | [ ] | … | … |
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
| Jeton de réinitialisation expiré | Refusé avec un message clair | … |
| Jeton de réinitialisation déjà utilisé | Refusé | … |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | … |
| Plusieurs demandes rapprochées | Limite appliquée | … |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Verification du code actuel | Cline | Verifier les to-do realiser et faire un topo sur ce qui manque par rapport aux attentes de cet avancement | Lecture du fichier `demande.md`, et teste sur l'app pour verifier les etapes deja existant sur le code | … |
| … | … | … | … | … |
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 07/12/2026 | ≈ 4 h | ETU 1 (funaki302, commits de 14 h 45 à 18 h 37) : squelette du projet, cahier des charges, TO-DO, `schema.sql` (champ `email_verifie_at`, tables `tokens`, `audit_logs`, `order_status_history`), arborescence Phase 3, Phases 4-5 (connexion SQLite, session, utilitaires dont `Mail`), Phase 7 (authentification, vérification d'e-mail, mot de passe oublié complet) et Phase 8 (autorisation) | Limite des demandes de reset et accès non vérifié (relevés le 11/12/2026) | … |
| 07/12/2026 | ≈ 1 h | ETU 1 (funaki302, commits de 20 h 20 à 21 h 10) : Phase 9 clients, Phase 14 profil (renvoi du lien de vérification, changement d'e-mail et de mot de passe), Phase 15 suppression logique/corbeille/journal des actions, Phase 16 comptes et rôles avec journalisation des changements de rôle | Connexions échouées absentes de `audit_logs` (enregistrées seulement dans `login_attempts`, relevé le 11/12/2026) | … |
| 07/12/2026–08/12/2026 | ≈ 5 h 30 | ETU 2 (RAKOTOMALALA Sanorana Coralie Christnah, commits de 20 h 42 à 02 h 10) : Phases 1, 5 et 6 (organisation, utilitaires, layout/navigation), Phase 10 catégories/produits, Phases 11-12 boutique et commandes, dont historique des statuts (`OrderModel::historique()`, `TRANSITIONS`, enregistrement automatique dans `CommandeService`, affichage du suivi et du détail) | Tests de refus de transition à consigner (étape 5) | … |
| 08/12/2026 | ≈ 3 h | ETU 2 (commits de 08 h 35 à 11 h 48) : Phase 15 côté produits/catégories (suppressions journalisées, corbeille), Phases 17-18 (notifications, finitions), avancement du projet | Tests de l'étape 5 et jalon de l'étape 6 à finir | … |
| 11/12/2026 | 5 min | Lecture de l'avancement partie 1 et des TO-DO (général + ETU004169 + ETU004250) | Verification etat actuel | Aucun blocage technique |
| 11/12/2026 | 15 min | vérification du code existant par rapport aux étapes 1 à 4 | Implémenter les manques relevés | … |
| 11/12/2026 | 5 min | rédaction de `CAHIER-DECHARGE/TO-DO/demande.md` (topo des points manquants et tâches restantes) | remplisage de avancement partie 3 | … |
| 11/12/2026 | 10 min | remplissage des étapes 1 à 4 de ce fichier selon l'état réel du code | remplir les etapes 5, 6, et les case manquantes | … |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) |  Mot de passe oublié, Vérification de l'adresse e-mail, Journal des actions |
| Membre 2 (ETU 2) | Historique des changements de statut des commandes, Verification etat actuel du projet par rapport aux attentes, completer et gerer avancement |

---

## Bilan de la partie 1

**Points réussis :** Mot de passe oublié, Journal des actions, Historique des changements de statut des commandes

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
