# TO-DO — Supermarché en ligne (Flight PHP + SQLite) — travail en binôme

> **But** : construire un supermarché en ligne (catalogue, panier, commandes, back-office) qui répond
> aux **10 besoins fondamentaux** du cours (`Besoins_fondamentaux_application.md`) et au
> **cahier des charges** (`Cahier_des_charges_application.md`), en évitant **chaque piège** listé.
>
> **Méthode** : on avance **phase par phase**. Une phase n'est terminée que lorsque ses cases sont cochées
> **et** que son encadré **✅ Test** a été fait dans le navigateur.
>
> **Binôme** : chaque tâche porte une étiquette :
> - **[A]** = **ETU004169** — *socle technique, sécurité, comptes, clients, tableau de bord*
> - **[B]** = **ETU004250** — *design, navigation, catalogue, panier, commandes*
> - **[A+B]** = à faire ensemble (conception, décisions, recette)
>
> Le cahier des charges exige que **chacun sache présenter l'ensemble** : à la fin de chaque phase,
> celui qui n'a pas codé **relit le code de l'autre** et le fait tourner (case « 🔁 Relecture croisée »).
>
> **Suivi** : reporter l'avancement dans `../Flightphp-Avancement-20260712.md` (fichier à rendre au prof).
>
> ⚠️ **Ce fichier est le guide de référence : on ne coche RIEN ici** (sinon conflits Git).
> Chacun coche ses cases dans **son** fichier :
> - [TO-DO-ETU004169.md](TO-DO-ETU004169.md) → tâches de **A** (ETU004169)
> - [TO-DO-ETU004250.md](TO-DO-ETU004250.md) → tâches de **B** (ETU004250)
>
> Les tâches **[A+B]** apparaissent dans les deux fichiers : chacun coche quand **il** a fait sa part.

---

## 0. Vue d'ensemble : comprendre avant de coder

### 0.1 Le contexte choisi

Une petite supérette de quartier, **« … »** (nom à choisir), veut vendre en ligne : le client choisit ses
produits, les met dans un panier, commande, puis se fait **livrer** ou vient **retirer** sa commande.
L'équipe du magasin gère le catalogue, les stocks, les clients et prépare les commandes.

### 0.2 Les 4 rôles du cahier des charges, adaptés au supermarché

| Rôle du cahier | Dans notre appli | Ce qu'il peut faire |
|---|---|---|
| **Visiteur** | Visiteur (non connecté) | Parcourir le catalogue, chercher, filtrer, remplir un panier, s'inscrire, se connecter |
| **Utilisateur** | **Client** (compte en ligne) | Tout ce que fait le visiteur + **passer commande**, suivre **ses** commandes, annuler une commande encore « en attente », modifier son profil |
| **Gestionnaire** | Gestionnaire du magasin | Catégories, produits, **stocks**, clients, **toutes** les commandes (changer le statut, saisir une commande téléphonique), tableau de bord |
| **Administrateur** | Administrateur | Tout ce que fait le gestionnaire + **comptes et rôles**, corbeille, journal des actions |

> 💡 **Choix à justifier dans la note de recherche** : dans le cahier, l'« Utilisateur » est un employé qui saisit
> les commandes. Dans un supermarché **en ligne**, c'est le client qui saisit lui-même sa commande. Le gestionnaire
> garde la possibilité de saisir une commande pour un client (commande par téléphone) : la démonstration
> « créer un client et une commande » reste donc possible depuis le back-office. **Point à valider avec l'enseignant.**

### 0.3 Le flux d'une requête dans Flight (à connaître par cœur, par les deux)

```
Navigateur ──► public/index.php
                 └─► app/config/bootstrap.php
                       ├─ config.php    (paramètres, chemin du fichier SQLite)
                       ├─ services.php  (connexion PDO SQLite, session)
                       └─ routes.php    (quelle URL ► quel contrôleur)
                             │
                             ▼
                       Middlewares (before)   ◄── « Es-tu connecté ? Quel est ton rôle ? »
                             │
                             ▼
                       Contrôleur              ◄── lit la requête, valide, décide
                             │  appelle
                             ▼
                       Modèle                  ◄── SEUL endroit où on écrit du SQL
                             │  renvoie des tableaux
                             ▼
                       Vue (app/views/*.php)   ◄── affiche du HTML, rien d'autre
```

**Règle d'or** : *Contrôleur = chef d'orchestre, Modèle = SQL, Vue = HTML.*

### 0.4 Correspondance besoins du cours ↔ fonctionnalités du supermarché

| # | Besoin | Où dans l'appli | Pièges qu'on va éviter | Responsable |
|---|---|---|---|---|
| 1 | Authentification | Inscription client, connexion, déconnexion, mot de passe oublié, vérification e-mail | `password_hash`, session qui expire, message générique, 5 tentatives max, secrets dans `config.php` | **A** |
| 2 | Autorisation | `AuthMiddleware`, `ClientMiddleware`, `GestionMiddleware`, `AdminMiddleware`, propriété des commandes | Rôle lu en BDD, toutes les routes protégées par groupe, pas d'accès à la commande d'autrui par l'id | **A** |
| 3 | Navigation | Layout, menu par rôle, fil d'Ariane, accueil boutique, 404 | Menu différent par rôle, filtres dans l'URL, liens « Retour » | **B** |
| 4 | Liste | Catalogue public, produits, clients, commandes, comptes | `LIMIT/OFFSET`, tri SQL, recherche avec délai, message « liste vide », filtres conservés | **B** (catalogue, commandes) · **A** (clients, comptes) |
| 5 | Détail | Fiche produit, fiche client, détail commande | 404 si id inexistant, `JOIN` (pas N+1), jamais le hash du mot de passe | **B** · **A** |
| 6 | Formulaire | Produit, catégorie, client, commande, profil | Validation serveur, erreurs par champ, saisie conservée, jeton anti double envoi | **A** (Validator) · **B** (formulaires catalogue/commande) |
| 7 | Suppression | Produits, catégories, clients → corbeille ; commandes → **annulation** | Confirmation, `deleted_at`, restauration, journal, `ON DELETE RESTRICT` | **A** |
| 8 | Tableau de bord | `/gestion` | 3 indicateurs, date + source, calcul SQL, mêmes totaux que les listes | **A** |
| 9 | Profil | `/profil` | Ancien mot de passe exigé, rôle non modifiable, préférences en BDD | **A** |
| 10 | Retour utilisateur | Flash, pages d'erreur, chargement, liste vide, notifications de commande | Erreur technique masquée, message qui reste, icône + texte | **B** (affichage) · **A** (notifications) |

### 0.5 Les 3 niveaux du cahier des charges → nos phases

| Niveau | Contenu exigé | Phases |
|---|---|---|
| **1 — Socle** | inscription, connexion, rôles, gestion des clients (liste, détail, formulaire, suppression) | 1 à 8 |
| **2 — Complet** | produits et commandes, tri, recherche, filtres, tableau de bord, profil | 9 à 14 |
| **3 — Avancé** | mot de passe oublié par e-mail, historique, corbeille, journal des actions | 15 à 17 |

> 🎯 On vise le **niveau 1 complet et propre** avant de commencer le niveau 2. Un niveau 1 parfait vaut mieux
> qu'un niveau 3 à moitié fini.

---

## PHASE 1 — Organiser le binôme [A+B]

### 1.1 Décisions communes
- [ ] **[A+B]** Choisir le nom du supermarché et le nom du projet → remplir l'en-tête de `Flightphp-Avancement-20260712.md`
- [ ] **[A+B]** Lire **ensemble** le cahier des charges et les 10 besoins fondamentaux
- [ ] **[A+B]** Valider le tableau des rôles (0.2) et le tableau des droits (2.3)
- [ ] **[A+B]** Se répartir les **pistes de recherche** (voir phase 2.4)

### 1.2 Dépôt Git et règles de travail
- [ ] **[A]** Ajouter ETU004250 comme collaborateur du dépôt GitHub (Settings → Collaborators)
- [ ] **[B]** Cloner le dépôt, lancer `composer install`, copier `app/config/config_sample.php` → `app/config/config.php`
- [ ] **[A+B]** Écrire les règles dans le `README.md` :
  - Une **branche par fonctionnalité** : `feat/auth`, `feat/catalogue`, `feat/panier`…
  - On ne pousse **jamais** directement sur `master` : on fusionne après relecture de l'autre membre
  - Messages de commit en français, à l'impératif : `Ajoute la pagination du catalogue`
  - `git pull` **avant** de commencer à travailler, `git push` à la fin de chaque séance
- [ ] **[A]** Vérifier le `.gitignore` : `vendor/`, `app/config/config.php`, `DATA-BASE/*.sqlite`, `public/uploads/*`, `app/log/*`

### 1.3 Environnement (chacun sur sa machine)
- [ ] **[A]** PHP ≥ 8.0, Composer, extension `pdo_sqlite` (vérifier avec `php -m`)
- [ ] **[B]** Idem — noter les versions dans le fichier d'avancement (étape 2)
- [ ] **[A+B]** Lancer `composer start` (= `php -S localhost:8000 -t public`) → la page *welcome* s'affiche
- [ ] **[A+B]** Lire **en entier** `bootstrap.php`, `config.php`, `services.php`, `routes.php`
- [ ] **[A+B]** Écrire en 3 lignes, dans le fichier d'avancement, le chemin d'une requête (navigateur → route → réponse)

> ✅ **Test** : chacun a la page d'accueil Flight sur sa machine, et chacun a poussé un commit sur une branche.

---

## PHASE 2 — Concevoir avant de coder [A+B]

### 2.1 Modèle de données (sur papier d'abord !)

Entités du cahier des charges : **User, Customer, Category, Product, Order, OrderLine** (+ **AuditLog** au niveau 3).

```
users 1───0..1 customers 1───* orders 1───* order_lines *───1 products *───1 categories
  │                              │
  │                              └──* order_status_history   (historique des statuts, niveau 3)
  ├──* notifications
  ├──* tokens            (vérification e-mail / mot de passe oublié)
  └──* audit_logs        (journal des actions, niveau 3)
login_attempts (indépendante : email + ip)
```

**Pourquoi séparer `users` et `customers` ?**
- `users` = **un compte** (e-mail, mot de passe, rôle). Un gestionnaire a un compte, mais il n'est pas client.
- `customers` = **une fiche client** (nom, téléphone, adresse de livraison). Un client qui commande par téléphone
  a une fiche **sans compte** (`user_id` NULL). Un client inscrit en ligne a une fiche **liée** à son compte.

**Pourquoi copier le prix et le nom du produit dans `order_lines` ?**
Le prix d'un produit **change** (promotion, inflation). Une commande passée le 3 décembre doit garder le prix du
3 décembre. Et si le produit est supprimé du catalogue, la commande doit toujours afficher son nom.

**Pourquoi stocker les montants en `INTEGER` (Ariary) ?**
Les nombres à virgule (`REAL`) donnent des erreurs d'arrondi (`0.1 + 0.2 ≠ 0.3`). L'Ariary n'a pas de centimes
utilisés : un entier suffit et les totaux sont exacts.

- [ ] **[A+B]** Dessiner le schéma (draw.io, dbdiagram.io ou papier photographié) → `docs/modele-donnees.png`
- [ ] **[A+B]** Lister pour chaque entité : attributs, types, clés, contraintes (livrable du cahier)

### 2.2 Cycle de vie d'une commande (à dessiner aussi)

```
                ┌──────────► annulee   (par le client si en_attente, par le gestionnaire avant livraison)
                │                       → le stock est REMIS
en_attente ──► confirmee ──► en_preparation ──► prete ──► livree
   ▲                                              │
   │                                  (retrait : le client vient chercher)
création : le stock est RÉSERVÉ (décrémenté)
```

- [ ] **[A+B]** Valider les transitions autorisées (ex. : on ne passe **pas** de `livree` à `en_attente`)
- [ ] **[B]** Coder plus tard ces transitions dans une **liste blanche** (phase 12.3)

### 2.3 Tableau des droits par rôle (à recopier dans le fichier d'avancement, étape 4)

