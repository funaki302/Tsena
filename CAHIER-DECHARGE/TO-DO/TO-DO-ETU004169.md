# TO-DO de A — ETU004169

> **Rôle dans le binôme** : socle technique, sécurité, comptes, clients, tableau de bord.
>
> - Ce fichier ne contient **que mes tâches**. Je coche ici, et **seulement ici**.
> - Le détail de chaque tâche (code, SQL, pièges, tests) est dans [TO-DO.md](TO-DO.md), à la phase indiquée.
> - Les tâches **[A+B]** se font avec ETU004250 : je les coche quand j'ai fait ma part.
> - Les tâches de mon binôme sont dans [TO-DO-ETU004250.md](TO-DO-ETU004250.md) : je n'y touche pas.
>
> **Légende** : `[ ]` à faire · `[~]` en cours · `[x]` terminé · `[!]` bloqué (écrire pourquoi à côté)

---

## Phase 1 — Organiser le binôme

- [ok] **[A+B]** Choisir le nom du supermarché et du projet → en-tête de `Flightphp-Avancement-20260712.md`
- [ok] **[A+B]** Lire ensemble le cahier des charges et les 10 besoins fondamentaux
- [ok] **[A+B]** Valider le tableau des rôles (0.2) et le tableau des droits (2.3)
- [ok] **[A+B]** Se répartir les pistes de recherche (2.4)
- [ok] Ajouter ETU004250 comme collaborateur du dépôt GitHub
- [wip] **[A+B]** Écrire les règles Git dans le `README.md` (branches, pas de push direct sur `master`, messages de commit)
- [ok] Vérifier le `.gitignore` : `vendor/`, `app/config/config.php`, `DATA-BASE/*.sqlite`, `public/uploads/*`, `app/log/*`
- [ok] Installer PHP ≥ 8.0, Composer, `pdo_sqlite` ; noter les versions dans le fichier d'avancement
- [ok] **[A+B]** `composer start` → la page d'accueil Flight s'affiche
- [ok] **[A+B]** Lire `bootstrap.php`, `config.php`, `services.php`, `routes.php` ; écrire le chemin d'une requête en 3 lignes

## Phase 2 — Concevoir

- [ ] **[A+B]** Dessiner le modèle de données → `docs/modele-donnees.png`
- [ ] **[A+B]** Lister attributs, types, clés, contraintes de chaque entité
- [ ] **[A+B]** Valider les transitions de statut d'une commande (2.2)
- [x] Note de recherche — mes pistes (3 à 5 lignes + source) dans `docs/note-de-recherche.md` :
  - [x] Stocker un mot de passe en sécurité ; session ou jeton
  - [x] Authentification vs autorisation ; où vérifier les droits
  - [x] Où valider les données ; éviter le double envoi
  - [x] Suppression logique ou définitive ; données liées
  - [x] Indicateurs du métier ; quel graphique pour quelle donnée
  - [x] Modifications qui demandent une vérification supplémentaire
  - [x] Persona ; parcours utilisateur
  - [ ] **[A+B]** Outils de maquette ; test avec peu d'utilisateurs
- [x] **[A+B]** Section « Points laissés ouverts » de la note de recherche
- [ ] Relire les pistes de ETU004250
- [ ] 2 personas (client sur téléphone, gestionnaire sur PC)
- [ ] 2 parcours utilisateur (« commander un panier », « préparer une commande »)
- [ ] **[A+B]** Mini-test de la maquette du panier avec 2 ou 3 camarades

## Phase 3 — Base de données

- [ok] Créer l'arborescence des dossiers et fichiers vides (3.1)
- [ok] Écrire `DATA-BASE/schema.sql` (3.2)
- [ok] Écrire `DATA-BASE/init.php` (crée `DATA-BASE/supermarche.sqlite` depuis `schema.sql` + `seed.sql`)
- [ok] ✅ Tests de la phase 3 (RESTRICT sur catégorie, CHECK sur stock négatif)

## Phase 4 — Brancher Flight à SQLite et à la session

- [ok] `config.php` : chemin SQLite, fuseau `Indian/Antananarivo`, section `app`
- [ok] `config.php` bien ignoré par Git ; mêmes clés (sans secrets) dans `config_sample.php`
- [ok] `services.php` : connexion SQLite + `PRAGMA foreign_keys = ON` + `$app->set('config', ...)`
- [ok] Session sécurisée (`httponly`, `samesite`)
- [ok] ✅ Route `/test-bdd` testée puis supprimée
- [ok] **Pousser** la phase 4 pour que ETU004250 puisse travailler sur la base

## Phase 5 — Utilitaires (à pousser tôt : ETU004250 en dépend)

- [ok] `Csrf.php` : `jeton()`, `champ()`, `verifier()`
- [ok] `Validator.php` : règles chaînables, erreurs par champ, `telephone` (format malgache), `valeurs()`
- [ok] `Auth.php` : `connecter`, `deconnecter`, `id`, `utilisateur`, `role`, `estClient`, `estGestionnaire`, `estAdmin`, `customerId`, `sessionExpiree`
- [ok] `Pagination.php` : `offset`, `nbPages`, `page`, `lien` (garde les filtres)
- [ok] `Mail.php` : écrit les e-mails dans `app/log/mails.log`
- [ ] 🔁 Relire `Flash`, `Panier`, `helpers` de ETU004250

## Phase 7 — Authentification

