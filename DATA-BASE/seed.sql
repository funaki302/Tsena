-- =====================================================================
--  Supermarché en ligne — données de démonstration (SQLite)
--  À exécuter APRÈS schema.sql.
--
--  Comptes de démonstration (mots de passe hachés avec password_hash) :
--    admin@supermarche.test    / Admin123!     (admin)
--    gestion@supermarche.test  / Gestion123!   (gestionnaire)
--    client1@supermarche.test  / Client123!    (client)  … client4 idem
--
--  Les dates des commandes sont RELATIVES à aujourd'hui (datetime('now', ...)) :
--  le tableau de bord « 30 derniers jours » a toujours des données.
-- =====================================================================

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- ---------------------------------------------------------------------
-- 1. Comptes : 1 admin, 1 gestionnaire, 4 clients
-- ---------------------------------------------------------------------
INSERT INTO users (id, nom, prenom, email, mot_de_passe, role, email_verifie_at, created_at) VALUES
 (1, 'Rakoto',     'Andry', 'admin@supermarche.test',   '$2y$10$tHXXWQmd0VlDkwXAdlD92uf9/WpRMNpAlZTkFsTBm83oStQp6Mdiy', 'admin',        datetime('now','-60 days'), datetime('now','-60 days')),
 (2, 'Rasoa',      'Hanta', 'gestion@supermarche.test', '$2y$10$Ktha69EMSA0sENOmuZ7rZ.xecIyhcxKE50UAMIUn.G2ubrK9Babpi', 'gestionnaire', datetime('now','-60 days'), datetime('now','-60 days')),
 (3, 'Randria',    'Hery',  'client1@supermarche.test', '$2y$10$MVpc16E6.M4LvSF5yCxDWehct/eaT/hXC6B0rfKZJvzBa/XjKWKFm', 'client',       datetime('now','-45 days'), datetime('now','-45 days')),
 (4, 'Rabe',       'Fanja', 'client2@supermarche.test', '$2y$10$MVpc16E6.M4LvSF5yCxDWehct/eaT/hXC6B0rfKZJvzBa/XjKWKFm', 'client',       datetime('now','-40 days'), datetime('now','-40 days')),
 (5, 'Andrianina', 'Tojo',  'client3@supermarche.test', '$2y$10$MVpc16E6.M4LvSF5yCxDWehct/eaT/hXC6B0rfKZJvzBa/XjKWKFm', 'client',       datetime('now','-35 days'), datetime('now','-35 days')),
 -- client4 : e-mail NON vérifié (pour tester l'alerte « vérifiez votre e-mail »)
 (6, 'Razafy',     'Mialy', 'client4@supermarche.test', '$2y$10$MVpc16E6.M4LvSF5yCxDWehct/eaT/hXC6B0rfKZJvzBa/XjKWKFm', 'client',       NULL,                       datetime('now','-20 days'));

-- Compte technique de l'API REST (TP webservices) : l'historique des statuts indique « API » quand un
-- changement vient de l'API. Désactivé, et « ! » n'est pas un hachage valide : aucune connexion possible.
INSERT INTO users (id, nom, prenom, email, mot_de_passe, role, email_verifie_at, actif, notif_email, created_at) VALUES
 (7, 'REST', 'API', 'api@supermarche.test', '!', 'gestionnaire', datetime('now','-60 days'), 0, 0, datetime('now','-60 days'));

-- ---------------------------------------------------------------------
-- 2. Fiches clients : 4 liées à un compte, 2 sans compte (commandes par téléphone)
-- ---------------------------------------------------------------------
INSERT INTO customers (id, user_id, nom, prenom, telephone, email, adresse_livraison, quartier, ville, created_at) VALUES
 (1, 3,    'Randria',    'Hery',  '034 12 345 67', 'client1@supermarche.test', 'Lot II M 45',        'Analakely',    'Antananarivo', datetime('now','-45 days')),
 (2, 4,    'Rabe',       'Fanja', '033 98 765 43', 'client2@supermarche.test', 'Lot VB 12 bis',      'Ankorondrano', 'Antananarivo', datetime('now','-40 days')),
 (3, 5,    'Andrianina', 'Tojo',  '032 45 678 90', 'client3@supermarche.test', 'Villa Fitiavana',    'Ivandry',      'Antananarivo', datetime('now','-35 days')),
 (4, 6,    'Razafy',     'Mialy', '038 11 222 33', 'client4@supermarche.test', 'Lot IVG 8',          'Ambohijatovo', 'Antananarivo', datetime('now','-20 days')),
 (5, NULL, 'Rakotobe',   'Jean',  '034 55 666 77', NULL,                       'Lot 67 Ha Nord 102', '67 Ha',        'Antananarivo', datetime('now','-30 days')),
 (6, NULL, 'Ravao',      'Lalao', '033 22 444 88', NULL,                       'Lot IVK 21',         'Isotry',       'Antananarivo', datetime('now','-15 days'));

-- ---------------------------------------------------------------------
-- 3. Catégories
-- ---------------------------------------------------------------------
INSERT INTO categories (id, nom, description, ordre) VALUES
 (1, 'Épicerie',       'Riz, huile, sucre, conserves et produits secs', 1),
 (2, 'Boissons',       'Eaux, jus, sodas et boissons lactées',          2),
 (3, 'Produits frais', 'Œufs, produits laitiers, viande, légumes',      3),
 (4, 'Hygiène',        'Soins du corps et hygiène bucco-dentaire',      4),
 (5, 'Entretien',      'Lessive, vaisselle et produits ménagers',       5),
 (6, 'Bébé',           'Couches, lait infantile et soins pour bébé',    6);

-- ---------------------------------------------------------------------
-- 4. Produits (prix en Ariary)
--    Cas de test prévus :
--      - en rupture (stock = 0)            : #17 Lait UHT
--      - sous le seuil d'alerte            : #8 Lait concentré, #19 Yaourt, #29 Déodorant
--      - retiré de la vente (en_vente = 0) : #36 Allumettes  → 404 côté boutique
--      - dans la corbeille (deleted_at)    : #41 Biscuits    → visible seulement dans la corbeille
-- ---------------------------------------------------------------------
INSERT INTO products (id, category_id, reference, nom, description, prix, unite, stock, seuil_alerte, en_vente) VALUES
 -- Épicerie
 ( 1, 1, 'EPI-0001', 'Riz blanc vary gasy 1 kg',        'Riz local de qualité supérieure.',          3500, 'kg',     200, 20, 1),
 ( 2, 1, 'EPI-0002', 'Riz makalioka 1 kg',              'Riz parfumé à grains longs.',               4200, 'kg',     150, 20, 1),
 ( 3, 1, 'EPI-0003', 'Huile de soja 1 L',               'Huile végétale pour la cuisson.',           9500, 'litre',   80, 10, 1),
 ( 4, 1, 'EPI-0004', 'Sucre blanc 1 kg',                'Sucre cristallisé.',                        5000, 'kg',     120, 15, 1),
 ( 5, 1, 'EPI-0005', 'Farine de blé 1 kg',              'Farine type 55, pour pain et pâtisserie.',  4000, 'kg',      60, 10, 1),
 ( 6, 1, 'EPI-0006', 'Sel fin 500 g',                   'Sel iodé.',                                 1200, 'paquet',  90, 10, 1),
 ( 7, 1, 'EPI-0007', 'Spaghetti 500 g',                 'Pâtes de blé dur.',                         3000, 'paquet', 100, 15, 1),
 ( 8, 1, 'EPI-0008', 'Lait concentré sucré 397 g',      'Boîte de lait concentré sucré.',            4500, 'piece',    4,  5, 1),
 ( 9, 1, 'EPI-0009', 'Café moulu 250 g',                'Café arabica moulu.',                       7500, 'paquet',  40,  5, 1),
 (10, 1, 'EPI-0010', 'Thé noir 25 sachets',             'Thé noir en sachets.',                      3500, 'paquet',  35,  5, 1),
 (11, 1, 'EPI-0011', 'Sardines à l''huile 125 g',       'Conserve de sardines.',                     3800, 'piece',   70, 10, 1),
 -- Boissons
 (12, 2, 'BOI-0001', 'Eau minérale 1,5 L',              'Eau minérale naturelle.',                   2000, 'piece',  300, 30, 1),
 (13, 2, 'BOI-0002', 'Jus de mangue 1 L',               'Jus de fruits 100 % mangue.',               6500, 'litre',   45,  5, 1),
 (14, 2, 'BOI-0003', 'Boisson gazeuse cola 1,5 L',      'Soda au cola.',                             5500, 'piece',   90, 10, 1),
 (15, 2, 'BOI-0004', 'Limonade 1 L',                    'Limonade pétillante.',                      3500, 'piece',   60, 10, 1),
 (16, 2, 'BOI-0005', 'Bière blonde 65 cl',              'Bière blonde locale.',                      4000, 'piece',  120, 20, 1),
 (17, 2, 'BOI-0006', 'Lait UHT entier 1 L',             'Lait longue conservation.',                 5500, 'litre',    0, 10, 1),
 -- Produits frais
 (18, 3, 'FRA-0001', 'Œufs frais (plateau de 30)',      'Œufs de poules élevées au sol.',           21000, 'piece',   25,  5, 1),
 (19, 3, 'FRA-0002', 'Yaourt nature 125 g',             'Yaourt au lait entier.',                    1500, 'piece',    3, 10, 1),
 (20, 3, 'FRA-0003', 'Beurre doux 250 g',               'Beurre de laiterie.',                      12000, 'piece',   15,  3, 1),
 (21, 3, 'FRA-0004', 'Fromage fondu 8 portions',        'Fromage fondu en portions.',                8500, 'piece',   20,  3, 1),
 (22, 3, 'FRA-0005', 'Poulet entier 1 kg',              'Poulet de chair, prêt à cuire.',           22000, 'kg',      12,  3, 1),
 (23, 3, 'FRA-0006', 'Tomates 1 kg',                    'Tomates fraîches.',                         4000, 'kg',      40,  5, 1),
 (24, 3, 'FRA-0007', 'Oignons 1 kg',                    'Oignons rouges.',                           3500, 'kg',      50,  5, 1),
 -- Hygiène
 (25, 4, 'HYG-0001', 'Savon de toilette 100 g',         'Savon doux pour le corps.',                 3000, 'piece',  150, 20, 1),
 (26, 4, 'HYG-0002', 'Dentifrice 75 ml',                'Dentifrice au fluor.',                      4500, 'piece',   70, 10, 1),
 (27, 4, 'HYG-0003', 'Shampooing 400 ml',               'Shampooing tous types de cheveux.',        14000, 'piece',   30,  5, 1),
 (28, 4, 'HYG-0004', 'Papier toilette (lot de 4)',      'Rouleaux double épaisseur.',                6000, 'paquet',  80, 10, 1),
 (29, 4, 'HYG-0005', 'Déodorant spray 150 ml',          'Protection 48 h.',                         12500, 'piece',    2,  5, 1),
 (30, 4, 'HYG-0006', 'Brosse à dents souple',           'Brosse à dents adulte.',                    2500, 'piece',   60, 10, 1),
 -- Entretien
 (31, 5, 'ENT-0001', 'Lessive en poudre 1 kg',          'Lessive pour linge blanc et couleurs.',     9000, 'paquet',  55, 10, 1),
 (32, 5, 'ENT-0002', 'Savon en barre 400 g',            'Savon de ménage pour le linge.',            2500, 'piece',  100, 15, 1),
 (33, 5, 'ENT-0003', 'Liquide vaisselle 750 ml',        'Dégraissant au citron.',                    6000, 'piece',   40,  5, 1),
 (34, 5, 'ENT-0004', 'Eau de Javel 1 L',                'Désinfectant ménager.',                     3500, 'litre',   35,  5, 1),
 (35, 5, 'ENT-0005', 'Éponges (lot de 3)',              'Éponges grattantes.',                       2500, 'paquet',  45,  5, 1),
 (36, 5, 'ENT-0006', 'Allumettes (lot de 10 boîtes)',   'Produit retiré temporairement de la vente.',1500, 'paquet',  70, 10, 0),
 -- Bébé
 (37, 6, 'BEB-0001', 'Couches taille 3 (x30)',          'Couches 4 à 9 kg.',                        38000, 'paquet',  20,  5, 1),
 (38, 6, 'BEB-0002', 'Lait infantile 1er âge 400 g',    'De 0 à 6 mois.',                           45000, 'piece',   10,  3, 1),
 (39, 6, 'BEB-0003', 'Lingettes bébé (x72)',            'Lingettes sans parfum.',                    9000, 'paquet',  25,  5, 1),
 (40, 6, 'BEB-0004', 'Petit pot légumes 130 g',         'Dès 6 mois.',                               4500, 'piece',   30,  5, 1),
 -- Dans la corbeille
 (41, 1, 'EPI-0012', 'Biscuits secs 200 g',             'Produit supprimé (démonstration corbeille).',2000,'paquet',  0,  5, 1);

UPDATE products SET deleted_at = datetime('now','-3 days') WHERE id = 41;

-- ---------------------------------------------------------------------
-- 5. Commandes : 15 commandes sur 30 jours, tous les statuts
--    total = 0 pour l'instant : il est recalculé à partir des lignes (étape 7),
--    exactement comme le fera le serveur.
-- ---------------------------------------------------------------------
INSERT INTO orders (id, numero, customer_id, saisie_par, statut, mode_reception, frais_livraison, total, commentaire, jeton_envoi, created_at) VALUES
 ( 1, 'CMD-2026-000001', 1, 3, 'livree',         'livraison', 3000, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-28 days','-5 hours')),
 ( 2, 'CMD-2026-000002', 2, 4, 'livree',         'retrait',      0, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-25 days','-2 hours')),
 ( 3, 'CMD-2026-000003', 5, 2, 'livree',         'livraison', 3000, 0, 'Commande prise par téléphone', lower(hex(randomblob(16))), datetime('now','-22 days','-7 hours')),
 ( 4, 'CMD-2026-000004', 3, 5, 'livree',         'livraison', 3000, 0, 'Sonner deux fois',             lower(hex(randomblob(16))), datetime('now','-18 days','-4 hours')),
 ( 5, 'CMD-2026-000005', 1, 3, 'livree',         'retrait',      0, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-14 days','-6 hours')),
 ( 6, 'CMD-2026-000006', 4, 6, 'annulee',        'livraison', 3000, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-12 days','-3 hours')),
 ( 7, 'CMD-2026-000007', 2, 4, 'prete',          'retrait',      0, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-5 days','-8 hours')),
 ( 8, 'CMD-2026-000008', 6, 2, 'prete',          'livraison', 3000, 0, 'Commande prise par téléphone', lower(hex(randomblob(16))), datetime('now','-4 days','-6 hours')),
 ( 9, 'CMD-2026-000009', 3, 5, 'en_preparation', 'livraison', 3000, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-3 days','-5 hours')),
 (10, 'CMD-2026-000010', 1, 3, 'en_preparation', 'retrait',      0, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-2 days','-9 hours')),
 (11, 'CMD-2026-000011', 4, 6, 'confirmee',      'livraison', 3000, 0, 'Livrer après 17 h',            lower(hex(randomblob(16))), datetime('now','-2 days','-2 hours')),
 (12, 'CMD-2026-000012', 5, 2, 'confirmee',      'retrait',      0, 0, 'Commande prise par téléphone', lower(hex(randomblob(16))), datetime('now','-1 days','-6 hours')),
 -- en attente depuis plus de 24 h → doit apparaître dans les alertes du tableau de bord
 (13, 'CMD-2026-000013', 2, 4, 'en_attente',     'livraison', 3000, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-1 days','-3 hours')),
 (14, 'CMD-2026-000014', 3, 5, 'en_attente',     'retrait',      0, 0, NULL,                           lower(hex(randomblob(16))), datetime('now','-6 hours')),
 (15, 'CMD-2026-000015', 6, 2, 'en_attente',     'livraison', 3000, 0, 'Commande prise par téléphone', lower(hex(randomblob(16))), datetime('now','-2 hours'));

-- Adresse de livraison COPIÉE depuis la fiche client (le client peut déménager ensuite)
UPDATE orders
   SET adresse_livraison = (SELECT c.adresse_livraison || ', ' || c.quartier || ', ' || c.ville
                              FROM customers c WHERE c.id = orders.customer_id)
 WHERE mode_reception = 'livraison';

-- ---------------------------------------------------------------------
-- 6. Lignes de commande : (commande, produit, quantité)
--    Le libellé et le prix sont COPIÉS depuis products, comme le fera CommandeService.
-- ---------------------------------------------------------------------
INSERT INTO order_lines (order_id, product_id, libelle, prix_unitaire, quantite, sous_total)
SELECT v.column1, p.id, p.nom, p.prix, v.column3, p.prix * v.column3
  FROM (VALUES
        ( 1,  1,  5), ( 1,  3, 1), ( 1,  4, 2),
        ( 2, 12,  6), ( 2, 25, 3), ( 2, 31, 1),
        ( 3, 37,  1), ( 3, 39, 2), ( 3, 38, 1),
        ( 4, 18,  1), ( 4, 23, 2), ( 4, 24, 2), ( 4, 20, 1),
        ( 5, 16,  6), ( 5, 14, 2), ( 5, 11, 4),
        ( 6, 27,  1), ( 6, 26, 2),
        ( 7,  2,  3), ( 7,  9, 1), ( 7, 10, 1),
        ( 8, 33,  2), ( 8, 34, 1), ( 8, 28, 2),
        ( 9, 13,  2), ( 9, 15, 4), ( 9, 21, 1),
        (10, 22,  1), (10,  7, 3), (10,  6, 1),
        (11, 40,  6), (11, 30, 2),
        (12,  5,  2), (12,  4, 1), (12,  3, 1),
        (13, 19,  4), (13,  8, 2),
        (14, 25,  2), (14, 32, 3),
        (15,  1, 10), (15, 12, 2)
       ) AS v
  JOIN products p ON p.id = v.column2;

-- Démonstration « prix copié » : il y a 28 jours, le riz coûtait 3 200 Ar (il coûte 3 500 Ar aujourd'hui).
-- La commande n° 1 garde l'ancien prix, même si le prix du produit a changé depuis.
UPDATE order_lines
   SET prix_unitaire = 3200, sous_total = 3200 * quantite
 WHERE order_id = 1 AND product_id = 1;

-- ---------------------------------------------------------------------
-- 7. Total de chaque commande = somme des lignes + frais de livraison
-- ---------------------------------------------------------------------
UPDATE orders
   SET total = frais_livraison
             + (SELECT COALESCE(SUM(ol.sous_total), 0) FROM order_lines ol WHERE ol.order_id = orders.id);

-- ---------------------------------------------------------------------
-- 8. Historique des statuts (niveau 3)
--    Chaque commande non annulée a parcouru les étapes jusqu'à son statut actuel,
--    une étape toutes les 4 heures. La 1re étape est faite par celui qui a saisi la
--    commande, les suivantes par la gestionnaire (#2).
-- ---------------------------------------------------------------------
INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id, created_at)
WITH etapes(rang, statut, precedent) AS (
    VALUES (1, 'en_attente',     NULL),
           (2, 'confirmee',      'en_attente'),
           (3, 'en_preparation', 'confirmee'),
           (4, 'prete',          'en_preparation'),
           (5, 'livree',         'prete')
)
SELECT o.id,
       e.precedent,
       e.statut,
       CASE WHEN e.rang = 1 THEN o.saisie_par ELSE 2 END,
       datetime(o.created_at, '+' || ((e.rang - 1) * 4) || ' hours')
  FROM orders o
  JOIN etapes e ON e.rang <= (SELECT rang FROM etapes WHERE statut = o.statut)
 ORDER BY o.id, e.rang;

-- La commande n° 6 a été annulée par la cliente elle-même (#6) une heure après l'avoir passée
INSERT INTO order_status_history (order_id, ancien_statut, nouveau_statut, user_id, commentaire, created_at) VALUES
 (6, NULL,         'en_attente', 6, NULL,                          datetime('now','-12 days','-3 hours')),
 (6, 'en_attente', 'annulee',    6, 'Commande passée par erreur', datetime('now','-12 days','-2 hours'));

-- updated_at = date du dernier changement de statut
UPDATE orders
   SET updated_at = (SELECT MAX(h.created_at) FROM order_status_history h WHERE h.order_id = orders.id)
 WHERE statut <> 'en_attente';

-- ---------------------------------------------------------------------
-- 9. Notifications
-- ---------------------------------------------------------------------
INSERT INTO notifications (user_id, message, lien, lu_at, created_at) VALUES
 (3, 'Votre commande CMD-2026-000001 a été livrée.',                 '/mes-commandes/1',   datetime('now','-27 days'), datetime('now','-28 days','+11 hours')),
 (4, 'Votre commande CMD-2026-000007 est prête à être retirée.',     '/mes-commandes/7',   NULL,                       datetime('now','-5 days','+4 hours')),
 (5, 'Votre commande CMD-2026-000009 est en cours de préparation.',  '/mes-commandes/9',   NULL,                       datetime('now','-3 days','+3 hours')),
 (3, 'Votre commande CMD-2026-000010 est en cours de préparation.',  '/mes-commandes/10',  NULL,                       datetime('now','-2 days','-1 hours')),
 (6, 'Votre commande CMD-2026-000006 a été annulée.',                '/mes-commandes/6',   datetime('now','-11 days'), datetime('now','-12 days','-2 hours')),
 (6, 'Votre commande CMD-2026-000011 a été confirmée.',              '/mes-commandes/11',  NULL,                       datetime('now','-2 days','+2 hours')),
 (2, 'Nouvelle commande CMD-2026-000013 à traiter.',                 '/gestion/commandes/13', NULL,                    datetime('now','-1 days','-3 hours')),
 (2, 'Nouvelle commande CMD-2026-000014 à traiter.',                 '/gestion/commandes/14', NULL,                    datetime('now','-6 hours')),
 (1, 'Nouvelle commande CMD-2026-000014 à traiter.',                 '/gestion/commandes/14', NULL,                    datetime('now','-6 hours'));

-- ---------------------------------------------------------------------
-- 10. Journal des actions
-- ---------------------------------------------------------------------
INSERT INTO audit_logs (user_id, action, table_cible, cible_id, details, created_at) VALUES
 (6, 'annulation',       'orders',   6,  'Commande CMD-2026-000006 annulée par la cliente (stock remis)', datetime('now','-12 days','-2 hours')),
 (2, 'ajustement_stock', 'products', 12, 'Réassort : +200 (Eau minérale 1,5 L)',                         datetime('now','-10 days')),
 (1, 'suppression',      'products', 41, 'Produit EPI-0012 « Biscuits secs 200 g » placé dans la corbeille', datetime('now','-3 days'));

COMMIT;