| Action | Visiteur | Client | Gestionnaire | Admin |
|---|:-:|:-:|:-:|:-:|
| Voir le catalogue, chercher, filtrer | ✔ | ✔ | ✔ | ✔ |
| Remplir un panier | ✔ | ✔ | — | — |
| Passer une commande pour soi | — | ✔ | — | — |
| Voir **ses** commandes, annuler si « en attente » | — | ✔ | — | — |
| Gérer catégories, produits, stocks | — | — | ✔ | ✔ |
| Gérer les fiches clients | — | — | ✔ | ✔ |
| Voir toutes les commandes, changer le statut | — | — | ✔ | ✔ |
| Saisir une commande pour un client | — | — | ✔ | ✔ |
| Tableau de bord | — | — | ✔ | ✔ |
| Gérer les comptes et les rôles | — | — | — | ✔ |
| Corbeille (restaurer, supprimer définitivement) | — | — | — | ✔ |
| Journal des actions | — | — | — | ✔ |
| Modifier son profil | — | ✔ | ✔ | ✔ |

### 2.4 Note de recherche — répartition des pistes

Chaque piste : **3 à 5 lignes + au moins une source fiable** (doc officielle PHP, OWASP, MDN, W3C/WCAG…).
Fichier : `docs/note-de-recherche.md`. Chacun rédige ses pistes, **l'autre relit**.

| Piste (cahier des charges, section 4 et 6) | Qui |
|---|---|
| Comment stocker un mot de passe en sécurité ? Session ou jeton : quelle différence ? | **A** |
| Authentification et autorisation : quelle différence ? Où vérifier les droits ? | **A** |
| Où valider les données ? Comment éviter le double envoi ? | **A** |
| Suppression logique ou définitive ? Que devient une donnée liée ? | **A** |
| Quels indicateurs pour ce métier ? Quel graphique pour quelle donnée ? | **A** |
| Quelles modifications demandent une vérification supplémentaire ? | **A** |
| Que désigne un persona ? Que désigne un parcours utilisateur ? | **A** |
| Que désigne une route ? Comment traiter une adresse inexistante ? | **B** |
| Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ? | **B** |
| En quoi consiste le problème N+1 ? Comment réagir à un identifiant inexistant ? | **B** |
| Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ? | **B** |
| Comment organiser un menu ? Que montre un tri par cartes ? | **B** |
| Que contient une charte graphique ? Grille, espacement, hiérarchie typographique ? | **B** |
| Quel contraste minimal recommandé ? Quelle taille pour une zone tactile ? *(valeurs chiffrées → source obligatoire, ex. WCAG 2.2)* | **B** |
| Que désigne un design system ? Quels états dessiner pour un composant ? | **B** |
| Quels outils de maquette ? Comment tester avec peu d'utilisateurs ? | **A+B** |

- [ ] **[A]** Pistes A rédigées avec sources
- [ ] **[B]** Pistes B rédigées avec sources
- [ ] **[A+B]** Section « Points laissés ouverts » remplie (exigée par le cahier)

### 2.5 Design : comprendre l'utilisateur et maquetter
- [ ] **[A]** 2 **personas** : *Hery, 34 ans, commande le soir sur son téléphone* ; *Mme Rasoa, gestionnaire, prépare les commandes sur PC*
- [ ] **[A]** 2 **parcours utilisateur** : « commander un panier de courses » et « préparer une commande »
- [ ] **[B]** **Charte graphique** : 2 couleurs principales + couleurs d'état (succès, erreur, alerte), 1 ou 2 polices, échelle d'espacement (4, 8, 16, 24, 32 px)
- [ ] **[B]** **Maquettes** (Figma, Penpot ou papier) des écrans : accueil boutique, catalogue, fiche produit, panier,
      validation de commande, mes commandes, liste back-office, formulaire produit, détail commande, tableau de bord
- [ ] **[B]** Dessiner les **états** de chaque composant : normal, survol, focus, désactivé, erreur, chargement, vide
- [ ] **[A+B]** Mini-test : montrer la maquette du panier à 2 ou 3 camarades, noter ce qui bloque

> ✅ **Test** : le schéma de données, le tableau des droits et les maquettes sont dans `docs/` et poussés sur Git.

---

## PHASE 3 — La base de données SQLite

### 3.1 Arborescence
- [ ] **[A]** Créer l'arborescence ci-dessous (fichiers vides avec un commentaire `TODO`)

```
app/
├── controllers/
│   ├── BaseController.php
│   ├── AuthController.php              [A]
│   ├── ProfilController.php            [A]
│   ├── NotificationController.php      [A]
│   ├── boutique/                       (public + client)
│   │   ├── CatalogueController.php     [B]
│   │   ├── PanierController.php        [B]
│   │   └── CommandeClientController.php[B]
│   ├── gestion/                        (gestionnaire + admin)
│   │   ├── DashboardController.php     [A]
│   │   ├── CategoryController.php      [B]
│   │   ├── ProductController.php       [B]
│   │   ├── CustomerController.php      [A]
│   │   └── OrderController.php         [B]
│   └── admin/
│       ├── UserController.php          [A]
│       ├── CorbeilleController.php     [A]
│       └── JournalController.php       [A]
├── middlewares/                        [A]
│   ├── SecurityHeadersMiddleware.php   (existe déjà)
│   ├── AuthMiddleware.php · GuestMiddleware.php · CsrfMiddleware.php
│   ├── ClientMiddleware.php · GestionMiddleware.php · AdminMiddleware.php
├── models/
│   ├── UserModel.php · TokenModel.php · LoginAttemptModel.php        [A]
│   ├── CustomerModel.php · NotificationModel.php · AuditLogModel.php [A]
│   ├── CategoryModel.php · ProductModel.php · OrderModel.php         [B]
├── services/
│   └── CommandeService.php             [B]  (créer / annuler une commande + stock, en transaction)
├── utils/
│   ├── Auth.php · Csrf.php · Validator.php · Pagination.php · Mail.php [A]
│   ├── Flash.php · Panier.php                                          [B]
│   └── helpers.php   (e(), montant(), date_fr())                       [B]
└── views/
    ├── layout/        (layout.php, menu.php, flash.php, breadcrumb.php, pagination.php)  [B]
    ├── auth/          (connexion, inscription, mdp_oublie, mdp_reinitialiser)            [A]
    ├── boutique/      (accueil, catalogue, produit, panier, commander, mes_commandes, commande) [B]
    ├── gestion/
    │   ├── dashboard.php                [A]
    │   ├── categories/ (index, form)    [B]
    │   ├── produits/   (index, afficher, form)          [B]
    │   ├── clients/    (index, afficher, form)          [A]
    │   └── commandes/  (index, afficher, form)          [B]
    ├── admin/         (utilisateurs/, corbeille/, journal/)   [A]
    ├── profil/        (index.php)                     [A]
    ├── notifications/ (index.php)                     [A]
    └── errors/        (403.php, 404.php, 500.php)     [B]
DATA-BASE/
├── schema.sql      [A]
├── seed.sql        [B]
├── seed_masse.php  [B]
└── init.php        [A]  (crée DATA-BASE/supermarche.sqlite à partir des 2 scripts)
public/
├── css/style.css   [B]
├── js/app.js       [B]
└── uploads/produits/  [B]  (images des produits, non versionnées)
docs/               [A+B] (modèle de données, maquettes, note de recherche)
```

> 💡 **Namespaces** : `app\controllers\gestion\ProductController` ⇒ `app/controllers/gestion/ProductController.php`.
> Dossiers **en minuscules** comme dans le namespace.

### 3.2 `DATA-BASE/schema.sql` **[A]**

> ⚠️ **SQLite n'est pas MySQL** :
> - pas de type `ENUM` → on utilise `CHECK (statut IN (...))` ;
> - les clés étrangères sont **désactivées par défaut** → `PRAGMA foreign_keys = ON;` **à chaque connexion** (phase 4.2) ;
> - pas de `ON UPDATE CURRENT_TIMESTAMP` → `updated_at` est mis à jour **dans le code** du modèle ;
> - `CURRENT_TIMESTAMP` est en **UTC** → on convertit à l'affichage avec `date_fr()`.

```sql
PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    nom              TEXT NOT NULL,
    prenom           TEXT NOT NULL,
    email            TEXT NOT NULL UNIQUE COLLATE NOCASE,   -- Jean@x.mg = jean@x.mg
    mot_de_passe     TEXT NOT NULL,                          -- HASH password_hash, jamais en clair [Besoin 1]
    role             TEXT NOT NULL DEFAULT 'client'
                     CHECK (role IN ('client','gestionnaire','admin')),  -- décidé par le serveur [Besoin 2]
    email_verifie_at TEXT NULL,
    langue           TEXT NOT NULL DEFAULT 'fr',             -- préférences en BDD [Besoin 9]
    notif_email      INTEGER NOT NULL DEFAULT 1 CHECK (notif_email IN (0,1)),
    actif            INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),   -- compte désactivé par l'admin
    created_at       TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TEXT NULL,
    deleted_at       TEXT NULL                               -- suppression logique [Besoin 7]
);

CREATE TABLE customers (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id           INTEGER NULL UNIQUE REFERENCES users(id) ON DELETE RESTRICT, -- NULL = client sans compte (téléphone)
    nom               TEXT NOT NULL,
    prenom            TEXT NOT NULL,
    telephone         TEXT NOT NULL,
    email             TEXT NULL COLLATE NOCASE,
    adresse_livraison TEXT NULL,
    quartier          TEXT NULL,
    ville             TEXT NOT NULL DEFAULT 'Antananarivo',
    created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TEXT NULL,
    deleted_at        TEXT NULL
);

CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT NOT NULL UNIQUE COLLATE NOCASE,      -- « Épicerie », « Boissons », « Hygiène »…
    description TEXT NULL,
    ordre       INTEGER NOT NULL DEFAULT 0,               -- ordre d'affichage dans le menu
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TEXT NULL,
    deleted_at  TEXT NULL
);

CREATE TABLE products (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id  INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    reference    TEXT NOT NULL UNIQUE,                    -- ex. EPI-0001
    nom          TEXT NOT NULL,
    description  TEXT NULL,
    prix         INTEGER NOT NULL CHECK (prix > 0),       -- en Ariary, entier
    unite        TEXT NOT NULL DEFAULT 'piece'
                 CHECK (unite IN ('piece','kg','litre','paquet','sachet')),
    stock        INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),   -- le stock ne peut JAMAIS être négatif
    seuil_alerte INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0),
    image        TEXT NULL,                               -- nom du fichier dans public/uploads/produits/
    en_vente     INTEGER NOT NULL DEFAULT 1 CHECK (en_vente IN (0,1)), -- masqué du catalogue sans le supprimer
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TEXT NULL,
    deleted_at   TEXT NULL
);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_nom      ON products(nom);

CREATE TABLE orders (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    numero            TEXT NULL UNIQUE,                   -- CMD-2026-000123, calculé après l'INSERT
    customer_id       INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    saisie_par        INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT, -- le client lui-même ou le gestionnaire
    statut            TEXT NOT NULL DEFAULT 'en_attente'
                      CHECK (statut IN ('en_attente','confirmee','en_preparation','prete','livree','annulee')),
    mode_reception    TEXT NOT NULL CHECK (mode_reception IN ('livraison','retrait')),
    adresse_livraison TEXT NULL,                          -- COPIE de l'adresse au moment de la commande
    frais_livraison   INTEGER NOT NULL DEFAULT 0 CHECK (frais_livraison >= 0),
    total             INTEGER NOT NULL CHECK (total >= 0), -- calculé PAR LE SERVEUR, jamais lu dans le formulaire
    commentaire       TEXT NULL,
    jeton_envoi       TEXT NOT NULL UNIQUE,               -- 2e barrière contre le double envoi [Besoin 6]
    created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TEXT NULL,
    deleted_at        TEXT NULL
);
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_statut   ON orders(statut, created_at);

CREATE TABLE order_lines (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER NOT NULL REFERENCES orders(id)   ON DELETE RESTRICT,
    product_id     INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    libelle        TEXT    NOT NULL,                      -- COPIE du nom du produit
    prix_unitaire  INTEGER NOT NULL CHECK (prix_unitaire > 0), -- COPIE du prix au moment de la commande
    quantite       INTEGER NOT NULL CHECK (quantite > 0),
    sous_total     INTEGER NOT NULL,                      -- prix_unitaire × quantite
    UNIQUE (order_id, product_id)                         -- un produit = une seule ligne par commande
);

CREATE TABLE order_status_history (                     -- niveau 3 : historique [Besoin 5]
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    ancien_statut  TEXT NULL,
    nouveau_statut TEXT NOT NULL,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    commentaire    TEXT NULL,
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE tokens (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type       TEXT NOT NULL CHECK (type IN ('verification_email','reset_mdp')),
    token_hash TEXT NOT NULL,                             -- hash('sha256', $token), pas le token
    expire_at  TEXT NOT NULL,                             -- un jeton a TOUJOURS une expiration [Besoin 1]
    utilise_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE login_attempts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT NOT NULL COLLATE NOCASE,
    ip         TEXT NOT NULL,
    reussie    INTEGER NOT NULL CHECK (reussie IN (0,1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_login_attempts ON login_attempts(email, created_at);

CREATE TABLE notifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message    TEXT NOT NULL,
    lien       TEXT NULL,
    lu_at      TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE audit_logs (                               -- niveau 3 : journal des actions
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    action      TEXT NOT NULL,                          -- 'suppression', 'restauration', 'changement_role', 'annulation'…
    table_cible TEXT NOT NULL,
    cible_id    INTEGER NOT NULL,
    details     TEXT NULL,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
```

