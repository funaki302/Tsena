# TO-DO de B — ETU004250

> **Rôle dans le binôme** : design, navigation, catalogue, panier, commandes.
>
> - Ce fichier ne contient **que mes tâches**. Je coche ici, et **seulement ici**.
> - Le détail de chaque tâche (code, SQL, pièges, tests) est dans [TO-DO.md](TO-DO.md), à la phase indiquée.
> - Les tâches **[A+B]** se font avec ETU004169 : je les coche quand j'ai fait ma part.
> - Les tâches de mon binôme sont dans [TO-DO-ETU004169.md](TO-DO-ETU004169.md) : je n'y touche pas.
>
> **Légende** : `[ ]` à faire · `[~]` en cours · `[x]` terminé · `[!]` bloqué (écrire pourquoi à côté)

---

## Phase 1 — Organiser le binôme

- [x] **[A+B]** Choisir le nom du supermarché et du projet → en-tête de `Flightphp-Avancement-20260712.md`
- [x] **[A+B]** Lire ensemble le cahier des charges et les 10 besoins fondamentaux
- [x] **[A+B]** Valider le tableau des rôles (0.2) et le tableau des droits (2.3)
- [x] **[A+B]** Se répartir les pistes de recherche (2.4)
- [x] Accepter l'invitation GitHub, cloner le dépôt, `composer install`
- [x] Copier `app/config/config_sample.php` → `app/config/config.php`
- [x] **[A+B]** Écrire les règles Git dans le `README.md` (branches, pas de push direct sur `master`, messages de commit)
- [x] Installer PHP ≥ 8.0, Composer, `pdo_sqlite` ; noter les versions dans le fichier d'avancement
- [x] **[A+B]** `composer start` → la page d'accueil Tsena s'affiche
- [x] **[A+B]** Lire `bootstrap.php`, `config.php`, `services.php`, `routes.php` ; écrire le chemin d'une requête en 3 lignes

## Phase 2 — Concevoir

- [ ] **[A+B]** Dessiner le modèle de données → `docs/modele-donnees.png`
- [ ] **[A+B]** Lister attributs, types, clés, contraintes de chaque entité
- [ ] **[A+B]** Valider les transitions de statut d'une commande (2.2)
- [ ] Note de recherche — mes pistes (3 à 5 lignes + source) dans `docs/note-de-recherche.md` :
  - [x] Route ; adresse inexistante
  - [x] Pagination côté client ou serveur ; trier et filtrer sans tout charger
  - [x] Problème N+1 ; identifiant inexistant
  - [x] États à prévoir par écran ; erreur sans détail technique
  - [x] Organiser un menu ; tri par cartes
  - [x] Charte graphique ; grille, espacement, hiérarchie typographique
  - [x] Contraste minimal ; taille d'une zone tactile (**valeurs chiffrées → source obligatoire**, ex. WCAG 2.2)
  - [x] Design system ; états d'un composant
  - [x] **[A+B]** Outils de maquette ; test avec peu d'utilisateurs — réponse rédigée dans `docs/note-de-recherche.md` ; les tests terrain restent à faire (voir mini-test ci-dessous)
- [ ] **[A+B]** Section « Points laissés ouverts » de la note de recherche
- [x] Relire les pistes de ETU004169
- [x] Charte graphique : couleurs (principales + états), polices, échelle d'espacement
- [x] Maquettes : accueil, catalogue, fiche produit, panier, commander, mes commandes, liste back-office, formulaire produit, détail commande, tableau de bord → `design/`
- [x] États de chaque composant : normal, survol, focus, désactivé, erreur, chargement, vide
- [ ] **[A+B]** Mini-test de la maquette du panier avec 2 ou 3 camarades

## Phase 3 — Données de démonstration

- [ok] `DATA-BASE/seed.sql` : 1 admin, 1 gestionnaire, 4 clients avec compte, 2 sans compte
- [ok] 6 catégories, ~40 produits réalistes (3 sous le seuil, 1 en rupture)
- [ok] ~15 commandes sur 30 jours, tous les statuts, dont 1 annulée
- [ok] Mots de passe hachés (`password_hash`), jamais en clair
- [ok] `DATA-BASE/seed_masse.php` : 5 000 produits
- [ok] ✅ Tests de la phase 3 (`GROUP BY statut`, RESTRICT, CHECK)

## Phase 5 — Utilitaires

- [x] `Flash.php` : `ajouter`, `recuperer` (pattern PRG)
- [x] `Panier.php` : id + quantités seulement (jamais de prix) ; `ajouter`, `modifier`, `retirer`, `vider`, `contenu`, `nbArticles`
- [x] `helpers.php` : `e()`, `montant()`, `date_fr()` (UTC → Antananarivo), `libelle_statut()` ; chargé dans `bootstrap.php`
- [x] 🔁 Relire `Auth`, `Csrf`, `Validator` de ETU004169

## Phase 6 — Layout, navigation, erreurs