- [ok] `UserModel` : `trouverParEmail`, `trouverParId` (sans le hash), `motDePasseHash`, `creerClient` (transaction users + customers), `marquerEmailVerifie`, `changerMotDePasse`
- [ok] `LoginAttemptModel` : `enregistrer`, `nbEchecsRecents`
- [ok] `TokenModel` : `creer`, `valider`, `marquerUtilise`
- [ok] `AuthController` : connexion (algorithme 7.3), déconnexion en POST, inscription, vérification e-mail
- [ok] Vues `auth/` : champs typés, CSRF, erreurs sous les champs, saisie conservée, `e()` partout
- [ok] ✅ Tests de la phase 7 (hash `$2y$`, blocage après 5 échecs, même message d'erreur, `role=admin` ignoré)

## Phase 8 — Autorisation

- [ok] Middlewares : `Auth`, `Guest`, `Client`, `Gestion`, `Admin`, `Csrf`
- [ok] Structure des groupes dans `routes.php` (8.2) ; suppression des routes d'exemple de Flight
- [ ] Prévenir ETU004250 dès que les groupes sont poussés (il y déplace ses routes)
- [ok] Propriété des commandes : contrôle dans le SQL (`c.user_id = ?`) → 404 sinon
- [ok] ✅ Tests de la phase 8 (403 par rôle, retour après connexion, commande d'autrui → 404, CSRF)

## Phase 9 — Clients (CRUD de référence, niveau 1)

- [ok] `CustomerModel` : `construireWhere`, `lister` (tri en liste blanche, nb commandes et total sans N+1), `compter`, `trouver`, `creer`, `modifier`
- [ok] `CustomerController` : index, creer/enregistrer, afficher (404), editer/mettreAJour
- [ok] Vues `gestion/clients/` : liste (filtres GET, tri, vide, pagination), fiche, formulaire avec fieldsets
- [ok] ✅ Tests de la phase 9
- [ ] **Faire relire la phase 9 à ETU004250** avant qu'il finisse les produits
- [ ] 🎯 **Niveau 1 atteint** → mettre à jour le fichier d'avancement (étapes 1 à 7)

## Phase 12 — Commandes (ma part)

- [ ] **[A+B]** Formulaire de commande téléphonique `/gestion/commandes/nouvelle?client=@id` (client, 5 lignes produit + quantité, mode de réception) qui appelle `CommandeService::passer()` de ETU004250
- [ok] Bouton « Saisir une commande » sur la fiche client

## Phase 13 — Tableau de bord (niveau 2)

- [ok] Attendre / récupérer `OrderModel::total()` de ETU004250
- [ok] 3 chiffres : chiffre d'affaires, commandes à traiter, produits en rupture ou sous le seuil (chacun cliquable vers la liste filtrée)
- [ok] Période en GET (30 derniers jours par défaut), date + source sous chaque chiffre
- [ok] Graphique en barres du CA par jour ; (bonus) top 5 produits en barres horizontales
- [ok] Alertes (ruptures, commandes en attente > 24 h) et raccourcis
- [ok] Tableau caché pour lecteurs d'écran
- [ok] ✅ CA du tableau de bord = total de `/gestion/commandes` sur la même période

## Phase 14 — Profil (niveau 2)

- [ok] `ProfilController` : infos, e-mail (mot de passe exigé + revérification), mot de passe (ancien exigé), préférences en BDD
- [ok] Liste blanche des champs ; id toujours `Auth::id()`
- [ok] ✅ Tests de la phase 14
- [ ] 🎯 **Niveau 2 atteint** → répétition de la démonstration (18.2) avec ETU004250

## Phase 15 — Suppression, corbeille, journal (niveau 3)

- [ok] `supprimer`, `restaurer`, `supprimerDefinitivement`, `listerSupprimes` dans `CustomerModel` et `UserModel`
- [ok] Vérifier `AND deleted_at IS NULL` dans **mes** modèles
- [ok] Erreurs de clé étrangère (23000) transformées en message clair
- [ok] Routes `POST .../supprimer` + journal + flash avec « Annuler »
- [ok] `CorbeilleController` : onglets, restaurer, page de suppression définitive, liste blanche des tables
- [ok] `AuditLogModel::ajouter()` + `JournalController` (liste paginée, filtres)
- [ok] ✅ Tests de la phase 15

## Phase 16 — Comptes et rôles

- [ok] `admin/UserController` : liste, détail, création d'un gestionnaire (lien « choisir mon mot de passe » 7 jours)
- [ok] Changement de rôle (jamais le sien, jamais le dernier admin) → journal
- [ok] Désactivation / réactivation d'un compte
- [ok] ✅ Un gestionnaire rétrogradé perd `/gestion` à sa page suivante

## Phase 17 — Notifications et retours

- [ok] `NotificationModel` : `creer`, `nonLues`, `lister`, `marquerLue` (avec contrôle de propriété)
- [ok] `NotificationController` + routes ; **pousser tôt** (ETU004250 l'appelle depuis `CommandeService`)
- [ ] Notification aux gestionnaires à chaque nouvelle commande
- [ ] Vérifier sur **mes** écrans : succès précis, erreurs humaines, chargement, liste vide, accessibilité
- [ ] 🎯 **Niveau 3 atteint**

## Phase 18 — Finitions et livrables

- [ ] 🔁 Relire **tout le code de ETU004250** avec la checklist de sécurité (18.1)
- [ ] `README.md` : installation, comptes de démonstration, répartition du travail, règles Git
- [ ] `DATA-BASE/schema.sql` final
- [ ] **[A+B]** Note de recherche complète (sources + points ouverts)
- [ ] **[A+B]** `Flightphp-Avancement-20260712.md` rempli (journal de séance, répartition, bilan)
- [ ] **[A+B]** `git clone` propre → l'application marche sur les deux machines
- [ ] Faire **seul** la démonstration complète (18.2), y compris les parties de ETU004250

---

## Mon journal

| Date | Fait | Reste à faire | Blocage / besoin de ETU004250 |
|---|---|---|---|
| … | … | … | … |