- [ ] **[A]** Écrire `schema.sql` en lisant **chaque commentaire** (chacun correspond à un piège du cours)
- [ ] **[A]** Écrire `DATA-BASE/init.php` : supprime l'ancien fichier `.sqlite`, exécute `schema.sql` puis `seed.sql`
      (`$pdo->exec(file_get_contents(...))`). Commande : `php DATA-BASE/init.php`

### 3.3 `DATA-BASE/seed.sql` **[B]**
- [ ] **[B]** 1 admin, 1 gestionnaire, 4 clients avec compte + 2 clients sans compte (commande téléphonique)
- [ ] **[B]** 6 catégories (Épicerie, Boissons, Produits frais, Hygiène, Entretien, Bébé), ~40 produits réalistes
      (riz 1 kg, huile 1 L, savon, lait…), dont 3 **sous le seuil d'alerte** et 1 **en rupture** (stock = 0)
- [ ] **[B]** ~15 commandes réparties sur les 30 derniers jours, **tous les statuts** représentés, dont 1 annulée
- [ ] **[B]** Mots de passe : **jamais** en clair. `php -r "echo password_hash('Admin123!', PASSWORD_DEFAULT);"`
- [ ] **[B]** `DATA-BASE/seed_masse.php` : insère **5 000 produits** pour tester la pagination [Besoin 4]

