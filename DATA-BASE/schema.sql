-- =====================================================================
--  Supermarché en ligne — schéma de la base (SQLite)
--  Usage : sqlite3 DATA-BASE/supermarche.sqlite < DATA-BASE/schema.sql
--          puis   sqlite3 DATA-BASE/supermarche.sqlite < DATA-BASE/seed.sql
--
--  Rappels SQLite :
--   - pas de type ENUM            → CHECK (colonne IN (...))
--   - clés étrangères désactivées par défaut → PRAGMA foreign_keys = ON
--     (à refaire à CHAQUE connexion PDO, dans services.php)
--   - pas de ON UPDATE CURRENT_TIMESTAMP → updated_at est mis à jour par le code
--   - CURRENT_TIMESTAMP est en UTC → conversion à l'affichage (date_fr())
--   - montants en INTEGER (Ariary) : pas d'erreurs d'arrondi
-- =====================================================================

PRAGMA foreign_keys = ON;

-- On supprime les tables de la plus "enfant" à la plus "parent"
-- pour pouvoir relancer le script sans erreur.
DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS tokens;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_lines;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- Comptes (User)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    nom              TEXT NOT NULL,
    prenom           TEXT NOT NULL,
    email            TEXT NOT NULL UNIQUE COLLATE NOCASE,   -- Jean@x.mg = jean@x.mg
    mot_de_passe     TEXT NOT NULL,                          -- HASH password_hash, jamais en clair [Besoin 1]
    role             TEXT NOT NULL DEFAULT 'client'
                     CHECK (role IN ('client','gestionnaire','admin')),  -- décidé par le serveur [Besoin 2]
    email_verifie_at TEXT NULL,
    email_en_attente TEXT NULL COLLATE NOCASE,               -- nouvelle adresse demandée, pas encore confirmée :
                                                             -- « email » reste l'adresse de connexion jusqu'au clic sur le lien
    langue           TEXT NOT NULL DEFAULT 'fr',             -- préférences en BDD [Besoin 9]
    notif_email      INTEGER NOT NULL DEFAULT 1 CHECK (notif_email IN (0,1)),
    actif            INTEGER NOT NULL DEFAULT 1 CHECK (actif IN (0,1)),   -- compte désactivé par l'admin
    created_at       TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TEXT NULL,
    deleted_at       TEXT NULL                               -- suppression logique [Besoin 7]
);

-- ---------------------------------------------------------------------
-- Fiches clients (Customer)
-- user_id NULL = client sans compte (commande passée par téléphone)
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id                INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id           INTEGER NULL UNIQUE REFERENCES users(id) ON DELETE RESTRICT,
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

-- ---------------------------------------------------------------------
-- Catégories (Category)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nom         TEXT NOT NULL UNIQUE COLLATE NOCASE,
    description TEXT NULL,
    ordre       INTEGER NOT NULL DEFAULT 0,               -- ordre d'affichage dans le menu
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TEXT NULL,
    deleted_at  TEXT NULL
);

-- ---------------------------------------------------------------------
-- Produits (Product)
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    category_id  INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    reference    TEXT NOT NULL UNIQUE,                    -- ex. EPI-0001
    nom          TEXT NOT NULL,
    description  TEXT NULL,
    prix         INTEGER NOT NULL CHECK (prix > 0),       -- en Ariary, entier
    unite        TEXT NOT NULL DEFAULT 'piece'
                 CHECK (unite IN ('piece','kg','litre','paquet','sachet')),
    stock        INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),   -- jamais négatif
    seuil_alerte INTEGER NOT NULL DEFAULT 5 CHECK (seuil_alerte >= 0),
    image        TEXT NULL,                               -- fichier dans public/uploads/produits/
    en_vente     INTEGER NOT NULL DEFAULT 1 CHECK (en_vente IN (0,1)), -- masqué du catalogue sans suppression
    created_at   TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TEXT NULL,
    deleted_at   TEXT NULL
);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_nom      ON products(nom);

-- ---------------------------------------------------------------------
-- Commandes (Order)
-- ---------------------------------------------------------------------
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
    total             INTEGER NOT NULL CHECK (total >= 0), -- calculé PAR LE SERVEUR
    commentaire       TEXT NULL,
    jeton_envoi       TEXT NOT NULL UNIQUE,               -- 2e barrière contre le double envoi [Besoin 6]
    created_at        TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TEXT NULL,
    deleted_at        TEXT NULL
);
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_statut   ON orders(statut, created_at);

-- ---------------------------------------------------------------------
-- Lignes de commande (OrderLine)
-- Le nom et le prix du produit sont COPIÉS : la commande garde le prix du jour.
-- ---------------------------------------------------------------------
CREATE TABLE order_lines (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER NOT NULL REFERENCES orders(id)   ON DELETE RESTRICT,
    product_id     INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    libelle        TEXT    NOT NULL,
    prix_unitaire  INTEGER NOT NULL CHECK (prix_unitaire > 0),
    quantite       INTEGER NOT NULL CHECK (quantite > 0),
    sous_total     INTEGER NOT NULL,                      -- prix_unitaire × quantite
    UNIQUE (order_id, product_id)                         -- un produit = une seule ligne par commande
);

-- ---------------------------------------------------------------------
-- Historique des statuts d'une commande (niveau 3)
-- ---------------------------------------------------------------------
CREATE TABLE order_status_history (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id       INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    ancien_statut  TEXT NULL,
    nouveau_statut TEXT NOT NULL,
    user_id        INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    commentaire    TEXT NULL,
    created_at     TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_history_order ON order_status_history(order_id);

-- ---------------------------------------------------------------------
-- Jetons : vérification d'e-mail, mot de passe oublié
-- ---------------------------------------------------------------------
CREATE TABLE tokens (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    type       TEXT NOT NULL CHECK (type IN ('verification_email','reset_mdp')),
    token_hash TEXT NOT NULL,                             -- hash('sha256', $token), pas le token
    email      TEXT NULL COLLATE NOCASE,                  -- vérification d'e-mail : l'adresse que ce lien confirme
    expire_at  TEXT NOT NULL,                             -- un jeton a TOUJOURS une expiration [Besoin 1]
    utilise_at TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- Tentatives de connexion (limite anti force brute)
-- ---------------------------------------------------------------------
CREATE TABLE login_attempts (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    email      TEXT NOT NULL COLLATE NOCASE,
    ip         TEXT NOT NULL,
    reussie    INTEGER NOT NULL CHECK (reussie IN (0,1)),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_login_attempts ON login_attempts(email, created_at);

-- ---------------------------------------------------------------------
-- Notifications
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    message    TEXT NOT NULL,
    lien       TEXT NULL,
    lu_at      TEXT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_notifications_user ON notifications(user_id, lu_at);

-- ---------------------------------------------------------------------
-- Journal des actions (AuditLog, niveau 3)
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NULL REFERENCES users(id) ON DELETE RESTRICT, -- auteur ; NULL = visiteur non connecté
                                                        -- (connexion échouée : personne n'est connecté)
    action      TEXT NOT NULL,                          -- 'suppression', 'restauration', 'changement_role', 'annulation'…
    table_cible TEXT NOT NULL,
    cible_id    INTEGER NULL,                           -- NULL : élément inexistant (e-mail sans compte)
    details     TEXT NULL,
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