- [x] `BaseController::afficher()` (vue dans le layout)
- [x] `layout/layout.php` (viewport, CSS, menu, Ariane, flash, script avec `nonce`)
- [x] `layout/menu.php` : un menu par rôle (visiteur, client, gestionnaire, admin), badge 🛒, page courante, recherche
- [x] `layout/flash.php` (icône + texte + couleur, bouton ×, `role="alert"`), `breadcrumb.php`, `pagination.php`
- [x] Pages `errors/404.php`, `403.php`, `500.php` (sans layout, code d'incident, erreur loggée)
- [x] `style.css` : variables de la charte, contraste ≥ 4.5:1, grille responsive des cartes, tableaux qui défilent
- [x] ✅ `/nimporte-quoi` → 404 ; menu testé avec chaque rôle (dès que la phase 7 de ETU004169 est poussée)

## Phase 10 — Catégories et produits (back-office)

- [x] 🔁 Relire d'abord la phase 9 (clients) de ETU004169 : c'est le modèle à recopier
- [x] `CategoryModel` + `CategoryController` + vues (nb de produits par catégorie, nom unique)
- [x] `ProductModel` : `construireWhere` (q, catégorie, prix, stock, en vente), `lister` avec `JOIN`, `compter`, `trouver`, `creer`, `modifier`, `referenceExiste`, `ajusterStock`
- [x] `ProductController` + vues : liste (badges stock), détail (ventes récentes), formulaire
- [x] (Bonus) Upload d'image sécurisé (`finfo`, 2 Mo, nom aléatoire)
- [x] `app.js` : recherche avec délai 300 ms, anti double envoi, confirmation `data-confirmer`
- [x] Placer mes routes dans le groupe `/gestion` une fois les middlewares de ETU004169 poussés
- [x] ✅ Tests de la phase 10 (5 000 produits rapides, filtres combinés, référence en double, faux `.jpg`)

## Phase 11 — Boutique : catalogue public et panier

- [x] `CatalogueController` : accueil, catalogue (filtres, tri, pagination), fiche produit (404 si supprimé ou hors vente)
- [x] Cartes produit (image, prix, unité, rupture, bouton « Ajouter »), liste vide avec action
- [x] `PanierController` : index, ajouter, modifier, retirer, vider (tous en POST sauf index)
- [x] Contrôles serveur à l'ajout : produit existe, en vente, quantité ≤ stock et ≤ maximum
- [x] Affichage du panier : prix relus en BDD en une requête, alerte si stock baissé ou produit retiré
- [x] Totaux, frais de livraison, minimum de commande, panier vide
- [x] ✅ Tests de la phase 11 (panier visiteur, quantité trafiquée, prix modifié en back-office)

## Phase 12 — Commandes (cœur métier)

- [x] **En premier** : `OrderModel::total(array $filtres)` (même WHERE que la liste) → prévenir ETU004169 (tableau de bord)
- [x] `CommandeService::passer()` : transaction, stock décrémenté sous condition, total calculé serveur, `jeton_envoi`, prix copiés, numéro, historique
- [x] Double envoi (`23000` sur `jeton_envoi`) → renvoie la commande déjà créée
- [x] `CommandeService::annuler()` (stock remis) et `changerStatut()` (liste blanche des transitions)
- [x] `CommandeClientController` : commander, mes commandes, détail (propriété), annuler si en attente
- [x] Page de confirmation de commande
- [x] `OrderController` (gestion) : liste filtrée + total, détail avec historique, changement de statut, annulation avec motif
- [x] **[A+B]** Fournir `CommandeService::passer()` à ETU004169 pour la commande téléphonique

  Contrat transmis : créer `new CommandeService($app)`, puis appeler
  `passer($customerId, $saisiePar, $lignes, $modeReception, $adresse, $jetonEnvoi)`.
  `$lignes` est un tableau `[product_id => quantite]`, `$modeReception` vaut `livraison` ou `retrait`,
  `$adresse` est requise pour une livraison (300 caractères maximum) et `$jetonEnvoi` est une chaîne
  hexadécimale de 64 caractères générée avec `bin2hex(random_bytes(32))`. La méthode retourne l'identifiant
  de la commande (`int`) ; elle lève `InvalidArgumentException` pour les entrées invalides et `DomainException`
  pour les règles métier (produit indisponible, stock ou minimum de commande). Une nouvelle tentative avec le
  même jeton, le même client et le même auteur retourne l'identifiant de la commande déjà créée. Les erreurs de
  configuration (`RuntimeException`) et de base (`PDOException`) ne doivent pas être masquées. Le contrôleur doit
  vérifier le rôle gestionnaire, le jeton CSRF et l'existence du client sélectionné ; le service ne remplace pas
  ces contrôles d'accès.
- [x] ✅ Tests de la phase 12 (stock, double clic, dernier article dans 2 onglets, annulation, prix trafiqué, transition interdite)

## Phase 15 — Suppression (ma part)

- [x] `supprimer`, `restaurer`, `supprimerDefinitivement`, `listerSupprimes` dans `ProductModel` et `CategoryModel`
- [x] Règles : catégorie non vide refusée ; produit déjà commandé jamais supprimé définitivement
- [x] Vérifier `AND deleted_at IS NULL` dans **mes** modèles (catalogue public compris)
- [x] Boutons « Supprimer » avec `data-confirmer` sur mes écrans

## Phase 17 — Notifications et retours

- [x] Appeler `NotificationModel::creer()` (de ETU004169) depuis `CommandeService` : reçue, confirmée, prête, livrée, annulée
- [ ] Vérifier sur **mes** écrans : succès précis, erreurs humaines, chargement, liste/panier vide, accessibilité

## Phase 18 — Finitions et livrables

- [x] 🔁 Relire **tout le code de ETU004169** avec la checklist de sécurité (18.1)
- [x] Tester un produit nommé `<script>alert(1)</script>` partout où il s'affiche
- [x] `DATA-BASE/seed.sql` final
- [x] Maquettes finales dans `design/`
- [ ] **[A+B]** Note de recherche complète (sources + points ouverts)
- [ ] **[A+B]** `Flightphp-Avancement-20260712.md` rempli (journal de séance, répartition, bilan)
- [ ] **[A+B]** `git clone` propre → l'application marche sur les deux machines
- [ ] Faire **seul** la démonstration complète (18.2), y compris les parties de ETU004169

---

## Mon journal

| Date | Fait | Reste à faire | Blocage / besoin de ETU004169 |
|---|---|---|---|
| … | … | … | … |