> ✅ **Test** (avec `sqlite3 DATA-BASE/supermarche.sqlite` ou l'extension VS Code *SQLite Viewer*) :
> - `SELECT statut, COUNT(*) FROM orders GROUP BY statut;` → tous les statuts apparaissent ✔
> - `PRAGMA foreign_keys = ON; DELETE FROM categories WHERE id = 1;` → **refusé** (RESTRICT). C'est voulu ✔
> - `UPDATE products SET stock = -1 WHERE id = 1;` → **refusé** (CHECK) ✔

---

## PHASE 4 — Brancher Flight à SQLite et à la session [A]

### 4.1 `app/config/config.php`
- [ ] **[A]** Section `database` : `'file_path' => __DIR__ . '/../../DATA-BASE/supermarche.sqlite'`
- [ ] **[A]** `date_default_timezone_set('Indian/Antananarivo');`
- [ ] **[A]** Section applicative :
```php
'app' => [
    'nom'                      => 'Mon Supermarché',
    'session_duree_inactivite' => 1800,  // 30 min [Besoin 1]
    'tentatives_max'           => 5,
    'tentatives_fenetre_min'   => 15,
    'par_page'                 => 12,    // 12 cartes produit = grille 4×3 ou 3×4
    'frais_livraison'          => 3000,  // Ar
    'commande_minimum'         => 5000,  // Ar
    'quantite_max_par_ligne'   => 50,
],
```
- [ ] **[A]** Vérifier que `config.php` est **ignoré** par Git (`git check-ignore -v app/config/config.php`) [Besoin 1]
- [ ] **[A]** Mettre les **mêmes clés** (sans secrets) dans `config_sample.php` pour que B puisse le copier

### 4.2 `app/config/services.php`
- [ ] **[A]** Décommenter la partie SQLite : `$dsn = 'sqlite:' . $config['database']['file_path'];`
- [ ] **[A]** Décommenter `$app->register('db', $pdoClass, [...])`
- [ ] **[A]** **Juste après** : activer les clés étrangères **pour chaque requête** :
      `$app->db()->runQuery('PRAGMA foreign_keys = ON');` (sinon les `RESTRICT` ne servent à rien !)
- [ ] **[A]** `$app->set('config', $config);`
- [ ] **[A]** Session sécurisée : `session_set_cookie_params(['lifetime' => 0, 'httponly' => true, 'samesite' => 'Lax']); session_start();`

### 4.3 Les méthodes de `PdoWrapper` à connaître (A **et** B)
| Méthode | Renvoie | Exemple |
|---|---|---|
| `fetchAll($sql, $params)` | tableau de lignes | liste des produits |
| `fetchRow($sql, $params)` | une ligne | détail d'un produit |
| `fetchField($sql, $params)` | une valeur | `SELECT COUNT(*)` |
| `runQuery($sql, $params)` | `PDOStatement` | `INSERT`, `UPDATE` (→ `->rowCount()`) |
| `lastInsertId()` | id inséré | après un `INSERT` |

> ⚠️ **Toujours** des `?` + tableau de paramètres. **Jamais** `"... WHERE id = $id"` (injection SQL).

> ✅ **Test** : route temporaire `/test-bdd` qui affiche 3 produits. Puis la **supprimer**.
> ⚠️ Piège Flight : une route qui **renvoie `true`** passe à la suivante → 404. Ne rien renvoyer.

> 💡 **Ce qui a été fait en phase 4** (à lire par les **deux** membres avant d'écrire un modèle) :
> - **Options PDO** dans `services.php` : erreurs en exceptions, `FETCH_ASSOC` par défaut, vraies requêtes préparées
>   (`LIMIT ? OFFSET ?` fonctionne avec des entiers).
> - **Base absente** : SQLite est ouvert avec `SQLITE_OPEN_READWRITE`, donc **sans jamais créer** de fichier.
>   Sans ça, une base **vide** était créée en silence. Si l'erreur « unable to open database file » apparaît : `php DATA-BASE/init.php`.
> - `PRAGMA foreign_keys = ON` et `PRAGMA busy_timeout = 5000` sont exécutés **à chaque connexion** (rappel de `register()`). Testé : supprimer une catégorie qui a des produits → refusé.
> - **Pièges de `PdoWrapper` (Flight 3.17)** :
>   - `fetchRow()` **ajoute `LIMIT 1`** à la requête s'il n'y en a pas. Donc **jamais** `fetchRow()` / `fetchField()` pour un `PRAGMA` : utiliser `runQuery(...)->fetchColumn()`.
>   - `fetchRow()` sans résultat renvoie une **`Collection` vide**, pas `null`. Dans un modèle : `return count($ligne) ? $ligne->getData() : null;`
>   - `fetchAll()` renvoie un tableau de `Collection` : `$ligne['nom']` marche, mais pour passer un vrai tableau à une vue, `->getData()`.
> - **Session** : cookie `tsena_session`, `HttpOnly`, `SameSite=Lax`, `Secure` seulement en HTTPS, `use_strict_mode`. Démarrée dans `services.php`, jamais en ligne de commande.
> - **Config accessible partout** : `$app->get('config')['app']['par_page']`. Nom de l'application : `Tsena` (comme les maquettes).

---

## PHASE 5 — Les utilitaires

Petites classes `static` dans `app/utils/`, namespace `app\utils`.

### 5.1 `Flash.php` **[B]** [Besoin 10]
- [ ] **[B]** `ajouter(string $type, string $message): void` (`succes`, `erreur`, `info`, `alerte`)
- [ ] **[B]** `recuperer(): array` → renvoie **puis efface**
> 💡 Pattern **PRG** (*Post → Redirect → Get*) : après un POST réussi, on redirige ; F5 ne renvoie pas le formulaire.

### 5.2 `Csrf.php` **[A]** [Besoins 6 et 7]
- [ ] **[A]** `jeton()`, `champ()` (`<input type="hidden" name="_csrf">`), `verifier(?string $jeton)` avec `hash_equals`

### 5.3 `Validator.php` **[A]** [Besoin 6]
- [ ] **[A]** Méthodes chaînables avec une erreur **par champ** : `requis`, `email`, `min`, `max`, `entier`, `positif`,
      `entre($champ, $min, $max)`, `date`, `dansListe`, `identique`, `telephone` (format malgache : `03X XX XXX XX`)
- [ ] **[A]** `estValide()`, `erreurs()`, `valeurs()` (renvoie seulement les champs validés)
> 💡 Messages **précis** : « Le prix doit être un nombre entier positif (en Ariary) », pas « Formulaire invalide ».

### 5.4 `Auth.php` **[A]** [Besoins 1 et 2]
- [ ] **[A]** `connecter(array $u)` → `session_regenerate_id(true)` puis stocke **uniquement l'id** + `derniere_activite`
- [ ] **[A]** `deconnecter()`, `id()`, `utilisateur()` (relu **en BDD**, cache statique), `role()`
- [ ] **[A]** `estClient()`, `estGestionnaire()` (vrai pour gestionnaire **et** admin), `estAdmin()`
- [ ] **[A]** `customerId(): ?int` → la fiche client liée au compte connecté (pour le panier et les commandes)
- [ ] **[A]** `sessionExpiree(int $duree): bool`

### 5.5 `Pagination.php` **[A]** [Besoin 4]
- [ ] **[A]** `__construct(int $total, int $page, int $parPage)`, `offset()`, `nbPages()`, `page()` (bornée)
- [ ] **[A]** `lien(int $page, array $query)` → garde les filtres (`http_build_query`)

### 5.6 `Panier.php` **[B]** — le panier vit dans la session
- [ ] **[B]** Format : `$_SESSION['panier'] = [product_id => quantite, ...]` — **seulement des id et des quantités**,
      **jamais de prix** (le prix est toujours relu en BDD) [piège « données envoyées par le client »]
- [ ] **[B]** `ajouter(int $id, int $qte)`, `modifier(int $id, int $qte)` (0 = retirer), `retirer(int $id)`, `vider()`,
      `contenu(): array`, `nbArticles(): int` (pour le badge 🛒 du menu)

### 5.7 `helpers.php` **[B]**
- [ ] **[B]** `e($v)` (= `htmlspecialchars`), `montant(int $ar)` → « 12 500 Ar », `date_fr($utc)` → « 06/12/2026 14:30 »
      (convertit l'UTC de SQLite vers `Indian/Antananarivo`), `libelle_statut($statut)` → « En préparation »
- [ ] **[B]** Charger le fichier avec `require` dans `bootstrap.php`

> 🔁 **Relecture croisée** : B relit `Auth`, `Csrf`, `Validator` ; A relit `Flash`, `Panier`, `helpers`.

> 💡 **Ce qui a été fait en phase 5 (partie A)** — mode d'emploi pour B, testé (59 tests) :
> - **`Csrf`** : `Csrf::champ()` dans chaque `<form method="post">`. `verifier()` refuse un jeton absent, faux ou envoyé en tableau.
>   `renouveler()` est appelé par `Auth` à la connexion (nouveau jeton).
> - **`Validator`** : `new Validator($donnees, ['prix' => 'Le prix'])` puis les règles en chaîne.
>   - Sauf `requis()`, une règle **ignore un champ vide** (champ facultatif). Une seule erreur par champ (la première).
>   - `date('mois', 'Y-m')` accepte un mois même le 31 du mois (préfixe `!`) ; `date('jour')` refuse « 2026-02-31 ».
>   - `telephone()` accepte `034 12 345 67`, `0341234567`, `+261 34 12 345 67` ; refuse les fixes `020…`.
>   - `valeurs()` = **liste blanche** : seulement les champs passés dans une règle, sans espaces autour, `''` → `null`,
>     téléphone remis au format `034 12 345 67`. Un `role=admin` ajouté au formulaire n'y est **jamais**.
>     ⚠️ Ne **pas** y prendre les mots de passe (les espaces y sont retirés).
>   - `ajouterErreur('email', 'Cet e-mail est déjà utilisé.')` pour une règle vérifiée en base ; `ancienne('nom')` pour ré-afficher la saisie.
> - **`Auth`** : la session ne contient **que** `utilisateur_id` et `derniere_activite`. `Auth::utilisateur()` relit le compte en base
>   (1 requête par page, avec `customer_id`) via `UserModel::trouverPourSession()`. Compte supprimé ou désactivé (`actif = 0`) → plus connecté.
>   `estGestionnaire()` est vrai pour le gestionnaire **et** l'admin. `customerId()` = fiche client (null pour le personnel) → **à utiliser pour le panier et les commandes**.
> - **`Pagination`** : `new Pagination($total, (int) ($query['page'] ?? 1), $parPage)` ; page **bornée** (`?page=-4` → 1, `?page=99999` → dernière).
>   `premier()` / `dernier()` pour « 25–36 sur 5 041 », `pages()` → `[1, null, 5, 6, 7, 8, 9, null, 20]` (`null` = « … ») pour `layout/pagination.php`.
>   `lien(3, $query, '/catalogue')` garde les filtres, retire les vides, pas de `page=` pour la page 1.
> - **`Mail`** : `Mail::envoyer()` écrit dans `app/log/mails.log` (non versionné). `Mail::lienAbsolu('/reinitialiser/…')`
>   utilise `url_site` de `config.php`, **jamais** l'en-tête `Host` (sinon un pirate ferait pointer le lien vers son site).

---

## PHASE 6 — Layout, navigation et erreurs [B] [Besoins 3 et 10]

### 6.1 `BaseController`
- [ ] **[B]** `protected function afficher(string $vue, array $donnees, string $titre, array $ariane = [])`
      → rend la vue dans `$contenu`, puis `layout/layout`. **Tous** les contrôleurs en héritent.

### 6.2 Layouts
- [ ] **[B]** `layout/layout.php` : HTML5, `lang="fr"`, `<meta name="viewport">`, CSS, menu, fil d'Ariane, flash, `<?= $contenu ?>`,
      `<script src="/js/app.js" nonce="<?= Flight::get('csp_nonce') ?>">`
      > ⚠️ La **CSP** du `SecurityHeadersMiddleware` bloque les scripts sans `nonce` et les CDN :
      > télécharger les librairies (ex. Chart.js) dans `public/js/`.

### 6.3 `layout/menu.php` — **un menu par rôle** [piège besoin 3]
- [ ] **[B]** **Visiteur** : Accueil · Catalogue (catégories) · 🛒 Panier (nombre) · Connexion · Inscription
- [ ] **[B]** **Client** : Accueil · Catalogue · 🛒 Panier · Mes commandes · 🔔 Notifications · Profil · Déconnexion
- [ ] **[B]** **Gestionnaire** : Tableau de bord · Commandes · Produits · Catégories · Clients · 🔔 · Profil · Déconnexion
- [ ] **[B]** **Admin** : comme gestionnaire + Comptes · Corbeille · Journal
- [ ] **[B]** Lien de la page courante mis en évidence (`aria-current="page"`)
- [ ] **[B]** Barre de recherche produits dans l'en-tête de la boutique (formulaire GET vers `/catalogue?q=`)

### 6.4 `layout/flash.php`, `breadcrumb.php`, `pagination.php`
- [ ] **[B]** Flash : **icône + texte + couleur**, bouton « × », **pas** de disparition automatique rapide, `role="alert"`
- [ ] **[B]** Fil d'Ariane : `Accueil › Épicerie › Riz blanc 1 kg` (le dernier n'est pas un lien)
- [ ] **[B]** Pagination réutilisable + « 1–12 sur 5 000 produits »

### 6.5 Pages d'erreur
- [ ] **[B]** `notFound` → `errors/404.php` (« Cette page n'existe pas » + liens vers l'accueil et le catalogue)
- [ ] **[B]** `error` → **logguer** dans `app/log/`, afficher `errors/500.php` **sans layout**, message humain + **code d'incident**.
      Jamais le message PDO à l'écran [piège besoin 10]
- [ ] **[B]** `errors/403.php` (« Vous n'avez pas accès à cette page »)

### 6.6 `public/css/style.css` et `public/js/app.js` (premiers éléments)
- [ ] **[B]** Appliquer la charte (variables CSS : `--couleur-primaire`, `--espace-2`…)
- [ ] **[B]** Contraste du texte **≥ 4.5:1** et zones cliquables suffisantes (valeurs + source dans la note de recherche)
- [ ] **[B]** Responsive : grille de cartes produit 1 colonne sur mobile, 3–4 sur PC ; tableaux qui défilent horizontalement

> ✅ **Test** : `/nimporte-quoi` → 404 avec liens ; le menu change quand on se connecte avec chaque rôle (après phase 7).

> 💡 **Ce qui a été fait en avance par A pour la phase 6** (pour que les pages de A soient fidèles à `design/`) :
> - **Deux mises en page, copies des maquettes** : `layout/layout.php` (boutique : `entete.php` = ShopHeader,
>   `pied.php` = ShopFooter) et `layout/gestion.php` (barre latérale `menu.php` = GestionSidebar, fond `#F7F7F7`).
>   `BaseController::afficher()` choisit **seule** la bonne (`app\utils\MiseEnPage::choisir()`) : `/gestion` et `/admin`
>   (et `/profil`, `/notifications` pour le personnel) → gestion ; tout le reste → boutique. **B n'a rien à faire** :
>   ses pages produits, catégories, commandes, catalogue, panier prendront la bonne mise en page.
> - Page plein écran (sans le bloc de 1200 px, comme Connexion ou l'accueil) : `protected bool $pleinePage = true;` dans le contrôleur.
> - **Fil d'Ariane** : `afficher()` passe `$ariane` à la vue, qui inclut `layout/breadcrumb.php` **au-dessus de son h1**
>   dans `<div class="titre-page">` (comme dans les maquettes). **Messages flash** : `layout/flash.php` (icône SVG + texte
>   + couleur), inclus par la vue sous le titre ; sinon la mise en page les affiche en haut.
> - **Polices** Inter et Poppins servies par le site (`public/fonts/`, licences OFL jointes) : la CSP bloque Google Fonts.
> - `style.css` (base, en-tête, pied, barre latérale, pages de compte, messages) et `gestion.css` (tableaux, filtres,
>   badges, fiches, formulaires du back-office) : **réutiliser ces classes** plutôt que d'en recréer.
> - Page 403 : `MiseEnPage::pageSimple()` (utilisée par les middlewares). `provisoire.php` et `provisoire.css` sont supprimés.
> - **Reste à B** : `app.js` (avec `nonce`, `data-confirmer`, bouton « × » des messages), pages 404/500, `pagination.php`,
>   liens Épicerie/Boissons/Produits frais du pied de page vers le filtre de catégorie, infos du magasin (`[CROCHETS]`).

---

## PHASE 7 — Authentification [A] [Besoin 1]

### 7.1 `models/UserModel.php`
- [ ] **[A]** `trouverParEmail()` (seul endroit, avec `motDePasseHash()`, qui lit le hash)
- [ ] **[A]** `trouverParId()` → **liste les colonnes**, sans `mot_de_passe` [piège besoin 5]
- [ ] **[A]** `creerClient(array $d): int` → **dans une transaction** : `INSERT INTO users` avec `role = 'client'`
      **écrit en dur dans le SQL**, puis `INSERT INTO customers` lié (`user_id`) avec nom, prénom, téléphone
- [ ] **[A]** `marquerEmailVerifie()`, `changerMotDePasse()`

### 7.2 `LoginAttemptModel.php` et `TokenModel.php`
- [ ] **[A]** `enregistrer(email, ip, reussie)`, `nbEchecsRecents(email, minutes)`
      → SQLite : `created_at > datetime('now', ?)` avec le paramètre `'-15 minutes'`
- [ ] **[A]** `TokenModel::creer()` (renvoie le token en clair, stocke `hash('sha256', ...)`), `valider()`, `marquerUtilise()`

### 7.3 `AuthController.php`
| Méthode | Route | Ce qu'elle fait |
|---|---|---|
| `formConnexion()` / `connexion()` | GET/POST `/connexion` | algorithme ci-dessous |
| `deconnexion()` | **POST** `/deconnexion` | vide la session (⚠️ **le panier est perdu** : c'est un choix à noter) |
| `formInscription()` / `inscription()` | GET/POST `/inscription` | nom, prénom, téléphone, e-mail, mot de passe ×2 → crée compte + fiche client |
| `verifierEmail($token)` | GET `/verifier-email/@token` | |
| `formMdpOublie()` / `mdpOublie()` | GET/POST `/mot-de-passe-oublie` | niveau 3 — message **toujours** identique |
| `formReinitialiser()` / `reinitialiser()` | GET/POST `/reinitialiser/@token` | niveau 3 |

**Algorithme de `connexion()`** :
```
1. Lire email + mot_de_passe
2. Si nbEchecsRecents(email, 15) >= 5 → « Trop de tentatives, réessayez dans 15 minutes »
3. $user = trouverParEmail(email)
4. Si !$user OU !password_verify(...) OU compte désactivé :
       enregistrer(email, ip, false) ; « E-mail ou mot de passe incorrect »  ← MÊME message [piège]
5. enregistrer(email, ip, true) ; Auth::connecter($user)
6. Si une page était demandée (ex. /commander) → y retourner (seulement un chemin du site !)
   Sinon : client → / ; gestionnaire/admin → /gestion
```

> 💡 **Le panier survit à la connexion** : `session_regenerate_id(true)` garde le contenu de `$_SESSION`.
> Un visiteur remplit son panier, clique « Commander », se connecte, et retrouve son panier. ✔ À tester !

> 💡 **E-mails** : écrire les liens dans `app/log/mails.log` (classe `Mail`) et les afficher en flash `info` en développement.

### 7.4 Vues `auth/*.php`
- [ ] **[A]** `type="email"`, `type="tel"`, `type="password"`, `autocomplete` adapté
- [ ] **[A]** `<?= Csrf::champ() ?>` dans **chaque** formulaire POST
- [ ] **[A]** Erreurs **sous chaque champ**, valeurs ré-affichées (sauf mots de passe), tout passe par `e()`

> ✅ **Test** :
> - Inscription → en BDD, le mot de passe commence par `$2y$`, et une ligne `customers` est liée ✔
> - 6 mauvais mots de passe → blocage ✔ ; e-mail inconnu et mauvais mot de passe → **même** message ✔
> - Ajouter `role=admin` au formulaire d'inscription avec l'inspecteur → compte **client** quand même ✔

> 💡 **Ce qui a été fait en phase 7** (A) — tout est testé dans le serveur :
> - Routes dans `routes.php` : groupe `[SecurityHeadersMiddleware, CsrfMiddleware]` ; tokens contraints `@token:[a-f0-9]{64}`.
>   Les routes d'exemple de Flight (`welcome`, `/hello-world`, `/api/users`) ont été retirées.
> - Pages **provisoires** `/` (→ B, phase 11) et `/gestion` (→ A, phase 13) : les redirections après connexion y mènent.
> - Liens d'e-mail : `app/log/mails.log` + flash `info` si `'afficher_liens_mail' => true` dans `config.php` (**recopier config_sample.php**).
> - Jetons (vérification 24 h, réinitialisation 1 h) : à usage unique ; un nouveau lien « mot de passe oublié » annule les précédents.
> - Mot de passe : 8 caractères minimum et 72 octets maximum (limite de bcrypt) ; `password_needs_rehash` à la connexion.
> - Vues : `_champ.php` (libellé + champ + erreur reliée par `aria-describedby`) et `_illustration.php` (SVG de la maquette).
> - ⚠️ **Écrits en avance pour B** (à reprendre, ne pas recréer) : `Flash`, `e()` dans `helpers.php`, `BaseController`
>   (`afficher()`, `champ()`, `config()`), `layout/provisoire.php` + `public/css/provisoire.css` (à supprimer quand
>   `layout/layout.php` existe : changer `BaseController::LAYOUT`). `CsrfMiddleware` (phase 8) est aussi déjà fait.

---

## PHASE 8 — Autorisation [A] [Besoin 2]

### 8.1 Middlewares
- [ ] **[A]** `AuthMiddleware` : non connecté → retient la page demandée (GET) + redirect `/connexion` ; session expirée → déconnexion + flash
- [ ] **[A]** `GuestMiddleware` : connecté → renvoyé vers son espace
- [ ] **[A]** `ClientMiddleware` : rôle ≠ `client` → 403
- [ ] **[A]** `GestionMiddleware` : rôle ∉ {`gestionnaire`, `admin`} → 403
- [ ] **[A]** `AdminMiddleware` : rôle ≠ `admin` → 403
- [ ] **[A]** `CsrfMiddleware` : tout `POST` sans jeton valide → 403 « Formulaire expiré, rechargez la page »

### 8.2 Organisation de `routes.php` — **les groupes protègent toutes les routes**
```php
$router->group('', function (Router $router) {

    // --- Boutique publique (tout le monde) : accueil, catalogue, fiche produit, panier ---

    // --- Visiteurs seulement : connexion, inscription, mot de passe oublié ---
    $router->group('', function (Router $router) { /* ... */ }, [GuestMiddleware::class]);

    // --- Connecté (tous rôles) : profil, notifications, déconnexion ---
    $router->group('', function (Router $router) {

        $router->group('', function (Router $router) {          // client
            /* /commander, /mes-commandes... */
        }, [ClientMiddleware::class]);

        $router->group('/gestion', function (Router $router) {  // gestionnaire + admin
            /* dashboard, produits, catégories, clients, commandes */
        }, [GestionMiddleware::class]);

        $router->group('/admin', function (Router $router) {    // admin seul
            /* comptes, corbeille, journal */
        }, [AdminMiddleware::class]);

    }, [AuthMiddleware::class]);

}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);
```
- [ ] **[A]** Mettre en place cette structure ; **supprimer** les routes d'exemple de Flight (`/hello-world`, `/api/users`)
      qui ne sont protégées par rien [piège « route oubliée »]

### 8.3 Propriété des données [piège « accès aux données d'autrui par l'id »]
- [ ] **[A]** Côté client, **aucune** route ne prend un id de client : `/mes-commandes`, pas `/clients/5/commandes`
- [ ] **[A]** `/mes-commandes/@id` : le modèle vérifie **dans le SQL** que la commande appartient au client connecté :
      `... JOIN customers c ON c.id = o.customer_id WHERE o.id = ? AND c.user_id = ?` → sinon **404** (pas 403 : on ne révèle pas qu'elle existe)

> ✅ **Test** :
> - Client connecté → `/gestion/produits` → 403 ✔ ; gestionnaire → `/admin/comptes` → 403 ✔
> - Déconnecté → `/mes-commandes` → connexion, puis retour sur `/mes-commandes` ✔
> - Client A ouvre `/mes-commandes/<id d'une commande du client B>` → 404 ✔
> - Supprimer le champ `_csrf` avec l'inspecteur → 403 ✔

> 💡 **Ce qui a été fait en phase 8** (A) — tout est testé dans le serveur :
> - `BaseMiddleware` : parent commun avec `rediriger()` et `interdire()` (page 403). ⚠️ Dans Flight, un middleware qui
>   renvoie `false` produit un 403 « Forbidden » brut qui **écrase une redirection** : on arrête avec `halt()`.
> - `AuthMiddleware` : retient la page demandée (GET seulement) dans `$_SESSION['url_apres_connexion']` ;
>   session inactive depuis `session_duree_inactivite` → déconnexion + flash ; compte désactivé en cours de session → idem.
> - `GuestMiddleware` renvoie un connecté vers `/gestion` (personnel) ou `/` (client).
> - `routes.php` suit la structure 8.2 ; les routes d'exemple de Flight et `ApiExampleController` / `welcome.php` sont supprimés.
>   `/verifier-email/@token` est **hors** du groupe visiteurs (le lien doit marcher connecté ou non).
> - **Pour B (phase 12)** : `OrderModel::trouverPourClient($id, Auth::id())` est écrit (propriété vérifiée dans le SQL) →
>   `null` = 404. Mettre les routes `/commander`, `/mes-commandes…` dans le groupe `ClientMiddleware` déjà prêt.
> - La page 403 utilise la mise en page provisoire : B la remplacera par la vue `errors/403` (TODO dans `BaseMiddleware`).

> 🎯 **Fin du niveau 1 (avec la phase 9)** : faire le point avec le fichier d'avancement, étapes 1 à 7.

---

## PHASE 9 — Les clients (Customer) : le modèle CRUD de référence [A] [Besoins 4, 5, 6] — *Niveau 1*

C'est la première entité **de bout en bout**. B s'en inspirera pour les produits : **A la termine et la fait relire à B en premier.**

### 9.1 `CustomerModel.php`
- [ ] **[A]** `construireWhere(array $filtres): array` → `[$sql, $params]`, partagé par `lister` et `compter`
      Filtres : `q` (nom, prénom, téléphone, e-mail), `ville`, `compte` (`avec` / `sans` compte en ligne)
- [ ] **[A]** `lister($filtres, $tri, $sens, $limite, $offset)` — tri par **liste blanche** :
```php
$colonnes = ['nom', 'ville', 'created_at', 'nb_commandes', 'total_achats'];
if (!in_array($tri, $colonnes, true)) { $tri = 'nom'; }
$sens = strtoupper($sens) === 'DESC' ? 'DESC' : 'ASC';
// ORDER BY $tri $sens, c.id  LIMIT (int)$limite OFFSET (int)$offset
```
- [ ] **[A]** Nombre de commandes et total des achats **sans N+1** : une sous-requête agrégée en `LEFT JOIN`
      `(SELECT customer_id, COUNT(*) nb, SUM(total) total FROM orders WHERE statut <> 'annulee' GROUP BY customer_id)`
- [ ] **[A]** `compter($filtres)` (même WHERE !), `trouver($id)`, `creer()`, `modifier()` (met `updated_at`)

### 9.2 `gestion/CustomerController.php`
| Méthode | Route |
|---|---|
| `index()` | GET `/gestion/clients` |
| `creer()` / `enregistrer()` | GET `/gestion/clients/nouveau` · POST `/gestion/clients` |
| `afficher($id)` | GET `/gestion/clients/@id:[0-9]+` → 404 si inexistant |
| `editer($id)` / `mettreAJour($id)` | GET/POST `/gestion/clients/@id/modifier` |
| `supprimer($id)` | POST `/gestion/clients/@id/supprimer` (phase 15) |

> ⚠️ Déclarer `/gestion/clients/nouveau` **avant** `/gestion/clients/@id`, ou contraindre l'id avec `:[0-9]+`.

### 9.3 Vues `gestion/clients/`
- [ ] **[A]** `index.php` : filtres en **GET** (dans l'URL), en-têtes triables ▲▼, badge « Compte en ligne » (texte, pas que couleur),
      message **liste vide** + « Réinitialiser les filtres », pagination
- [ ] **[A]** `afficher.php` : coordonnées, **dernières commandes** (une requête), total des achats, actions
      (Modifier · **Saisir une commande** · Supprimer), « ← Retour à la liste » qui garde les filtres
- [ ] **[A]** `form.php` : un seul formulaire créer/modifier, `<fieldset>` Identité / Coordonnées / Livraison, saisie conservée après erreur

> ✅ **Test** :
> - Trier par « total des achats », page 2, filtre « sans compte » → l'URL contient tout, F5 garde tout ✔
> - `/gestion/clients/999999` → 404 ✔ ; `&tri=nom;DROP TABLE customers` → tri par défaut ✔
> - Téléphone invalide → erreur **sous** le champ, les autres valeurs sont toujours là ✔

> 💡 **Ce qui a été fait en phase 9** (A) — modèle à suivre pour les produits, testé dans le serveur :
> - ⚠️ L'action « fiche » s'appelle **`voir($id)`** et non `afficher($id)` : `afficher()` est déjà la méthode de rendu
>   de `BaseController` (même nom = erreur fatale). Faire pareil dans `ProductController`.
> - `CustomerModel::TRIS` : clé de l'URL → expression SQL ; `TRI_DEFAUT`. Le contrôleur ramène aussi chaque paramètre
>   GET (`q`, `ville`, `compte`, `tri`, `sens`, `page`) à une valeur permise avant de l'utiliser.
> - Recherche : `LIKE … ESCAPE ''` (un `%` tapé est cherché tel quel) ; le téléphone est aussi comparé sans espaces.
> - Nb de commandes (toutes) et total des achats (hors annulées) en **une** sous-requête `LEFT JOIN` (pas de N+1).
> - « ← Retour à la liste » : la dernière URL de la liste est gardée en session (`clients_retour`).
> - Formulaire refusé → statut **422** + bandeau « N champs à corriger » + erreurs sous les champs.
> - `creer()` / `modifier()` n'écrivent que les colonnes de `CHAMPS` : un `user_id` ajouté au formulaire est ignoré.
> - **Écrits pour B** dans `helpers.php` : `montant()` (« 241 600 Ar »), `date_fr($utc, $avecHeure)` (UTC → heure de
>   Madagascar), `statut_commande($statut)` → `[libellé, classe CSS]`.
> - `public/css/gestion.css` : classes du back-office (`.filtres`, `.segments`, `.tableau`, `.tri`, `.pagination`,
>   `.carte`, `.chiffre`, `.badge-statut`, `.statut-*`, `.champ-cadre`, `.grille-champs`…) d'après les maquettes.
>   À charger dans `layout/layout.php` ; la barre latérale `GestionSidebar` reste à faire dans le layout (B).
> - Liens déjà en place vers des pages à venir : `/gestion/commandes/nouvelle?client=@id` (12.3),
>   `/gestion/commandes?client=@id` et `/gestion/commandes/@id` (B, phase 12) — le filtre `client` est attendu.

---

## PHASE 10 — Catalogue : catégories et produits (back-office) [B] [Besoins 4, 5, 6] — *Niveau 2*

**Recopier le schéma de la phase 9** (relire `CustomerController` et `CustomerModel` avant de commencer).

### 10.1 Catégories (petit CRUD)
- [ ] **[B]** `CategoryModel` : `lister()` avec le **nombre de produits** par catégorie (`LEFT JOIN ... GROUP BY`), `creer`, `modifier`, `nomExiste`
- [ ] **[B]** `CategoryController` + vues : liste, formulaire (nom unique, ordre d'affichage)

### 10.2 `ProductModel.php`
- [ ] **[B]** `construireWhere()` : `q` (nom, référence), `categorie`, `prix_min`, `prix_max`,
      `stock` (`rupture` = 0, `faible` = `stock <= seuil_alerte`, `disponible`), `en_vente`
- [ ] **[B]** `lister()` avec le nom de la catégorie en `JOIN` (pas N+1) + `compter()`
- [ ] **[B]** `trouver($id)` : produit + catégorie + nombre de fois commandé, **en une requête**
- [ ] **[B]** `creer`, `modifier`, `referenceExiste($ref, ?$saufId)`, `ajusterStock($id, int $delta, string $motif)` (réassort)

### 10.3 `gestion/ProductController.php` et vues
- [ ] **[B]** Liste : colonnes référence, nom, catégorie, prix, **stock** (badge « Rupture » / « Stock faible » avec icône + texte)
- [ ] **[B]** Détail : infos, image, historique des ventes (5 dernières commandes contenant le produit), actions
- [ ] **[B]** Formulaire : `<select>` des catégories, prix `type="number" min="1" step="1"`, unité, stock, seuil, case « En vente »
- [ ] **[B]** **Upload d'image** (bonus) : vérifier le **vrai type** avec `finfo` (jpeg/png/webp), taille ≤ 2 Mo,
      **nom de fichier aléatoire** (`bin2hex(random_bytes(8)) . '.jpg'`), jamais le nom envoyé par l'utilisateur

### 10.4 JavaScript (`app.js`)
- [ ] **[B]** Recherche avec **délai de 300 ms** (*debounce*) sur les champs `q` [piège besoin 4]
- [ ] **[B]** Anti double envoi : au `submit`, bouton désactivé + « Enregistrement… » (= indicateur de chargement) [Besoins 6 et 10]
- [ ] **[B]** Confirmation : formulaires avec `data-confirmer="..."` → `confirm()` (utilisé en phase 15)

> ✅ **Test** :
> - Avec 5 000 produits, la liste s'affiche vite (barre Tracy : un `COUNT` + un `SELECT ... LIMIT`) ✔
> - Filtre « Stock faible » + catégorie « Boissons » + tri par prix ✔
> - Référence en double → message clair sous le champ, pas d'erreur SQL ✔
> - Envoyer un fichier `.php` renommé en `.jpg` → refusé ✔

---

## PHASE 11 — La boutique : catalogue public et panier [B] [Besoins 3, 4, 5, 10]

### 11.1 `boutique/CatalogueController.php`
| Méthode | Route | Rôle |
|---|---|---|
| `accueil()` | GET `/` | catégories en cartes, 8 nouveautés, recherche |
| `catalogue()` | GET `/catalogue` | grille de cartes, filtres (`categorie`, `q`, `prix_max`, `dispo`), tri (`prix`, `nom`, `nouveaute`), pagination |
| `produit($id)` | GET `/produit/@id:[0-9]+` | fiche produit ; 404 si inexistant, supprimé **ou** retiré de la vente |

- [ ] **[B]** Le catalogue public ne montre **que** `deleted_at IS NULL AND en_vente = 1` (réutiliser `ProductModel` avec des filtres forcés)
- [ ] **[B]** Carte produit : image (ou image par défaut), nom, prix, unité, badge « Rupture », bouton « Ajouter au panier »
- [ ] **[B]** Fiche produit : description, stock disponible (« Plus que 3 en stock »), quantité, produits de la même catégorie
- [ ] **[B]** Liste vide : « Aucun produit ne correspond à « xyz ». [Voir tout le catalogue] »

### 11.2 `boutique/PanierController.php`
| Méthode | Route |
|---|---|
| `index()` | GET `/panier` |
| `ajouter()` | POST `/panier/ajouter` (`product_id`, `quantite`) |
| `modifier()` | POST `/panier/modifier` |
| `retirer()` | POST `/panier/retirer` |
| `vider()` | POST `/panier/vider` |

- [ ] **[B]** À chaque ajout : vérifier en BDD que le produit **existe, est en vente**, et que `quantite` ≤ stock et ≤ `quantite_max_par_ligne`
- [ ] **[B]** Affichage du panier : **relire les produits en BDD en une requête** (`WHERE id IN (?, ?, ?)`) → prix **actuels**
- [ ] **[B]** Si un produit a été retiré de la vente ou si le stock a baissé depuis l'ajout : **alerte claire** et quantité ajustée
- [ ] **[B]** Sous-total, frais de livraison, total ; bouton « Commander » (désactivé + message si sous le minimum de commande)
- [ ] **[B]** Panier vide : « Votre panier est vide. [Découvrir le catalogue] »
- [ ] **[B]** Flash après ajout : « Riz blanc 1 kg × 2 ajouté au panier. [Voir le panier] »

> ✅ **Test** :
> - En visiteur, ajouter 3 produits → badge 🛒 = 3 ; F5 → le panier est toujours là ✔
> - Avec l'inspecteur, mettre `quantite = -5` ou `999` → refusé avec un message ✔
> - Changer le prix d'un produit en back-office → le panier affiche le **nouveau** prix ✔
> - `/produit/<id d'un produit retiré de la vente>` → 404 ✔

---

## PHASE 12 — Commandes [B] [Besoins 5, 6, 10] — *Niveau 2, le cœur métier*

### 12.1 `services/CommandeService.php` — **une seule** façon de créer une commande
Utilisé par le client (`/commander`) **et** par le gestionnaire (commande téléphonique).

- [ ] **[B]** `passer(int $customerId, int $saisiePar, array $lignes, string $modeReception, ?string $adresse, string $jetonEnvoi): int`
```
1. beginTransaction()
2. Relire les produits en BDD (une requête IN). Pour chaque ligne : produit existe, en vente, quantité > 0
3. Pour chaque ligne :
       UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ? AND deleted_at IS NULL
       si rowCount() === 0 → rollBack() + exception « Il ne reste que N « Huile 1 L » en stock »
4. Calculer le total CÔTÉ SERVEUR (prix BDD × quantités + frais) — jamais un total envoyé par le formulaire
5. INSERT INTO orders (... jeton_envoi ...)          ← UNIQUE : un 2e envoi du même formulaire échoue
6. INSERT INTO order_lines (libelle, prix_unitaire COPIÉS)
7. UPDATE orders SET numero = 'CMD-2026-' || printf('%06d', id)
8. INSERT INTO order_status_history (NULL → en_attente)
9. commit()
```
- [ ] **[B]** Attraper la `PDOException` code `23000` sur `jeton_envoi` → renvoyer l'id de la commande déjà créée (double clic = **une seule** commande)
- [ ] **[B]** `annuler(int $orderId, int $parUserId, ?string $motif)` : en transaction, **remettre le stock** de chaque ligne,
      statut `annulee`, historique, notification
- [ ] **[B]** `changerStatut(int $orderId, string $nouveau, int $parUserId)` : **liste blanche des transitions** (2.2) ;
      `UPDATE ... WHERE id = ? AND statut = ?` (l'ancien statut) → si 0 ligne, quelqu'un l'a déjà changé

### 12.2 Côté client : `boutique/CommandeClientController.php`
| Méthode | Route | Rôle |
|---|---|---|
| `formCommander()` | GET `/commander` | récapitulatif du panier, mode (livraison / retrait), adresse pré-remplie depuis la fiche client, jeton d'envoi caché |
| `commander()` | POST `/commander` | valide → `CommandeService::passer` → vide le panier → flash → redirect `/mes-commandes/@id` |
| `mesCommandes()` | GET `/mes-commandes` | **ses** commandes, paginées, filtre par statut |
| `detail($id)` | GET `/mes-commandes/@id` | contrôle de propriété dans le SQL (phase 8.3), suivi du statut (frise), lignes |
| `annuler($id)` | POST `/mes-commandes/@id/annuler` | seulement si `en_attente` |

- [ ] **[B]** Adresse **obligatoire** si livraison ; adresse copiée dans la commande (le client peut déménager ensuite)
- [ ] **[B]** Page de confirmation : « Merci ! Votre commande CMD-2026-000042 est enregistrée. » + récapitulatif

### 12.3 Côté gestion : `gestion/OrderController.php`
| Méthode | Route | Rôle |
|---|---|---|
| `index()` | GET `/gestion/commandes` | filtres `statut`, `date_debut`, `date_fin`, `mode_reception`, `q` (numéro, nom du client) ; **total** en bas |
| `afficher($id)` | GET `/gestion/commandes/@id` | client, lignes, total, historique des statuts, boutons des **seules** transitions possibles |
| `changerStatut($id)` | POST `/gestion/commandes/@id/statut` | `CommandeService::changerStatut` → notification au client |
| `annuler($id)` | POST `/gestion/commandes/@id/annuler` | motif obligatoire → journal |
| `creer()` / `enregistrer()` | GET/POST `/gestion/commandes/nouvelle?client=@id` | commande téléphonique **[A+B]** : A fait le formulaire depuis la fiche client, B fournit le service |

- [ ] **[B]** `OrderModel::total(array $filtres)` : **même WHERE** que la liste → même total que le tableau de bord [piège besoin 8]
- [ ] **[A]** Formulaire de commande téléphonique : choix du client, 5 lignes (`<select>` produit + quantité), mode de réception

> ✅ **Test** :
> - Commander un panier → stock décrémenté, commande « En attente », panier vidé ✔
> - Double-cliquer très vite sur « Valider la commande » → **une seule** commande ✔
> - Deux onglets achètent le dernier paquet de lait → un seul réussit, l'autre a un message clair ✔
> - Annuler une commande → le stock revient ✔
> - Modifier le prix dans l'inspecteur avant de valider → total calculé avec le prix BDD ✔
> - Passer une commande `livree` à `en_attente` en bricolant le formulaire → refusé ✔

---

## PHASE 13 — Tableau de bord [A] [Besoin 8] — *Niveau 2*

### 13.1 `gestion/DashboardController.php` → GET `/gestion`
Les **3 chiffres** que le gérant du supermarché veut voir en premier :
1. **Chiffre d'affaires** de la période (commandes non annulées) → `OrderModel::total($filtres)` — **la même méthode que la liste**
2. **Commandes à traiter** (statut `en_attente` ou `confirmee`) → lien vers `/gestion/commandes?statut=a_traiter`
3. **Produits en rupture ou sous le seuil** → lien vers `/gestion/produits?stock=faible`

- [ ] **[A]** Tout est calculé **en SQL** (`SUM`, `COUNT`, `GROUP BY`), pas en bouclant en PHP
- [ ] **[A]** **Période** : `<input type="date">` début/fin en GET, par défaut les 30 derniers jours
- [ ] **[A]** Sous chaque chiffre : « Du 07/11 au 07/12/2026 — source : commandes enregistrées » [piège « sans date ni source »]
- [ ] **[A]** **Graphique 1** : chiffre d'affaires **par jour** → **barres** (Chart.js téléchargé dans `public/js/` ou barres CSS)
      `SELECT date(created_at) j, SUM(total) FROM orders WHERE statut <> 'annulee' AND deleted_at IS NULL AND created_at BETWEEN ? AND ? GROUP BY j`
- [ ] **[A]** **Graphique 2** (bonus) : top 5 des produits vendus → barres **horizontales** (libellés longs)
- [ ] **[A]** **Alertes** : produits en rupture ; commandes « en attente » depuis plus de 24 h
- [ ] **[A]** **Raccourcis** : « + Nouveau produit », « + Saisir une commande », « Commandes à préparer »
- [ ] **[A]** Un tableau caché (`.sr-only`) donne les mêmes chiffres que le graphique aux lecteurs d'écran

> ✅ **Test** : le CA du tableau de bord pour une période = le total en bas de `/gestion/commandes` avec les mêmes dates ✔

> 💡 **Ce qui a été fait en phase 13** (A) :
> - `app\models\StatistiqueModel` : tout en SQL. Le WHERE vient de `OrderModel::construireWhere()` et le CA de
>   `OrderModel::total()` → testé : 529 500 Ar au tableau de bord = total de `/gestion/commandes` (mêmes dates) = somme SQL.
> - Période `?du=&au=` (30 derniers jours par défaut, 1 an maximum, message si la saisie est invalide) ; jours groupés
>   en heure **locale** (`date(created_at, '+10800 seconds')`), jours sans vente affichés à 0.
> - Graphiques **sans JavaScript** (la CSP interdit `style="…"`) : barres SVG dont la taille est donnée par les attributs
>   `x`, `y`, `width`, `height` en %, couleurs dans `gestion.css` ; tableau caché avec les mêmes chiffres.
> - Liens : CA → `/gestion/commandes?date_debut=&date_fin=` ; à traiter → `?statut=a_traiter` ; stock → `/gestion/produits?stock=faible`
>   (ruptures : `?stock=rupture`) ; attente > 24 h → `?statut=en_attente` ; « Commandes à préparer » → `?statut=confirmee`.
> - ⚠️ Raccourci « Saisir une commande » de la maquette remplacé par « Nouveau client » : la route
>   `/gestion/commandes/nouvelle` (12.3, A+B) n'existe pas encore — le bouton de la fiche client y mène aussi (404).

---

## PHASE 14 — Profil et paramètres [A] [Besoin 9] — *Niveau 2*

### 14.1 `ProfilController.php` — une seule page `/profil` [piège « paramètres éparpillés »]
| Méthode | Route | Rôle |
|---|---|---|
| `index()` | GET `/profil` | 4 sections |
| `modifierInfos()` | POST `/profil/infos` | nom, prénom, téléphone (+ adresse de livraison par défaut pour un client) |
| `modifierEmail()` | POST `/profil/email` | **mot de passe actuel exigé** ; `email_verifie_at = NULL` + nouveau lien |
| `modifierMotDePasse()` | POST `/profil/mot-de-passe` | **ancien mot de passe exigé**, nouveau ≥ 8 caractères, confirmation, puis `session_regenerate_id(true)` |
| `modifierPreferences()` | POST `/profil/preferences` | langue, notifications par e-mail → **en BDD** |

- [ ] **[A]** Liste blanche des champs (`array_intersect_key`) → un `role=admin` ajouté est **ignoré**
- [ ] **[A]** L'id modifié est **toujours** `Auth::id()`, jamais un id du formulaire

> ✅ **Test** : ajouter `role=admin` avec l'inspecteur → toujours client ✔ ; se déconnecter/reconnecter → préférences conservées ✔

> 💡 **Ce qui a été fait en phase 14** (A) — testé dans le serveur :
> - Routes : GET `/profil` ; POST `/profil/infos`, `/profil/email`, `/profil/verification` (renvoyer le lien),
>   `/profil/mot-de-passe`, `/profil/preferences` — dans le groupe `AuthMiddleware` (tous les rôles).
> - Infos : nom et prénom ; pour un **client**, aussi téléphone et adresse de livraison par défaut (sa fiche `customers`,
>   mise à jour dans la même transaction). Le personnel n'a pas de fiche client.
> - E-mail et mot de passe : **mot de passe actuel exigé**, et ses échecs comptent dans la limite de tentatives
>   de connexion (`LoginAttemptModel`). L'ancienne adresse reçoit un e-mail d'alerte ; le nouvel e-mail redevient non vérifié.
> - Mot de passe changé : `session_regenerate_id(true)`, liens « mot de passe oublié » annulés, e-mail d'alerte.
> - Préférences en base : `langue` (`fr` / `mg`, liste blanche `ProfilController::LANGUES`) et `notif_email`.
>   ⚠️ **Pour B** : avant d'envoyer un e-mail de suivi de commande, vérifier `notif_email = 1`.
> - Le trait `app\controllers\OutilsCompte` regroupe les règles du mot de passe (8 caractères, 72 octets) et l'envoi
>   du lien de vérification, utilisés par `AuthController` et `ProfilController`.
> - 🐞 Corrigé dans `LoginAttemptModel::nbEchecsRecents()` : « après la dernière réussite » se compare par `id`
>   (les échecs dans la même seconde que la réussite n'étaient pas comptés).

> 🎯 **Fin du niveau 2** : refaire la démonstration complète du cahier des charges (voir 18.2).

---

## PHASE 15 — Suppression, corbeille et journal [A] [Besoin 7] — *Niveau 3*

### 15.1 Règles métier
| Élément | Suppression logique (corbeille) | Suppression définitive |
|---|---|---|
| **Produit** | ✔ (il disparaît du catalogue ; les anciennes commandes gardent son nom grâce à la copie) | seulement s'il n'a **jamais** été commandé |
| **Catégorie** | seulement si elle n'a **aucun produit** actif → sinon « Déplacez d'abord les 12 produits » | seulement si vide |
| **Client** | ✔ s'il n'a pas de commande **en cours** | seulement s'il n'a **aucune** commande |
| **Commande** | ✘ on ne supprime pas une commande : on l'**annule** (le stock revient, l'historique reste) | ✘ |
| **Compte utilisateur** | ✔ par l'admin ; **jamais son propre compte**, jamais le **dernier admin** | ✘ (journal lié) |

- [ ] **[A]** Méthodes `supprimer()`, `restaurer()`, `supprimerDefinitivement()`, `listerSupprimes()` dans les modèles concernés
      (**B** écrit celles de `ProductModel` et `CategoryModel`, A celles de `CustomerModel` et `UserModel`)
- [ ] **[A]** Vérifier que **toutes** les requêtes de liste et de détail ont `AND deleted_at IS NULL` (A **et** B relisent leurs modèles)
- [ ] **[A]** Attraper l'exception de clé étrangère (`SQLSTATE 23000`) et afficher un message clair [piège « cascade mal maîtrisée »]

### 15.2 Routes et confirmation
- [ ] **[A]** `POST .../@id/supprimer` (jamais en GET) → règles → `supprimer` → **journal** → flash « Produit placé dans la corbeille. [Annuler] »
- [ ] **[A]** Bouton « Supprimer » dans un `<form method="post" data-confirmer="Supprimer « Riz blanc 1 kg » ?">`
- [ ] **[A]** `admin/CorbeilleController` : onglets Produits / Catégories / Clients / Comptes (`?onglet=` dans l'URL),
      restaurer, supprimer définitivement avec **page de confirmation dédiée** (« Cette action est irréversible »),
      **liste blanche** des tables acceptées dans l'URL

### 15.3 Journal des actions (`audit_logs`)
- [ ] **[A]** `AuditLogModel::ajouter(userId, action, table, cibleId, details)` appelé pour : suppression, restauration,
      suppression définitive, annulation de commande, changement de rôle, désactivation de compte, ajustement de stock
- [ ] **[A]** `admin/JournalController` : liste paginée, filtres par utilisateur / action / date

> ✅ **Test** :
> - Supprimer un produit → absent du catalogue, présent dans la corbeille, une ligne dans `audit_logs` ✔
> - Une ancienne commande contenant ce produit affiche toujours son nom et son prix ✔
> - Supprimer une catégorie qui a des produits → refus avec message ✔
> - En client, envoyer un POST vers `/gestion/produits/1/supprimer` → 403 ✔

> 💡 **Ce qui a été fait en phase 15** (A) — testé dans le serveur :
> - **Interface `app\models\Corbeillable`** : `listerSupprimes`, `compterSupprimes`, `trouverSupprime`, `restaurer`,
>   `raisonRefusDefinitif` (null = autorisé, sinon la raison en français), `supprimerDefinitivement`.
>   `CustomerModel` et `UserModel` l'implémentent. **Pour B** : `class ProductModel implements Corbeillable` (et
>   `CategoryModel`) → les onglets « Produits » et « Catégories » de la corbeille apparaissent tout seuls.
>   Lignes attendues : `id`, `libelle`, `detail` (référence), `deleted_at`, `info` (« 3 commandes » / « Jamais commandé »).
> - Modèle de suppression à recopier (voir `CustomerController::supprimer()` / `restaurer()`) : POST → règle métier
>   (`raisonRefusSuppression`) → `supprimer()` → `AuditLogModel::ajouter()` → flash avec bouton **« Annuler »** :
>   `Flash::ajouter('succes', '…', ['url' => '/gestion/produits/5/restaurer', 'libelle' => 'Annuler'])`
>   (le bouton est un petit formulaire POST avec jeton, affiché par le layout : à reprendre dans `layout/layout.php`).
> - Bouton : `<form method="post" … data-confirmer="Supprimer … ?">` — **la confirmation JS reste à écrire dans `app.js` (B)**.
> - Client : refus si commande **en cours** ou si la fiche est liée à un **compte** actif ; définitive seulement sans aucune commande.
>   Compte : jamais de suppression définitive (le journal s'y rattache).
> - `AuditLogModel` : constantes d'action (`SUPPRESSION`, `RESTAURATION`, `ANNULATION`, `AJUSTEMENT_STOCK`…),
>   `ajouter($userId, $action, $table, $cibleId, $details)`. **Pour B** : `ANNULATION` (orders) et `AJUSTEMENT_STOCK` (products).
> - Corbeille : `/admin/corbeille?onglet=…` (liste blanche), restaurer, page de confirmation dédiée, exception 23000 → message.
>   Journal : `/admin/journal` filtré par utilisateur, action et dates (heure de Madagascar convertie en UTC).

---

## PHASE 16 — Comptes et rôles (administration) [A] — *Niveau 2/3*

- [ ] **[A]** `admin/UserController` : liste des comptes (filtres rôle, actif, recherche), détail
- [ ] **[A]** Créer un compte **gestionnaire** (mot de passe provisoire inconnu + lien « choisir mon mot de passe » valable 7 jours)
- [ ] **[A]** Changer le rôle d'un compte : **seulement l'admin**, jamais le sien, jamais le dernier admin → journal
- [ ] **[A]** Désactiver / réactiver un compte → un compte désactivé est déconnecté à sa page suivante (`Auth::utilisateur()` relit la BDD)

> ✅ **Test** : l'admin rétrograde un gestionnaire en client → ce dernier perd l'accès à `/gestion` dès sa page suivante ✔

> 💡 **Ce qui a été fait en phase 16** (A) — testé dans le serveur :
> - Une page `/admin/comptes` (maquette Comptes) : liste filtrée (nom/e-mail, rôle dont « Équipe », état), dernière connexion
>   (lue dans `login_attempts`), rôle modifiable par ligne, désactiver/réactiver, formulaire « Créer un compte gestionnaire ».
>   Fiche `/admin/comptes/@id` : rôle, désactivation, **suppression** (corbeille, onglet Comptes, avec « Annuler »).
> - Règles vérifiées côté serveur : jamais son propre compte ; le dernier admin actif ne perd jamais ses droits.
> - Un compte qui devient **client** reçoit une fiche `customers` s'il n'en a pas (téléphone vide, à compléter dans son profil).
> - Nouveau gestionnaire : mot de passe aléatoire inconnu + lien `/reinitialiser/…` valable 7 jours. Utiliser ce lien
>   marque aussi l'e-mail comme vérifié (modifié dans `AuthController::reinitialiser()`).
> - Journal : `creation_compte`, `changement_role` (« Gestionnaire → Client »), `desactivation`, `reactivation`, `suppression`.

---

## PHASE 17 — Retour utilisateur et notifications [A+B] [Besoin 10]

### 17.1 Notifications **[A]**
- [ ] **[A]** `NotificationModel` : `creer`, `nonLues` (badge 🔔), `lister`, `marquerLue($id, $userId)` → `WHERE id = ? AND user_id = ?`
- [ ] **[A]** Routes : GET `/notifications`, POST `/notifications/@id/lue`, POST `/notifications/tout-lire`
- [ ] **[B]** Appeler `NotificationModel::creer()` depuis `CommandeService` : commande reçue, confirmée, prête, livrée, annulée
      (« Votre commande CMD-2026-000042 est prête à être retirée »)
- [ ] **[A]** Notification aux gestionnaires à chaque nouvelle commande

> 💡 **Ce qui a été fait en 17.1** (A, en avance pour B) — testé :
> - `NotificationModel` : `creer($userId, $message, $lien)` (renvoie l'id, 0 si le compte n'existe pas ou est désactivé),
>   `creerPourPersonnel($message, $lien)` (gestionnaires + admin actifs), `nonLues`, `lister`, `compter`, `trouver`,
>   `marquerLue($id, $userId)`, `toutMarquerLues`. Le lien n'est gardé que si c'est un chemin du site (`/…`).
> - `creer()` envoie aussi l'e-mail (`app/log/mails.log`) **si** `notif_email = 1` dans le profil : B n'a rien d'autre à faire.
> - **Pour B (CommandeService)** : client → `creer($userId, 'Votre commande CMD-… est prête à être retirée.', '/mes-commandes/42')`
>   (pas de notification pour une fiche sans compte : `user_id` NULL) ; nouvelle commande →
>   `creerPourPersonnel('Nouvelle commande CMD-… de Prénom Nom (33 300 Ar).', '/gestion/commandes/42')`.
> - Routes : GET `/notifications` (`?filtre=non-lues`), POST `/notifications/@id/lue` (`ouvrir=1` → va au lien),
>   POST `/notifications/tout-lire`. Notification d'un autre compte → 404.
> - Badge 🔔 : `NotificationModel::nonLues(Auth::id())` (déjà dans `layout/provisoire.php`, à reprendre dans le vrai layout).

### 17.2 Vérifier chaque type de retour, partout **[A+B]** (chacun sur ses écrans)
- [ ] **Succès** précis après chaque POST (« Commande CMD-2026-000042 passée au statut « Prête » »)
- [ ] **Erreur** en langage humain, sous le champ ou en flash
- [ ] **Chargement** : bouton désactivé + « Enregistrement… » ; aucune requête JS sans délai maximum
- [ ] **Liste vide** : chaque liste a son message **et** une action
- [ ] **Accessibilité** : icône + texte + couleur ; messages fermables, qui ne disparaissent pas tout seuls

> ✅ **Test** : faire le parcours complet d'un client puis d'un gestionnaire sans jamais se demander « est-ce que ça a marché ? »

---

## PHASE 18 — Finitions, sécurité, livrables et recette [A+B]

### 18.1 Checklist de sécurité (chacun relit **le code de l'autre**)
- [ ] **[A→B]** A relit les modèles et contrôleurs de B ; **[B→A]** B relit ceux de A
- [ ] Toutes les requêtes SQL utilisent des `?` (chercher `"$` dans `app/models/` : seulement `$tri`/`$sens` en liste blanche et `(int)`)
- [ ] Tout affichage passe par `e()` (anti-XSS) — tester un produit nommé `<script>alert(1)</script>`
- [ ] Tous les formulaires POST ont `Csrf::champ()` ; aucune action qui modifie des données n'est en GET
- [ ] Aucun prix ni total n'est lu depuis le formulaire ou la session : toujours depuis la BDD
- [ ] Aucune requête n'envoie `mot_de_passe` vers une vue
- [ ] `config.php`, le fichier `.sqlite` et `public/uploads/` ne sont pas versionnés

### 18.2 Démonstration exigée par le cahier des charges (à répéter **chacun** au moins une fois)
- [ ] S'inscrire (client)
- [ ] Créer un client **et** une commande (en gestionnaire : fiche client → « Saisir une commande » ; ou en client : panier → commander)
- [ ] Filtrer une liste (catalogue ou commandes)
- [ ] Tenter une action interdite (client → `/gestion` → 403 ; client → commande d'autrui → 404)
- [ ] Supprimer avec confirmation (un produit → corbeille → restaurer)
- [ ] Consulter le tableau de bord (et montrer que le CA = total de la liste filtrée)

### 18.3 Livrables
- [ ] **[A]** `README.md` : présentation, installation (`composer install`, copie de `config_sample.php`, `php DATA-BASE/init.php`, `composer start`),
      comptes de démonstration, répartition du travail, règles Git
- [ ] **[A]** `DATA-BASE/schema.sql` + **[B]** `DATA-BASE/seed.sql`
- [ ] **[B]** Maquettes dans `design/`
- [ ] **[A+B]** `docs/note-de-recherche.md` complète, avec sources et points ouverts
- [ ] **[A+B]** `Flightphp-Avancement-20260712.md` rempli (journal de séance, répartition, bilan)
- [ ] **[A+B]** Application fonctionnelle sur les deux machines à partir d'un `git clone` propre

### 18.4 Grille du cours (à cocher avec l'enseignant)

| Besoin | Éléments typiques présents | Pièges évités |
|---|---|---|
| 1 Authentification | ☐ inscription ☐ connexion/déconnexion ☐ mdp oublié ☐ session ☐ vérif e-mail | ☐ hash ☐ expiration ☐ message générique ☐ limite tentatives ☐ secrets hors code |
| 2 Autorisation | ☐ 4 rôles ☐ pages protégées ☐ routes POST protégées ☐ droits par action ☐ propriété des commandes | ☐ contrôle serveur ☐ rôle en BDD ☐ aucune route oubliée ☐ pas d'accès par id ☐ rôles maîtrisés |
| 3 Navigation | ☐ menu ☐ une URL par écran ☐ fil d'Ariane ☐ accueil boutique ☐ 404 | ☐ menu par rôle ☐ retour possible ☐ pas de lien mort ☐ filtres dans l'URL ☐ ≤ 3 niveaux |
| 4 Liste | ☐ cartes (catalogue) + tableaux (gestion) ☐ tri ☐ recherche ☐ filtres ☐ pagination | ☐ LIMIT ☐ debounce ☐ tri SQL ☐ message vide ☐ filtres conservés |
| 5 Détail | ☐ infos ☐ données liées ☐ historique des statuts ☐ actions ☐ retour | ☐ 404 ☐ JOIN (pas N+1) ☐ pas de hash ☐ actions selon droits ☐ URL partageable |
| 6 Formulaire | ☐ champs typés ☐ validation ☐ messages ☐ valeurs par défaut ☐ annuler/enregistrer | ☐ validation serveur ☐ message précis ☐ anti double envoi (JS + `jeton_envoi` UNIQUE) ☐ saisie conservée ☐ fieldsets |
| 7 Suppression | ☐ confirmation ☐ logique ☐ définitive ☐ corbeille ☐ journal | ☐ confirmation ☐ pas d'orphelins ☐ RESTRICT ☐ contrôle de droit ☐ restauration |
| 8 Tableau de bord | ☐ indicateurs ☐ graphique ☐ période ☐ alertes stock ☐ raccourcis | ☐ 3 chiffres ☐ date + source ☐ calcul SQL ☐ barres ☐ mêmes totaux |
| 9 Profil | ☐ infos ☐ mot de passe ☐ préférences ☐ langue ☐ notifications | ☐ ancien mdp ☐ rôle non modifiable ☐ préférences en BDD ☐ e-mail revérifié ☐ une seule page |
| 10 Retour | ☐ succès ☐ erreur ☐ chargement ☐ panier/liste vide ☐ notifications de commande | ☐ erreur technique masquée ☐ pas de chargement infini ☐ message persistant ☐ pas que la couleur ☐ retour après chaque action |

---

## Annexe A — Répartition du travail en un coup d'œil

| Domaine | A — ETU004169 | B — ETU004250 |
|---|---|---|
| Organisation | dépôt, `.gitignore`, README | règles Git relues, environnement |
| Conception | `schema.sql`, `init.php`, personas, parcours | `seed.sql`, `seed_masse.php`, charte, maquettes |
| Note de recherche | auth, autorisation, formulaire, suppression, tableau de bord, profil, persona | navigation, liste, détail, retour utilisateur, design (menu, charte, contraste, design system, états) |
| Socle | config, services, `Auth`, `Csrf`, `Validator`, `Pagination`, `Mail` | `BaseController`, layout, menu, flash, fil d'Ariane, erreurs, CSS, JS, `Flash`, `Panier`, `helpers` |
| Sécurité | authentification, middlewares, routes, propriété des données | contrôles du panier et des commandes (prix/total/stock côté serveur) |
| Métier | **clients** (CRUD de référence), saisie de commande téléphonique | **catégories, produits, catalogue public, panier, commandes** (`CommandeService`) |
| Niveau 2/3 | tableau de bord, profil, comptes et rôles, corbeille, journal, notifications | historique des statuts, notifications de commande, upload d'images |
| Fin | relecture du code de B, README | relecture du code de A, maquettes finales |

## Annexe B — Planning conseillé et dépendances

| Séance | A — ETU004169 | B — ETU004250 | Point de synchronisation |
|---|---|---|---|
| 1 | Phase 1 + 2 (pistes A, personas) + schéma | Phase 1 + 2 (pistes B, charte, maquettes) | Schéma de données et droits **validés ensemble** |
| 2 | Phase 3.2 + 4 + 5 (`Auth`, `Csrf`, `Validator`, `Pagination`) | Phase 3.3 (seed) + 5 (`Flash`, `Panier`, `helpers`) + 6 (layout) | **A pousse les utilitaires** : B en a besoin pour la suite |
| 3 | Phase 7 (authentification) | Phase 6 (fin) + 10.1 (catégories) | Menu par rôle testé avec les vrais comptes |
| 4 | Phase 8 (autorisation) + 9 (clients) | Phase 10 (produits) | **B relit la phase 9** avant de finir la phase 10 → 🎯 **Niveau 1** |
| 5 | Phase 13 (tableau de bord) | Phase 11 (catalogue public, panier) | |
| 6 | Phase 14 (profil) + 12.3 (formulaire de commande téléphonique) | Phase 12 (commandes, `CommandeService`) | `OrderModel::total()` partagé avec le tableau de bord → 🎯 **Niveau 2** |
| 7 | Phase 15 + 16 (corbeille, journal, comptes) | Phase 15 (méthodes produits/catégories) + 17.1 (notifications de commande) | 🎯 **Niveau 3** |
| 8 | Phase 18 (relecture du code de B, README) | Phase 18 (relecture du code de A, maquettes) | **Répétition de la démonstration**, chacun la fait en entier |

> ⚠️ **Dépendances à respecter** :
> - B ne peut pas protéger ses routes tant que A n'a pas fini les **middlewares** (phase 8) → en attendant, B
>   met ses routes dans un groupe temporaire et les déplace dans le bon groupe dès que A a poussé.
> - Le **tableau de bord** de A dépend de `OrderModel::total()` de B → B l'écrit **en premier** dans la phase 12.
> - Les **notifications** : A écrit `NotificationModel`, B l'appelle depuis `CommandeService`.

## Annexe C — Récapitulatif des routes

| Méthode | URL | Contrôleur | Groupe | Qui |
|---|---|---|---|---|
| GET | `/` · `/catalogue` · `/produit/@id` | `boutique\CatalogueController` | Public | B |
| GET/POST | `/panier` · `/panier/ajouter` · `/panier/modifier` · `/panier/retirer` · `/panier/vider` | `boutique\PanierController` | Public | B |
| GET/POST | `/connexion` · `/inscription` · `/mot-de-passe-oublie` · `/reinitialiser/@token` | `AuthController` | Guest | A |
| GET | `/verifier-email/@token` | `AuthController` | — | A |
| POST | `/deconnexion` | `AuthController` | Auth | A |
| GET/POST | `/profil` · `/profil/infos` · `/profil/email` · `/profil/mot-de-passe` · `/profil/preferences` | `ProfilController` | Auth | A |
| GET/POST | `/notifications` · `/notifications/@id/lue` · `/notifications/tout-lire` | `NotificationController` | Auth | A |
| GET/POST | `/commander` · `/mes-commandes` · `/mes-commandes/@id` · `/mes-commandes/@id/annuler` | `boutique\CommandeClientController` | Auth + Client | B |
| GET | `/gestion` | `gestion\DashboardController` | Auth + Gestion | A |
| GET/POST | `/gestion/clients/...` | `gestion\CustomerController` | Auth + Gestion | A |
| GET/POST | `/gestion/categories/...` · `/gestion/produits/...` | `gestion\CategoryController` · `ProductController` | Auth + Gestion | B |
| GET/POST | `/gestion/commandes/...` · `/@id/statut` · `/@id/annuler` · `/nouvelle` | `gestion\OrderController` | Auth + Gestion | B (+ A) |
| GET/POST | `/admin/comptes/...` | `admin\UserController` | Auth + Admin | A |
| GET/POST | `/admin/corbeille` · `/admin/corbeille/@table/@id/restaurer` · `/supprimer` | `admin\CorbeilleController` | Auth + Admin | A |
| GET | `/admin/journal` | `admin\JournalController` | Auth + Admin | A |

## Annexe D — Comptes de démonstration (à mettre dans le README)

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Admin | `admin@supermarche.test` | … |
| Gestionnaire | `gestion@supermarche.test` | … |
| Client | `client1@supermarche.test` | … |

> 🎯 **Conseil** : à la fin de chaque phase, relire la section correspondante de `Besoins_fondamentaux_application.md`
> et se demander, pour chaque piège : *« Est-ce que je peux le provoquer dans notre application ? »*
> Si oui, corriger avant d'avancer. Et chacun doit pouvoir expliquer **n'importe quelle** phase, même celle de l'autre.
